<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Concerns\HandlesContentProduction;
use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\ContentRequest;
use App\Models\ContentTask;
use Illuminate\Support\Facades\Auth;

class UserDashboardController extends Controller
{
    use HandlesContentProduction;

    public function index()
    {
        $user = Auth::user();

        $myOrganizations = $user->organizations()
            ->where('organizations.is_active', true)
            ->withCount(['members', 'contents'])
            ->get();

        $myTasks = ContentTask::with(['content.organization'])
            ->where('assigned_to', $user->id)
            ->orderByRaw("CASE WHEN status IN ('assigned', 'in_progress', 'revision') THEN 0 ELSE 1 END")
            ->orderBy('deadline')
            ->limit(25)
            ->get();

        $orgIds = $myOrganizations->pluck('id')->all();
        $recentContents = Content::with(['organization', 'pic', 'tasks.assignee'])
            ->where(function ($q) use ($orgIds, $user) {
                $q->whereIn('organization_id', $orgIds)
                    ->orWhere('pic_user_id', $user->id)
                    ->orWhereHas('tasks', fn ($tq) => $tq->where('assigned_to', $user->id));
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

        return view('user.dashboard', compact('user', 'myOrganizations', 'myTasks', 'recentContents', 'myRequests'));
    }

    public function showContent(Content $content)
    {
        $this->authorizeContentAccess($content);
        $content->load(['organization.members.user', 'request', 'pic', 'tasks.assignee', 'revisions.user']);
        $user = Auth::user();

        return view('user.content', compact('content', 'user'));
    }
}
