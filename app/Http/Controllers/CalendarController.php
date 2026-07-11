<?php

namespace App\Http\Controllers;

use App\Models\CalendarEvent;
use App\Models\Project;
use App\Models\Task;
use App\Models\WorkspaceMember;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CalendarController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $workspaceId = $user->current_workspace_id ?? $user->workspaces()->first()?->id;
        $year = (int) $request->get('year', now()->year);
        $month = (int) $request->get('month', now()->month);
        $monthStart = now()->setDate($year, $month, 1)->startOfMonth();
        $monthEnd = (clone $monthStart)->endOfMonth();

        $isWorkspaceAdmin = WorkspaceMember::where('workspace_id', $workspaceId)
            ->where('user_id', $user->id)
            ->whereIn('role', ['owner', 'admin'])
            ->exists();

        $tasks = Task::where('assigned_to', $user->id)
            ->whereNotNull('due_date')
            ->whereNotIn('status', ['cancelled'])
            ->with(['project:id,name,cover_color'])
            ->get(['id', 'title', 'due_date', 'start_date', 'status', 'priority', 'project_id']);

        $projectQuery = Project::where('workspace_id', $workspaceId)
            ->when(!$isWorkspaceAdmin, fn ($q) => $q->where(function ($sq) use ($user) {
                $sq->where('manager_id', $user->id)
                    ->orWhereHas('members', fn ($memberQuery) => $memberQuery->where('users.id', $user->id));
            }));

        $projects = (clone $projectQuery)
            ->orderBy('name')
            ->get(['id', 'name', 'cover_color']);

        $visibleProjectIds = (clone $projectQuery)->pluck('id');

        $events = CalendarEvent::where('workspace_id', $workspaceId)
            ->where(function ($q) use ($user, $isWorkspaceAdmin, $visibleProjectIds) {
                if ($isWorkspaceAdmin) {
                    return;
                }

                $q->where('user_id', $user->id)
                    ->orWhereIn('project_id', $visibleProjectIds);
            })
            ->where(function ($q) use ($monthStart, $monthEnd) {
                $q->whereBetween('start_at', [$monthStart, $monthEnd])
                    ->orWhere(function ($sq) use ($monthStart, $monthEnd) {
                        $sq->whereNotNull('end_at')
                            ->where('start_at', '<=', $monthEnd)
                            ->where('end_at', '>=', $monthStart);
                    });
            })
            ->with(['project:id,name,cover_color', 'user:id,name'])
            ->orderBy('start_at')
            ->get();

        return Inertia::render('Calendar', [
            'tasks' => $tasks,
            'events' => $events,
            'projects' => $projects,
            'year'  => $year,
            'month' => $month,
        ]);
    }
}
