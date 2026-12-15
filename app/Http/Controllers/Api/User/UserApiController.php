<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use App\Models\ContentRequest;
use App\Models\ContentTask;
use Illuminate\Http\Request;

class UserApiController extends Controller
{
    public function profile(Request $request)
    {
        $user = $request->user();
        return response()->json([
            'role' => $user->normalizedRole(),
            'user' => $user->only(['id', 'name', 'email', 'whatsapp', 'job_title']),
        ]);
    }

    public function requests(Request $request)
    {
        $user = $request->user();
        $items = ContentRequest::with(['contents:id,content_request_id,content_code,status,organization_id'])
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhere('requester_email', strtolower(trim((string) $user->email)));
            })
            ->latest()
            ->limit(50)
            ->get();

        return response()->json(['data' => $items]);
    }

    public function tasks(Request $request)
    {
        $items = ContentTask::with(['content:id,content_code,title,status,target_publish_date,organization_id'])
            ->where('assigned_to', $request->user()->id)
            ->latest()
            ->limit(50)
            ->get();

        return response()->json(['data' => $items]);
    }
}
