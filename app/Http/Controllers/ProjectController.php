<?php

namespace App\Http\Controllers;

use App\Models\Board;
use App\Models\BoardColumn;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $workspaceId = $user->current_workspace_id
            ?? $user->workspaces()->first()?->id;

        $projects = Project::where('workspace_id', $workspaceId)
            ->whereHas('members', fn ($q) => $q->where('user_id', $user->id))
            ->orWhere(function ($q) use ($workspaceId, $user) {
                $q->where('workspace_id', $workspaceId)
                  ->where('manager_id', $user->id);
            })
            ->with(['manager:id,name,avatar'])
            ->withCount(['tasks', 'tasks as completed_tasks_count' => fn ($q) => $q->where('status', 'done')])
            ->orderByDesc('updated_at')
            ->paginate(12);

        return Inertia::render('Project/Index', [
            'projects'    => $projects,
            'workspaceId' => $workspaceId,
        ]);
    }

    public function create(Request $request): Response
    {
        $user = $request->user();
        $workspaceId = $user->current_workspace_id ?? $user->workspaces()->first()?->id;

        $members = $workspaceId
            ? Workspace::find($workspaceId)?->members()->select('users.id', 'users.name', 'users.avatar')->get()
            : collect();

        return Inertia::render('Project/Create', [
            'workspaceId' => $workspaceId,
            'members'     => $members,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $workspaceId = $user->current_workspace_id ?? $user->workspaces()->first()?->id;

        $validated = $request->validate([
            'name'        => 'required|string|max:150',
            'code'        => 'nullable|string|max:10|alpha_dash',
            'description' => 'nullable|string',
            'client_name' => 'nullable|string|max:100',
            'manager_id'  => 'nullable|exists:users,id',
            'start_date'  => 'nullable|date',
            'end_date'    => 'nullable|date|after_or_equal:start_date',
            'priority'    => 'in:low,medium,high,urgent',
            'budget'      => 'nullable|numeric|min:0',
            'cover_color' => 'nullable|string|max:7',
        ]);

        $project = Project::create(array_merge($validated, [
            'workspace_id' => $workspaceId,
            'status'       => 'draft',
        ]));

        // Auto-add creator as project manager member
        ProjectMember::create([
            'project_id' => $project->id,
            'user_id'    => $user->id,
            'role'       => 'manager',
            'added_by'   => $user->id,
        ]);

        // Create default board with default columns
        $board = Board::create([
            'project_id' => $project->id,
            'name'       => 'Main Board',
            'is_default' => true,
            'order'      => 0,
        ]);

        $defaultColumns = [
            ['name' => 'Backlog',     'color' => '#94a3b8', 'order' => 0, 'auto_complete' => false],
            ['name' => 'To Do',       'color' => '#60a5fa', 'order' => 1, 'auto_complete' => false],
            ['name' => 'In Progress', 'color' => '#f59e0b', 'order' => 2, 'auto_complete' => false],
            ['name' => 'Review',      'color' => '#a78bfa', 'order' => 3, 'auto_complete' => false],
            ['name' => 'Done',        'color' => '#34d399', 'order' => 4, 'auto_complete' => true],
        ];

        foreach ($defaultColumns as $col) {
            BoardColumn::create(array_merge($col, ['board_id' => $board->id]));
        }

        return redirect()->route('projects.show', $project)->with('success', 'Project berhasil dibuat.');
    }

    public function show(Project $project): Response
    {
        $this->authorize('view', $project);

        $project->load([
            'manager:id,name,avatar',
            'members:id,name,avatar,email',
            'boards.columns',
        ]);

        return Inertia::render('Project/Show/Index', [
            'project' => $project,
        ]);
    }

    public function edit(Project $project): Response
    {
        $this->authorize('update', $project);

        $members = $project->workspace->members()->select('users.id', 'users.name', 'users.avatar')->get();

        return Inertia::render('Project/Edit', [
            'project' => $project,
            'members' => $members,
        ]);
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        $this->authorize('update', $project);

        $validated = $request->validate([
            'name'        => 'required|string|max:150',
            'code'        => 'nullable|string|max:10|alpha_dash',
            'description' => 'nullable|string',
            'client_name' => 'nullable|string|max:100',
            'manager_id'  => 'nullable|exists:users,id',
            'start_date'  => 'nullable|date',
            'end_date'    => 'nullable|date|after_or_equal:start_date',
            'status'      => 'in:draft,planning,active,on_hold,completed,cancelled,archived',
            'priority'    => 'in:low,medium,high,urgent',
            'budget'      => 'nullable|numeric|min:0',
            'cover_color' => 'nullable|string|max:7',
            'progress'    => 'nullable|integer|min:0|max:100',
        ]);

        $project->update($validated);

        return back()->with('success', 'Project diperbarui.');
    }

    public function destroy(Project $project): RedirectResponse
    {
        $this->authorize('delete', $project);

        $project->delete();

        return redirect()->route('projects.index')->with('success', 'Project dihapus.');
    }

    public function archive(Project $project): RedirectResponse
    {
        $this->authorize('update', $project);

        $project->update(['status' => 'archived']);

        return back()->with('success', 'Project diarsipkan.');
    }
}
