<?php

namespace App\Http\Controllers\Api\KetuaTim;

use App\Http\Controllers\Controller;
use App\Models\Content;
use Illuminate\Http\Request;

class KetuaTimApiController extends Controller
{
    public function teams(Request $request)
    {
        $teams = $request->user()
            ->organizations()
            ->where('organizations.is_active', true)
            ->wherePivot('is_active', true)
            ->wherePivot('is_team_admin', true)
            ->withCount(['members', 'contents'])
            ->get();

        return response()->json(['data' => $teams]);
    }

    public function contents(Request $request)
    {
        $orgIds = $request->user()
            ->organizations()
            ->where('organizations.is_active', true)
            ->wherePivot('is_active', true)
            ->wherePivot('is_team_admin', true)
            ->pluck('organizations.id')
            ->all();

        $contents = Content::with(['organization:id,name', 'pic:id,name', 'tasks:id,content_id,title,status,role_type'])
            ->whereIn('organization_id', $orgIds)
            ->latest()
            ->limit(60)
            ->get();

        return response()->json(['data' => $contents]);
    }
}
