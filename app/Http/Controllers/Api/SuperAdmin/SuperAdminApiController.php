<?php

namespace App\Http\Controllers\Api\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\ContentRequest;
use App\Models\Organization;

class SuperAdminApiController extends Controller
{
    public function overview()
    {
        return response()->json([
            'data' => [
                'total_requests' => ContentRequest::count(),
                'pending_approval' => ContentRequest::whereIn('status', ['new', 'under_review'])->count(),
                'in_production' => Content::whereIn('status', ['assigned', 'in_progress'])->count(),
                'qc_queue' => Content::whereIn('status', ['submitted', 'qc_revision'])->count(),
                'completed' => Content::where('status', 'completed')->count(),
                'organizations' => Organization::count(),
            ],
        ]);
    }

    public function requests()
    {
        $items = ContentRequest::with(['contents.organization:id,name', 'reviewer:id,name'])
            ->latest()
            ->limit(60)
            ->get();

        return response()->json(['data' => $items]);
    }
}
