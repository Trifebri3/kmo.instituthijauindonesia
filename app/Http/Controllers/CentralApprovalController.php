<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Content;
use App\Models\ContentRequest;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\TeamInvitation;
use App\Models\User;
use App\Services\KmoNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class CentralApprovalController extends Controller
{
    public function index(Request $request)
    {
        $statusFilter = (string) $request->query('status', '');
        $orgFilter = $request->query('organization_id');

        $requests = ContentRequest::with(['contents.organization', 'reviewer'])
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->latest()
            ->limit(50)
            ->get();

        $contents = Content::with(['organization', 'pic', 'request', 'tasks'])
            ->when($orgFilter, fn ($q) => $q->where('organization_id', $orgFilter))
            ->latest()
            ->limit(60)
            ->get();

        $organizations = Organization::withCount(['members', 'contents'])->orderBy('name')->get();

        $stats = [
            'total_requests' => ContentRequest::count(),
            'pending_approval' => ContentRequest::whereIn('status', ['new', 'under_review'])->count(),
            'approved_distributed' => ContentRequest::whereIn('status', ['approved', 'distributed'])->count(),
            'rejected' => ContentRequest::where('status', 'rejected')->count(),
            'in_production' => Content::whereIn('status', ['assigned', 'in_progress'])->count(),
            'qc_queue' => Content::whereIn('status', ['submitted', 'qc_revision'])->count(),
            'awaiting_evidence' => Content::where('output_type', 'publication_required')->whereIn('status', ['qc_approved', 'published'])->count(),
            'completed' => Content::where('status', 'completed')->count(),
        ];

        $logs = ActivityLog::with('user')->latest('created_at')->limit(30)->get();
        $allMembers = OrganizationMember::with(['user', 'organization'])->latest()->get();
        $pendingInvitations = TeamInvitation::with('organization')
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->latest()
            ->get();

        return view('admin.index', compact(
            'requests',
            'contents',
            'organizations',
            'stats',
            'logs',
            'statusFilter',
            'orgFilter',
            'allMembers',
            'pendingInvitations'
        ));
    }

    public function approveAndDistribute(Request $request, ContentRequest $contentRequest)
    {
        $data = $request->validate([
            'organization_ids' => ['required', 'array', 'min:1'],
            'organization_ids.*' => ['exists:organizations,id'],
            'review_notes' => ['nullable', 'string'],
        ]);

        $createdContents = DB::transaction(function () use ($contentRequest, $data) {
            $contentRequest->update([
                'status' => 'distributed',
                'review_notes' => $data['review_notes'] ?? $contentRequest->review_notes,
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);

            $list = [];
            foreach ($data['organization_ids'] as $orgId) {
                $existing = Content::where('content_request_id', $contentRequest->id)
                    ->where('organization_id', $orgId)
                    ->first();
                if ($existing) {
                    continue;
                }

                $nextNum = (Content::max('id') ?? 0) + 1;
                $code = 'CNT-' . now()->format('Ym') . '-' . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);

                $content = Content::create([
                    'content_code' => $code,
                    'content_request_id' => $contentRequest->id,
                    'organization_id' => $orgId,
                    'title' => $contentRequest->title,
                    'output_type' => $contentRequest->output_type,
                    'output_format' => $contentRequest->output_format,
                    'platforms' => $contentRequest->platforms,
                    'target_publish_date' => $contentRequest->target_publish_date,
                    'status' => 'assigned',
                ]);

                ActivityLog::record(Auth::id(), 'Content', $content->id, 'distributed', "Konten {$code} didistribusikan ke tim #{$orgId}.");
                $list[] = $content;
            }

            ActivityLog::record(Auth::id(), 'ContentRequest', $contentRequest->id, 'approved_distributed', "Request {$contentRequest->request_code} disetujui & didistribusikan.");
            return $list;
        });

        $notifier = app(KmoNotificationService::class);
        $notifier->sendEmail(
            $contentRequest->requester_email,
            "Request {$contentRequest->request_code} Disetujui",
            "Pengajuan konten Anda ({$contentRequest->request_code} - {$contentRequest->title}) telah disetujui dan didistribusikan ke tim pelaksana.",
            route('public.track', ['code' => $contentRequest->request_code])
        );

        foreach ($createdContents as $cnt) {
            $teamAdmins = User::whereHas('memberships', fn ($q) => $q->where('organization_id', $cnt->organization_id)->where('is_team_admin', true))->get();
            $notifier->notifyUsers(
                $teamAdmins,
                "Konten Baru {$cnt->content_code}",
                "Super Admin mendistribusikan \"{$cnt->title}\" ke tim Anda. Silakan delegasikan tugas.",
                route('contents.show', $cnt),
                'content_assigned'
            );
        }

        return back()->with('success', 'Pengajuan disetujui dan didistribusikan ke ' . count($createdContents) . ' tim.');
    }

    public function requestRevision(Request $request, ContentRequest $contentRequest)
    {
        $data = $request->validate(['review_notes' => ['required', 'string']]);
        $contentRequest->update([
            'status' => 'revision_needed',
            'review_notes' => $data['review_notes'],
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);
        ActivityLog::record(Auth::id(), 'ContentRequest', $contentRequest->id, 'revision_requested', $data['review_notes']);

        return back()->with('success', "Permintaan revisi dikirim untuk {$contentRequest->request_code}.");
    }

    public function reject(Request $request, ContentRequest $contentRequest)
    {
        $data = $request->validate(['review_notes' => ['required', 'string']]);
        $contentRequest->update([
            'status' => 'rejected',
            'review_notes' => $data['review_notes'],
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);
        ActivityLog::record(Auth::id(), 'ContentRequest', $contentRequest->id, 'rejected', $data['review_notes']);

        return back()->with('success', "Pengajuan {$contentRequest->request_code} ditolak.");
    }

    public function storeOrganization(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:institusi,bidang,divisi,program,unit,tim_khusus'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $data['slug'] = Str::slug($data['name']) . '-' . Str::random(4);
        $data['is_active'] = true;

        Organization::create($data);

        return back()->with('success', "Struktur organisasi \"{$data['name']}\" berhasil dibuat.");
    }

    public function inviteOrProvisionMember(Request $request)
    {
        $data = $request->validate([
            'organization_id' => ['required', 'exists:organizations,id'],
            'email' => ['required', 'email', 'max:180'],
            'mode' => ['required', 'in:invite,direct'],
            'name' => ['nullable', 'string', 'max:150'],
            'password' => ['nullable', 'string', 'min:6'],
            'roles' => ['required', 'array', 'min:1'],
            'is_team_admin' => ['nullable', 'boolean'],
        ]);

        $organization = Organization::findOrFail($data['organization_id']);
        $email = Str::lower(trim($data['email']));
        $isTeamAdmin = $request->boolean('is_team_admin');
        $roles = array_values($data['roles']);

        if ($data['mode'] === 'direct') {
            $request->validate([
                'name' => ['required', 'string', 'max:150'],
                'password' => ['required', 'string', 'min:6'],
            ]);

            $existing = User::where('email', $email)->first();
            $targetRole = ($existing && $existing->role === 'super_admin')
                ? 'super_admin'
                : ($isTeamAdmin ? 'ketua_tim' : ($existing && in_array($existing->role, ['ketua_tim', 'admin_team'], true) ? 'ketua_tim' : 'user'));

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

            ActivityLog::record(Auth::id(), 'Organization', $organization->id, 'member_provisioned', "Super Admin mengaktifkan akun {$email} di {$organization->name} (" . implode(', ', $roles) . ").");

            return back()->with('success', "Akun {$email} berhasil diaktifkan di {$organization->name} dan sudah bisa login di /login menggunakan email & kata sandi.");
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

            ActivityLog::record(Auth::id(), 'Organization', $organization->id, 'member_added', "Super Admin menambahkan {$email} ke {$organization->name}.");
            return back()->with('success', "{$email} sudah terdaftar dan langsung ditambahkan ke {$organization->name} dengan role: " . implode(', ', $roles) . '.');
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
                "Anda diundang oleh Super Admin untuk bergabung ke workspace \"{$organization->name}\" di KMO Institut Hijau Indonesia.\n"
                . "Role Anda: " . implode(', ', $roles) . ($isTeamAdmin ? ' (Admin Tim)' : '') . "\n\n"
                . "Klik tautan berikut untuk membuat kata sandi dan masuk: {$acceptUrl}",
                fn ($m) => $m->to($email)->subject("[KMO IHI] Undangan Bergabung Tim: {$organization->name}")
            );
        } catch (\Throwable $e) {
            // Fallback silently
        }

        ActivityLog::record(Auth::id(), 'Organization', $organization->id, 'member_invited', "Super Admin mengundang {$email} ke {$organization->name}.");

        return back()->with('success', "Undangan dikirim ke {$email}. Link gabung (berlaku 7 hari): {$acceptUrl}");
    }

    public function updateMemberRoles(Request $request, OrganizationMember $member)
    {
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

        return back()->with('success', "Role {$member->user?->email} di {$member->organization?->name} berhasil diperbarui.");
    }

    public function removeMember(OrganizationMember $member)
    {
        $email = $member->user?->email ?? 'anggota';
        $member->delete();
        return back()->with('success', "{$email} berhasil dihapus dari workspace tim.");
    }

    public function cancelInvitation(TeamInvitation $invitation)
    {
        $email = $invitation->email;
        $invitation->delete();
        return back()->with('success', "Undangan untuk {$email} dibatalkan.");
    }
}
