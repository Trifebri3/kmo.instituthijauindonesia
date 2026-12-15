<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ContentRequest;
use App\Models\Organization;
use App\Models\User;
use App\Services\KmoNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PublicRequestController extends Controller
{
    public function create()
    {
        return view('public.request', [
            'organizations' => Organization::where('is_active', true)->orderBy('name')->get(),
            'user' => Auth::user(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'requester_name' => ['required', 'string', 'max:150'],
            'requester_email' => ['required', 'email', 'max:180'],
            'requester_whatsapp' => ['required', 'string', 'max:30'],
            'source_unit' => ['required', 'string', 'max:150'],
            'content_type' => ['required', 'string', 'max:100'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string'],
            'justification' => ['required', 'string'],
            'publication_goal' => ['nullable', 'string', 'max:255'],
            'target_audience' => ['nullable', 'string', 'max:255'],
            'platforms' => ['nullable', 'array'],
            'output_type' => ['required', 'in:publication_required,production_only'],
            'output_format' => ['required', 'string', 'max:100'],
            'target_publish_date' => ['nullable', 'date'],
            'urgency' => ['required', 'in:low,normal,high,urgent'],
            'reference_url' => ['nullable', 'url', 'max:500'],
            'attachment' => ['nullable', 'file', 'max:5120'],
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('kmo/attachments', 'public');
        }

        $nextId = (ContentRequest::max('id') ?? 0) + 1;
        $requestCode = 'REQ-' . now()->format('Ym') . '-' . str_pad((string) $nextId, 4, '0', STR_PAD_LEFT);

        $created = ContentRequest::create([
            'request_code' => $requestCode,
            'user_id' => Auth::id(),
            'requester_name' => $data['requester_name'],
            'requester_email' => strtolower(trim($data['requester_email'])),
            'requester_whatsapp' => $data['requester_whatsapp'],
            'source_unit' => $data['source_unit'],
            'content_type' => $data['content_type'],
            'title' => $data['title'],
            'description' => $data['description'],
            'justification' => $data['justification'],
            'publication_goal' => $data['publication_goal'] ?? null,
            'target_audience' => $data['target_audience'] ?? null,
            'platforms' => $data['platforms'] ?? [],
            'output_type' => $data['output_type'],
            'output_format' => $data['output_format'],
            'target_publish_date' => $data['target_publish_date'] ?? null,
            'urgency' => $data['urgency'],
            'reference_url' => $data['reference_url'] ?? null,
            'attachment_path' => $attachmentPath,
            'status' => 'new',
        ]);

        ActivityLog::record(Auth::id(), 'ContentRequest', $created->id, 'submitted', "Request {$requestCode} diajukan oleh {$created->requester_name}.");

        // Notifikasi real-time PWA + Email ke seluruh Super Admin
        $admins = User::where('role', 'super_admin')->where('is_active', true)->get();
        app(KmoNotificationService::class)->notifyUsers(
            $admins,
            "Request Baru {$requestCode}",
            "{$created->requester_name} ({$created->source_unit}) mengajukan: {$created->title}",
            route('admin.index'),
            'request_new'
        );

        return redirect()->route('public.track', ['code' => $requestCode])
            ->with('success', "Pengajuan berhasil dikirim! Simpan Nomor Tiket Anda: {$requestCode}");
    }

    public function track(Request $request)
    {
        $code = trim((string) $request->query('code', ''));
        $record = $code !== ''
            ? ContentRequest::with([
                'reviewer',
                'contents.organization',
                'contents.pic',
                'contents.tasks.assignee',
                'contents.revisions.user',
            ])->where('request_code', $code)->first()
            : null;

        return view('public.track', [
            'code' => $code,
            'record' => $record,
        ]);
    }
}
