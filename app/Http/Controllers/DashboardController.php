<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $workspaceId = $user->current_workspace_id
            ?? $user->workspaces()->first()?->id;

        $myTasks = Task::where('assigned_to', $user->id)
            ->whereNotIn('status', ['done', 'cancelled'])
            ->with(['project:id,name,cover_color', 'column:id,name'])
            ->orderBy('due_date')
            ->limit(10)
            ->get();

        $overdueTasks = Task::where('assigned_to', $user->id)
            ->whereNotIn('status', ['done', 'cancelled'])
            ->whereNotNull('due_date')
            ->where('due_date', '<', now()->toDateString())
            ->with(['project:id,name,cover_color'])
            ->count();

        $todayTasks = Task::where('assigned_to', $user->id)
            ->whereNotIn('status', ['done', 'cancelled'])
            ->whereDate('due_date', today())
            ->count();

        $activeProjects = $workspaceId
            ? Project::where('workspace_id', $workspaceId)
                ->whereIn('status', ['active', 'planning'])
                ->with(['manager:id,name,avatar'])
                ->orderByDesc('updated_at')
                ->limit(6)
                ->get()
            : collect();

        $recentActivities = $workspaceId
            ? \Spatie\Activitylog\Models\Activity::where(function ($q) use ($workspaceId) {
                    $q->where('properties->workspace_id', $workspaceId);
                })
                ->with('causer:id,name,avatar')
                ->latest()
                ->limit(15)
                ->get()
            : collect();

        return Inertia::render('Dashboard', [
            'myTasks'         => $myTasks,
            'overdueTasks'    => $overdueTasks,
            'todayTasks'      => $todayTasks,
            'activeProjects'  => $activeProjects,
            'recentActivities'=> $recentActivities,
        ]);
    }
}
