<?php

namespace App\Http\Controllers\Concerns;

use App\Models\ActivityLog;
use App\Models\Content;
use App\Models\ContentRevision;
use App\Models\ContentTask;
use App\Services\KmoNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

trait HandlesContentProduction
{
    public function updateProduction(Request $request, Content $content)
    {
        $this->authorizeContentAccess($content);

        $data = $request->validate([
            'script_text' => ['nullable', 'string'],
            'caption_text' => ['nullable', 'string'],
            'design_url' => ['nullable', 'url', 'max:500'],
            'final_file_url' => ['nullable', 'url', 'max:500'],
            'action_type' => ['required', 'in:save_draft,submit_qc'],
        ]);

        $update = [
            'script_text' => $data['script_text'] ?? $content->script_text,
            'caption_text' => $data['caption_text'] ?? $content->caption_text,
            'design_url' => $data['design_url'] ?? $content->design_url,
            'final_file_url' => $data['final_file_url'] ?? $content->final_file_url,
        ];

        if ($request->hasFile('final_file')) {
            $update['final_file_path'] = $request->file('final_file')->store('kmo/finals', 'public');
        }

        if ($data['action_type'] === 'submit_qc') {
            $update['status'] = 'submitted';
            ContentRevision::create([
                'content_id' => $content->id,
                'user_id' => Auth::id(),
                'action' => 'submitted',
                'comment' => 'Hasil produksi dikirim untuk pemeriksaan QC.',
            ]);
        } elseif ($content->status === 'assigned') {
            $update['status'] = 'in_progress';
        }

        $content->update($update);
        ActivityLog::record(Auth::id(), 'Content', $content->id, $data['action_type'], "Update produksi {$content->content_code}.");

        return back()->with('success', $data['action_type'] === 'submit_qc' ? 'Hasil dikirim ke antrean QC.' : 'Draft produksi disimpan.');
    }

    public function submitEvidenceAndComplete(Request $request, Content $content)
    {
        $this->authorizeContentAccess($content);

        $data = $request->validate([
            'publication_url' => ['nullable', 'url', 'max:500'],
            'final_file_url' => ['nullable', 'url', 'max:500'],
            'completion_notes' => ['nullable', 'string', 'max:1000'],
            'publication_screenshot' => ['nullable', 'file', 'max:5120'],
            'complete_now' => ['nullable', 'boolean'],
        ]);

        if ($request->hasFile('publication_screenshot')) {
            $content->publication_screenshot_path = $request->file('publication_screenshot')->store('kmo/evidence', 'public');
        }
        if (!empty($data['publication_url'])) {
            $content->publication_url = $data['publication_url'];
            $content->published_at = $content->published_at ?? now();
        }
        if (!empty($data['final_file_url'])) {
            $content->final_file_url = $data['final_file_url'];
        }
        if (!empty($data['completion_notes'])) {
            $content->completion_notes = $data['completion_notes'];
        }

        $content->status = $content->requiresPublication() ? 'evidence_uploaded' : 'qc_approved';
        $content->save();

        if ($request->boolean('complete_now')) {
            if (!$content->meetsCompletionRequirements()) {
                return back()->with('error', 'Completion Gate: Konten wajib publikasi harus melampirkan Link Publikasi & Screenshot/File bukti terlebih dahulu.');
            }

            $content->update([
                'status' => 'completed',
                'verified_by' => Auth::id(),
                'verified_at' => now(),
            ]);

            ContentRevision::create([
                'content_id' => $content->id,
                'user_id' => Auth::id(),
                'action' => 'completed',
                'comment' => 'Bukti diverifikasi & pekerjaan dinyatakan Completed.',
            ]);

            ActivityLog::record(Auth::id(), 'Content', $content->id, 'completed', "Konten {$content->content_code} selesai & terverifikasi.");
            return back()->with('success', 'Bukti terverifikasi! Status konten resmi Completed.');
        }

        return back()->with('success', 'Bukti publikasi / file final berhasil diunggah.');
    }

    public function completeTask(Request $request, Content $content, ContentTask $task)
    {
        $this->authorizeContentAccess($content);
        if ($task->content_id !== $content->id) {
            abort(404);
        }

        $user = Auth::user();
        if ($task->assigned_to !== $user->id && !$user->isTeamAdminOf($content->organization_id)) {
            abort(403, 'Anda tidak berhak menyelesaikan tugas milik anggota lain.');
        }

        if ($task->status === 'waiting') {
            return back()->with('error', 'Tugas ini masih menunggu tahap sebelumnya selesai.');
        }

        $data = $request->validate([
            'submission_url' => ['nullable', 'url', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $task->update([
            'status' => 'completed',
            'submission_url' => $data['submission_url'] ?? $task->submission_url,
            'notes' => $data['notes'] ?? $task->notes,
            'completed_at' => now(),
        ]);

        ActivityLog::record($user->id, 'ContentTask', $task->id, 'completed', "Tugas tahap {$task->step_order} ({$task->title}) diselesaikan.");

        $this->unlockNextSequentialTasks($content, (int) ($task->step_order ?? 1));

        return back()->with('success', "Tugas \"{$task->title}\" ditandai selesai! Tahap berikutnya (jika ada) otomatis diaktifkan.");
    }

    /**
     * Aktifkan tugas tahap berikutnya secara otomatis bila seluruh tugas pada tahap saat ini sudah selesai.
     */
    protected function unlockNextSequentialTasks(Content $content, int $currentStepOrder): void
    {
        $hasPendingAtSameStep = ContentTask::where('content_id', $content->id)
            ->where('step_order', $currentStepOrder)
            ->whereIn('status', ['assigned', 'in_progress', 'revision', 'waiting'])
            ->exists();

        if ($hasPendingAtSameStep) {
            return;
        }

        $nextStepOrder = ContentTask::where('content_id', $content->id)
            ->where('step_order', '>', $currentStepOrder)
            ->where('status', 'waiting')
            ->min('step_order');

        if ($nextStepOrder === null) {
            return;
        }

        $nextTasks = ContentTask::with('assignee')
            ->where('content_id', $content->id)
            ->where('step_order', $nextStepOrder)
            ->where('status', 'waiting')
            ->get();

        foreach ($nextTasks as $nt) {
            $nt->update(['status' => 'assigned']);
            if ($nt->assignee) {
                $targetRoute = $nt->assignee->isKetuaTim()
                    ? route('ketua_tim.contents.show', $content)
                    : route('user.contents.show', $content);

                app(KmoNotificationService::class)->notifyUsers(
                    $nt->assignee,
                    "Giliran Anda (Tahap {$nt->step_order}): {$nt->title}",
                    "Tahap sebelumnya telah selesai. Tugas Anda untuk konten \"{$content->title}\" sekarang aktif.",
                    $targetRoute,
                    'task_unlocked'
                );
            }
        }
    }

    protected function authorizeContentAccess(Content $content): void
    {
        $user = Auth::user();
        if (
            !$user->isSuperAdmin()
            && !$user->memberships()->where('organization_id', $content->organization_id)->exists()
            && $content->pic_user_id !== $user->id
            && !$content->tasks()->where('assigned_to', $user->id)->exists()
        ) {
            abort(403, 'Anda tidak memiliki akses ke konten ini.');
        }
    }
}
