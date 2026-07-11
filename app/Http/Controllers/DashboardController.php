<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Quote;
use App\Models\Shortcut;
use App\Models\Task;
use App\Models\WorkspaceMember;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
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

        $isWorkspaceAdmin = $workspaceId
            ? WorkspaceMember::where('workspace_id', $workspaceId)
                ->where('user_id', $user->id)
                ->whereIn('role', ['owner', 'admin'])
                ->exists()
            : false;

        $projectIds = $workspaceId
            ? Project::where('workspace_id', $workspaceId)
                ->when(!$isWorkspaceAdmin, fn ($q) => $q->where(function ($sq) use ($user) {
                    $sq->where('manager_id', $user->id)
                        ->orWhereHas('members', fn ($memberQuery) => $memberQuery->where('users.id', $user->id));
                }))
                ->pluck('id')
            : collect();

        $quickShortcuts = $workspaceId
            ? Shortcut::where('is_active', true)
                ->where('show_on_dashboard', true)
                ->where(function ($q) use ($user, $workspaceId, $projectIds) {
                    $q->where(fn ($sq) => $sq->where('scope', 'personal')->where('user_id', $user->id))
                        ->orWhere(fn ($sq) => $sq->where('scope', 'workspace')->where('workspace_id', $workspaceId))
                        ->orWhere(fn ($sq) => $sq->where('scope', 'project')->whereIn('project_id', $projectIds));
                })
                ->orderByDesc('is_favorite')
                ->orderBy('sort_order')
                ->orderBy('order')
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

        [$activeQuotes, $currentQuoteIndex] = $this->dashboardQuotes();

        return Inertia::render('Dashboard', [
            'myTasks'         => $myTasks,
            'overdueTasks'    => $overdueTasks,
            'todayTasks'      => $todayTasks,
            'activeProjects'  => $activeProjects,
            'quickShortcuts'   => $quickShortcuts,
            'recentActivities'=> $recentActivities,
            'activeQuotes'    => $activeQuotes,
            'currentQuoteIndex' => $currentQuoteIndex,
        ]);
    }

    private function dashboardQuotes(): array
    {
        if (!Schema::hasTable('quotes')) {
            return [collect(), 0];
        }

        $quotes = Quote::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'content', 'author']);

        if ($quotes->isEmpty()) {
            return [collect(), 0];
        }

        $index = random_int(0, $quotes->count() - 1);

        return [$quotes->values(), $index];
    }
}
