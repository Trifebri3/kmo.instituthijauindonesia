<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\CentralApprovalController;
use App\Models\ActivityLog;
use App\Models\Content;
use App\Models\ContentRequest;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\TeamInvitation;
use App\Models\User;
use Illuminate\Http\Request;

class SuperAdminDashboardController extends CentralApprovalController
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
        $allUsers = User::where('is_active', true)->orderBy('name')->get();
        $pendingInvitations = TeamInvitation::with('organization')
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->latest()
            ->get();

        return view('superadmin.dashboard', compact(
            'requests',
            'contents',
            'organizations',
            'stats',
            'logs',
            'statusFilter',
            'orgFilter',
            'allMembers',
            'allUsers',
            'pendingInvitations'
        ));
    }
}
