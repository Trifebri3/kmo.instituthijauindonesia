<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Content;
use App\Models\ContentRequest;
use App\Models\Organization;
use App\Models\User;
use App\Services\KmoNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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

        return view('admin.index', compact('requests', 'contents', 'organizations', 'stats', 'logs', 'statusFilter', 'orgFilter'));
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
}
