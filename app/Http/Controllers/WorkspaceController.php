<?php

namespace App\Http\Controllers;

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

class WorkspaceController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $myOrganizations = $user->isSuperAdmin()
            ? Organization::where('is_active', true)->withCount(['members', 'contents'])->orderBy('name')->get()
            : $user->organizations()->where('organizations.is_active', true)->withCount(['members', 'contents'])->get();

        $myTasks = ContentTask::with(['content.organization'])
            ->where('assigned_to', $user->id)
            ->orderByRaw("CASE WHEN status IN ('assigned', 'in_progress', 'revision') THEN 0 ELSE 1 END")
            ->orderBy('deadline')
            ->limit(25)
            ->get();

        $recentContents = Content::with(['organization', 'pic', 'tasks.assignee'])
            ->when(!$user->isSuperAdmin(), function ($q) use ($myOrganizations, $user) {
                $orgIds = $myOrganizations->pluck('id')->all();
                $q->whereIn('organization_id', $orgIds)->orWhere('pic_user_id', $user->id);
            })
            ->latest()
            ->limit(20)
            ->get();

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

        return view('workspace.index', compact('user', 'myOrganizations', 'myTasks', 'recentContents', 'myRequests'));
    }

    public function showTeam(Organization $organization)
    {
        $user = Auth::user();
        if (!$user->isSuperAdmin() && !$user->memberships()->where('organization_id', $organization->id)->exists()) {
            abort(403, 'Anda bukan anggota workspace tim ini.');
        }

        $members = $organization->members()->with('user')->get();
        $contents = $organization->contents()->with(['pic', 'tasks.assignee', 'request'])->latest()->get();
        $invitations = $organization->invitations()->whereNull('accepted_at')->where('expires_at', '>', now())->get();
        $canManageTeam = $user->isTeamAdminOf($organization->id);

        return view('workspace.team', compact('organization', 'members', 'contents', 'invitations', 'canManageTeam', 'user'));
    }

    public function inviteMember(Request $request, Organization $organization)
    {
        if (!Auth::user()->isTeamAdminOf($organization->id)) {
            abort(403);
        }

        $data = $request->validate([
            'email' => ['required', 'email', 'max:180'],
            'roles' => ['required', 'array', 'min:1'],
            'is_team_admin' => ['nullable', 'boolean'],
        ]);

        $email = strtolower(trim($data['email']));
        $existingUser = User::where('email', $email)->first();

        if ($existingUser) {
            OrganizationMember::updateOrCreate(
                ['organization_id' => $organization->id, 'user_id' => $existingUser->id],
                [
                    'roles' => $data['roles'],
                    'is_team_admin' => $request->boolean('is_team_admin'),
                    'is_active' => true,
                ]
            );

            ActivityLog::record(Auth::id(), 'Organization', $organization->id, 'member_added', "{$email} ditambahkan ke {$organization->name}.");
            return back()->with('success', "{$email} langsung ditambahkan ke tim {$organization->name}.");
        }

        $token = bin2hex(random_bytes(32));
        $invitation = TeamInvitation::create([
            'organization_id' => $organization->id,
            'email' => $email,
            'roles' => $data['roles'],
            'is_team_admin' => $request->boolean('is_team_admin'),
            'token' => $token,
            'invited_by' => Auth::id(),
            'expires_at' => now()->addDays(7),
        ]);

        $acceptUrl = route('invitations.show', $token);
        try {
            Mail::raw(
                "Anda diundang bergabung ke workspace \"{$organization->name}\" di KMO Institut Hijau Indonesia.\nKlik tautan berikut untuk bergabung: {$acceptUrl}",
                fn ($m) => $m->to($email)->subject("[KMO IHI] Undangan Bergabung Tim: {$organization->name}")
            );
        } catch (\Throwable $e) {
            // Fallback silently
        }

        return back()->with('success', "Undangan dikirim ke {$email}. Link gabung: {$acceptUrl}");
    }

    public function showInvitation(string $token)
    {
        $invitation = TeamInvitation::with('organization')
            ->where('token', $token)
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->firstOrFail();

        return view('workspace.invitation', compact('invitation'));
    }

    public function acceptInvitation(Request $request, string $token)
    {
        $invitation = TeamInvitation::with('organization')
            ->where('token', $token)
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->firstOrFail();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $user = User::updateOrCreate(
            ['email' => $invitation->email],
            [
                'name' => $data['name'],
                'whatsapp' => $data['whatsapp'] ?? null,
                'password' => Hash::make($data['password']),
                'role' => $invitation->is_team_admin ? 'admin_team' : 'contributor',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        OrganizationMember::updateOrCreate(
            ['organization_id' => $invitation->organization_id, 'user_id' => $user->id],
            [
                'roles' => $invitation->roles ?? ['copywriter'],
                'is_team_admin' => $invitation->is_team_admin,
                'is_active' => true,
            ]
        );

        $invitation->update(['accepted_at' => now()]);
        Auth::login($user, true);

        return redirect()->route('teams.show', $invitation->organization_id)
            ->with('success', "Selamat datang di workspace {$invitation->organization->name}!");
    }

    public function showContent(Content $content)
    {
        $content->load(['organization.members.user', 'request', 'pic', 'tasks.assignee', 'revisions.user']);
        $user = Auth::user();

        if (!$user->isSuperAdmin() && !$user->memberships()->where('organization_id', $content->organization_id)->exists() && $content->pic_user_id !== $user->id) {
            abort(403, 'Anda tidak memiliki akses ke workspace konten ini.');
        }

        $members = $content->organization->members;
        $canDelegate = $user->isTeamAdminOf($content->organization_id);

        return view('workspace.content', compact('content', 'members', 'canDelegate', 'user'));
    }

    public function delegateTask(Request $request, Content $content)
    {
        if (!Auth::user()->isTeamAdminOf($content->organization_id)) {
            abort(403);
        }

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
            app(KmoNotificationService::class)->notifyUsers(
                $assignee,
                "Tugas Baru: {$data['title']}",
                "Anda ditugaskan sebagai " . ucfirst($data['role_type']) . " untuk konten \"{$content->title}\".",
                route('contents.show', $content),
                'task_assigned'
            );
        }

        return back()->with('success', 'Tugas berhasil didelegasikan.');
    }

    public function updateProduction(Request $request, Content $content)
    {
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

    public function qcDecision(Request $request, Content $content)
    {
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

    public function submitEvidenceAndComplete(Request $request, Content $content)
    {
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
}
