<?php

namespace App\Http\Controllers\KetuaTim;

use App\Http\Controllers\Concerns\HandlesContentProduction;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Content;
use App\Models\ContentRequest;
use App\Models\ContentRevision;
use App\Models\ContentTask;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\TeamInvitation;
use App\Models\User;
use App\Services\KmoNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class KetuaTimDashboardController extends Controller
{
    use HandlesContentProduction;

    public function index()
    {
        $user = Auth::user();

        $myOrganizations = $user->organizations()
            ->where('organizations.is_active', true)
            ->wherePivot('is_active', true)
            ->wherePivot('is_team_admin', true)
            ->withCount(['members', 'contents'])
            ->get();

        $orgIds = $myOrganizations->pluck('id')->all();

        $recentContents = Content::with(['organization', 'pic', 'tasks.assignee'])
            ->whereIn('organization_id', $orgIds)
            ->latest()
            ->limit(30)
            ->get();

        $qcQueue = $recentContents->whereIn('status', ['submitted', 'qc_revision']);
        $needsDelegation = $recentContents->filter(fn ($c) => $c->tasks->isEmpty() || !$c->pic_user_id);
        $completedCount = $recentContents->where('status', 'completed')->count();

        $myRequests = ContentRequest::with(['contents.organization', 'contents.pic', 'reviewer'])
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id);
                if (!empty($user->email)) {
                    $q->orWhere('requester_email', strtolower(trim((string) $user->email)));
                }
            })
            ->latest()
            ->limit(30)
            ->get();

        return view('ketua_tim.dashboard', compact('user', 'myOrganizations', 'recentContents', 'qcQueue', 'needsDelegation', 'completedCount', 'myRequests'));
    }

    public function showTeam(Organization $organization)
    {
        $user = Auth::user();
        if (!$user->isTeamAdminOf($organization->id)) {
            abort(403, 'Anda tidak didelegasikan sebagai Ketua Tim untuk workspace ini.');
        }

        $members = $organization->members()->with('user')->get();
        $contents = $organization->contents()->with(['pic', 'tasks.assignee', 'request'])->latest()->get();
        $invitations = $organization->invitations()->whereNull('accepted_at')->where('expires_at', '>', now())->get();
        $canManageTeam = $user->isTeamAdminOf($organization->id);

        return view('ketua_tim.team', compact('organization', 'members', 'contents', 'invitations', 'canManageTeam', 'user'));
    }

    public function inviteMember(Request $request, Organization $organization)
    {
        if (!Auth::user()->isTeamAdminOf($organization->id)) {
            abort(403);
        }

        $data = $request->validate([
            'email' => ['required', 'email', 'max:180'],
            'mode' => ['nullable', 'in:invite,direct'],
            'name' => ['nullable', 'string', 'max:150'],
            'password' => ['nullable', 'string', 'min:6'],
            'roles' => ['required', 'array', 'min:1'],
            'is_team_admin' => ['nullable', 'boolean'],
        ]);

        $email = Str::lower(trim($data['email']));
        $mode = $data['mode'] ?? 'invite';
        $roles = array_values($data['roles']);
        $isTeamAdmin = $request->boolean('is_team_admin');

        if ($mode === 'direct') {
            $request->validate([
                'name' => ['required', 'string', 'max:150'],
                'password' => ['required', 'string', 'min:6'],
            ]);

            $existing = User::where('email', $email)->first();
            $targetRole = ($existing && $existing->isSuperAdmin())
                ? 'super_admin'
                : ($isTeamAdmin ? 'ketua_tim' : ($existing && $existing->isKetuaTim() ? 'ketua_tim' : 'user'));

            $user = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => trim((string) $data['name']),
                    'password' => Hash::make((string) $data['password']),
                    'role' => $targetRole,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

            OrganizationMember::updateOrCreate(
                ['organization_id' => $organization->id, 'user_id' => $user->id],
                [
                    'roles' => $roles,
                    'is_team_admin' => $isTeamAdmin,
                    'is_active' => true,
                ]
            );

            ActivityLog::record(Auth::id(), 'Organization', $organization->id, 'member_provisioned', "Ketua Tim mengaktifkan akun {$email} di {$organization->name}.");
            return back()->with('success', "Akun {$email} berhasil diaktifkan di {$organization->name} dan sudah bisa langsung login di /login.");
        }

        $existingUser = User::where('email', $email)->first();
        if ($existingUser) {
            if ($isTeamAdmin && in_array($existingUser->role, ['user', 'contributor'], true)) {
                $existingUser->update(['role' => 'ketua_tim']);
            }

            OrganizationMember::updateOrCreate(
                ['organization_id' => $organization->id, 'user_id' => $existingUser->id],
                [
                    'roles' => $roles,
                    'is_team_admin' => $isTeamAdmin,
                    'is_active' => true,
                ]
            );

            ActivityLog::record(Auth::id(), 'Organization', $organization->id, 'member_added', "{$email} ditambahkan ke {$organization->name}.");
            return back()->with('success', "{$email} langsung ditambahkan ke tim {$organization->name}.");
        }

        $token = bin2hex(random_bytes(32));
        TeamInvitation::create([
            'organization_id' => $organization->id,
            'email' => $email,
            'roles' => $roles,
            'is_team_admin' => $isTeamAdmin,
            'token' => $token,
            'invited_by' => Auth::id(),
            'expires_at' => now()->addDays(7),
        ]);

        $acceptUrl = route('invitations.show', $token);
        try {
            Mail::raw(
                "Anda diundang bergabung ke workspace \"{$organization->name}\" di KMO Institut Hijau Indonesia.\nKlik tautan berikut untuk membuat kata sandi dan bergabung: {$acceptUrl}",
                fn ($m) => $m->to($email)->subject("[KMO IHI] Undangan Bergabung Tim: {$organization->name}")
            );
        } catch (\Throwable $e) {
            // Fallback silently
        }

        return back()->with('success', "Undangan dikirim ke {$email}. Link gabung (7 hari): {$acceptUrl}");
    }

    public function updateMember(Request $request, Organization $organization, OrganizationMember $member)
    {
        if (!Auth::user()->isTeamAdminOf($organization->id) || $member->organization_id !== $organization->id) {
            abort(403);
        }

        $data = $request->validate([
            'roles' => ['required', 'array', 'min:1'],
            'is_team_admin' => ['nullable', 'boolean'],
        ]);

        $isTeamAdmin = $request->boolean('is_team_admin');
        $member->update([
            'roles' => array_values($data['roles']),
            'is_team_admin' => $isTeamAdmin,
        ]);

        if ($isTeamAdmin && $member->user && in_array($member->user->role, ['user', 'contributor'], true)) {
            $member->user->update(['role' => 'ketua_tim']);
        }

        return back()->with('success', "Role {$member->user?->email} berhasil diperbarui.");
    }

    public function removeMember(Organization $organization, OrganizationMember $member)
    {
        if (!Auth::user()->isTeamAdminOf($organization->id) || $member->organization_id !== $organization->id) {
            abort(403);
        }

        $email = $member->user?->email ?? 'anggota';
        $member->delete();
        return back()->with('success', "{$email} dihapus dari tim {$organization->name}.");
    }

    public function showContent(Content $content)
    {
        $user = Auth::user();
        if (!$user->isTeamAdminOf($content->organization_id)) {
            abort(403, 'Anda tidak didelegasikan sebagai Ketua Tim untuk konten di tim ini.');
        }
        $content->load(['organization.members.user', 'request', 'pic', 'tasks.assignee', 'revisions.user']);
        $members = $content->organization->members;
        $canDelegate = true;

        return view('ketua_tim.content', compact('content', 'members', 'canDelegate', 'user'));
    }

    public function delegateTask(Request $request, Content $content)
    {
        if (!Auth::user()->isTeamAdminOf($content->organization_id)) {
            abort(403);
        }

        $flowMode = $request->input('flow_mode', 'parallel');
        if (!in_array($flowMode, ['parallel', 'sequential'], true)) {
            $flowMode = 'parallel';
        }

        // Support both multi-step workflow array (tasks[]) and single task inputs
        if ($request->has('tasks') && is_array($request->input('tasks'))) {
            $data = $request->validate([
                'flow_mode' => ['nullable', 'in:parallel,sequential'],
                'tasks' => ['required', 'array', 'min:1'],
                'tasks.*.assigned_to' => ['required', 'exists:users,id'],
                'tasks.*.role_type' => ['required', 'in:copywriter,editor,designer,social_media,publisher,dokumentator,reviewer'],
                'tasks.*.title' => ['required', 'string', 'max:180'],
                'tasks.*.description' => ['nullable', 'string', 'max:1000'],
                'tasks.*.deadline' => ['nullable', 'date'],
                'tasks.*.priority' => ['nullable', 'in:low,normal,high,urgent'],
                'tasks.*.step_order' => ['nullable', 'integer', 'min:1'],
                'tasks.*.is_primary_pic' => ['nullable', 'boolean'],
            ]);

            $items = collect($data['tasks'])->values();
            $hasExistingActive = ContentTask::where('content_id', $content->id)
                ->whereIn('status', ['assigned', 'in_progress', 'revision'])
                ->exists();
            $baseStep = ((int) ContentTask::where('content_id', $content->id)->max('step_order')) ?: 0;

            $createdCount = 0;
            $firstAssigneeId = null;

            foreach ($items as $idx => $row) {
                $stepOrder = $flowMode === 'sequential'
                    ? (int) ($row['step_order'] ?? ($baseStep + $idx + 1))
                    : 1;

                $isFirstSequential = ($flowMode === 'sequential' && !$hasExistingActive && $idx === 0);
                $status = ($flowMode === 'parallel' || $isFirstSequential) ? 'assigned' : 'waiting';
                $isPrimary = !empty($row['is_primary_pic']) || ($idx === 0 && !$content->pic_user_id);

                $task = ContentTask::create([
                    'content_id' => $content->id,
                    'assigned_to' => $row['assigned_to'],
                    'role_type' => $row['role_type'],
                    'is_primary_pic' => $isPrimary,
                    'step_order' => $stepOrder,
                    'flow_mode' => $flowMode,
                    'title' => trim($row['title']),
                    'description' => $row['description'] ?? null,
                    'deadline' => $row['deadline'] ?? $content->target_publish_date,
                    'priority' => $row['priority'] ?? 'normal',
                    'status' => $status,
                ]);

                if ($firstAssigneeId === null || $isPrimary) {
                    $firstAssigneeId = (int) $row['assigned_to'];
                }

                ActivityLog::record(Auth::id(), 'ContentTask', $task->id, 'delegated', "Tugas tahap {$stepOrder} ({$task->title}) diberikan ke user #{$row['assigned_to']}.");

                if ($status === 'assigned' && ($assignee = User::find($row['assigned_to']))) {
                    $targetRoute = $assignee->isKetuaTim()
                        ? route('ketua_tim.contents.show', $content)
                        : route('user.contents.show', $content);

                    app(KmoNotificationService::class)->notifyUsers(
                        $assignee,
                        "Tugas Baru (Tahap {$stepOrder}): {$task->title}",
                        "Anda ditugaskan sebagai " . ucfirst($row['role_type']) . " untuk konten \"{$content->title}\".",
                        $targetRoute,
                        'task_assigned'
                    );
                }
                $createdCount++;
            }

            if ($firstAssigneeId && (!$content->pic_user_id || $content->status === 'assigned')) {
                $content->update([
                    'pic_user_id' => $content->pic_user_id ?: $firstAssigneeId,
                    'status' => $content->status === 'assigned' ? 'in_progress' : $content->status,
                ]);
            }

            return back()->with('success', "{$createdCount} tugas alur " . ($flowMode === 'sequential' ? 'berurutan (A → B → C)' : 'paralel (disebar bareng)') . ' berhasil didelegasikan!');
        }

        // Legacy single-row fallback
        $data = $request->validate([
            'assigned_to' => ['required', 'exists:users,id'],
            'role_type' => ['required', 'in:copywriter,editor,designer,social_media,publisher,dokumentator,reviewer'],
            'title' => ['required', 'string', 'max:180'],
            'deadline' => ['nullable', 'date'],
            'priority' => ['required', 'in:low,normal,high,urgent'],
            'is_primary_pic' => ['nullable', 'boolean'],
        ]);

        $isPrimary = $request->boolean('is_primary_pic');
        $task = ContentTask::create([
            'content_id' => $content->id,
            'assigned_to' => $data['assigned_to'],
            'role_type' => $data['role_type'],
            'is_primary_pic' => $isPrimary,
            'step_order' => 1,
            'flow_mode' => 'parallel',
            'title' => $data['title'],
            'deadline' => $data['deadline'] ?? $content->target_publish_date,
            'priority' => $data['priority'],
            'status' => 'assigned',
        ]);

        if ($isPrimary || !$content->pic_user_id) {
            $content->update([
                'pic_user_id' => $data['assigned_to'],
                'status' => $content->status === 'assigned' ? 'in_progress' : $content->status,
            ]);
        }

        ActivityLog::record(Auth::id(), 'ContentTask', $task->id, 'delegated', "Tugas {$data['role_type']} ({$data['title']}) diberikan ke user #{$data['assigned_to']}.");

        if ($assignee = User::find($data['assigned_to'])) {
            $targetRoute = $assignee->isKetuaTim()
                ? route('ketua_tim.contents.show', $content)
                : route('user.contents.show', $content);

            app(KmoNotificationService::class)->notifyUsers(
                $assignee,
                "Tugas Baru: {$data['title']}",
                "Anda ditugaskan sebagai " . ucfirst($data['role_type']) . " untuk konten \"{$content->title}\".",
                $targetRoute,
                'task_assigned'
            );
        }

        return back()->with('success', 'Tugas berhasil didelegasikan.');
    }

    public function qcDecision(Request $request, Content $content)
    {
        $this->authorizeContentAccess($content);
        $data = $request->validate([
            'decision' => ['required', 'in:approve,revision'],
            'comment' => ['nullable', 'string'],
        ]);

        $newStatus = $data['decision'] === 'approve' ? 'qc_approved' : 'qc_revision';
        $content->update(['status' => $newStatus]);

        ContentRevision::create([
            'content_id' => $content->id,
            'user_id' => Auth::id(),
            'action' => $data['decision'] === 'approve' ? 'qc_approved' : 'revision_requested',
            'comment' => $data['comment'] ?? ($data['decision'] === 'approve' ? 'QC disetujui.' : 'Perlu revisi.'),
        ]);

        ActivityLog::record(Auth::id(), 'Content', $content->id, $newStatus, "Keputusan QC: {$newStatus}");

        return back()->with('success', $data['decision'] === 'approve' ? 'QC disetujui!' : 'Permintaan revisi dikembalikan ke PIC.');
    }

    /**
     * Ketua Tim melakukan ACC atau Minta Revisi beserta catatan langsung pada tugas anggota tertentu.
     */
    public function reviewTask(Request $request, Content $content, ContentTask $task)
    {
        if (!Auth::user()->isTeamAdminOf($content->organization_id) || $task->content_id !== $content->id) {
            abort(403);
        }

        $data = $request->validate([
            'decision' => ['required', 'in:approve,revision'],
            'notes' => ['nullable', 'string', 'max:1500'],
        ]);

        if ($data['decision'] === 'revision' && blank($data['notes'] ?? null)) {
            return back()->with('error', 'Harap tuliskan catatan revisi agar anggota tim tahu bagian yang perlu diperbaiki.');
        }

        $isApprove = $data['decision'] === 'approve';
        $noteText = trim((string) ($data['notes'] ?? ''));

        $task->update([
            'status' => $isApprove ? 'completed' : 'revision',
            'notes' => $noteText !== '' ? $noteText : ($isApprove ? 'Disetujui (ACC) oleh Ketua Tim.' : $task->notes),
            'completed_at' => $isApprove ? now() : null,
        ]);

        ContentRevision::create([
            'content_id' => $content->id,
            'user_id' => Auth::id(),
            'action' => $isApprove ? 'task_approved' : 'task_revision_requested',
            'comment' => "[{$task->title} - " . ($task->assignee?->name ?? 'Anggota') . "] " . ($noteText !== '' ? $noteText : 'ACC oleh Ketua Tim.'),
        ]);

        ActivityLog::record(
            Auth::id(),
            'ContentTask',
            $task->id,
            $isApprove ? 'approved' : 'revision_requested',
            "Tugas \"{$task->title}\" " . ($isApprove ? 'di-ACC' : 'diminta revisi') . " oleh Ketua Tim."
        );

        if ($isApprove) {
            $this->unlockNextSequentialTasks($content, (int) ($task->step_order ?? 1));
        }

        if ($task->assignee) {
            $targetRoute = $task->assignee->isKetuaTim()
                ? route('ketua_tim.contents.show', $content)
                : route('user.contents.show', $content);

            app(KmoNotificationService::class)->notifyUsers(
                $task->assignee,
                ($isApprove ? "Tugas Di-ACC: " : "Perlu Revisi: ") . $task->title,
                ($isApprove
                    ? "Ketua Tim menyetujui hasil tugas Anda pada konten \"{$content->title}\"."
                    : "Ketua Tim meminta revisi pada tugas Anda di konten \"{$content->title}\".")
                    . ($noteText !== '' ? " Catatan: {$noteText}" : ''),
                $targetRoute,
                $isApprove ? 'task_approved' : 'task_revision'
            );
        }

        return back()->with(
            'success',
            $isApprove
                ? "Tugas \"{$task->title}\" berhasil di-ACC! Tahap berikutnya (jika ada) otomatis dibuka."
                : "Permintaan revisi & catatan berhasil dikirim ke {$task->assignee?->name}."
        );
    }
}
