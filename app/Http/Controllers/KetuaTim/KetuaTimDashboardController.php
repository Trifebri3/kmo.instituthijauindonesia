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
use Illuminate\Support\Facades\Mail;

class KetuaTimDashboardController extends Controller
{
    use HandlesContentProduction;

    public function index()
    {
        $user = Auth::user();

        $myOrganizations = $user->organizations()
            ->where('organizations.is_active', true)
            ->withCount(['members', 'contents'])
            ->get();

        $orgIds = $myOrganizations->pluck('id')->all();

        $recentContents = Content::with(['organization', 'pic', 'tasks.assignee'])
            ->where(function ($q) use ($orgIds, $user) {
                $q->whereIn('organization_id', $orgIds)->orWhere('pic_user_id', $user->id);
            })
            ->latest()
            ->limit(30)
            ->get();

        $qcQueue = $recentContents->whereIn('status', ['submitted', 'qc_revision']);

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

        return view('ketua_tim.dashboard', compact('user', 'myOrganizations', 'recentContents', 'qcQueue', 'myRequests'));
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

        return view('ketua_tim.team', compact('organization', 'members', 'contents', 'invitations', 'canManageTeam', 'user'));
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
        TeamInvitation::create([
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

    public function showContent(Content $content)
    {
        $this->authorizeContentAccess($content);
        $content->load(['organization.members.user', 'request', 'pic', 'tasks.assignee', 'revisions.user']);
        $user = Auth::user();
        $members = $content->organization->members;
        $canDelegate = $user->isTeamAdminOf($content->organization_id);

        return view('ketua_tim.content', compact('content', 'members', 'canDelegate', 'user'));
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
                route('ketua_tim.contents.show', $content),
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
}
