<?php

namespace App\Http\Controllers;

use App\Models\Board;
use App\Models\BoardColumn;
use App\Models\BusinessUnit;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    private const PROJECT_UNDO_WINDOW_MINUTES = 15;

    public function index(Request $request): Response
    {
        $user = $request->user();
        $workspaceId = $this->currentWorkspaceId($request);

        $isWorkspaceAdmin = WorkspaceMember::where('workspace_id', $workspaceId)
            ->where('user_id', $user->id)
            ->whereIn('role', ['owner', 'admin'])
            ->exists();

        $projects = Project::where('workspace_id', $workspaceId)
            ->when(!$isWorkspaceAdmin, fn ($q) => $q->where(function ($sq) use ($user) {
                $sq->whereHas('members', fn ($memberQuery) => $memberQuery->where('user_id', $user->id))
                    ->orWhere('manager_id', $user->id);
            }))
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
        $workspaceId = $this->currentWorkspaceId($request);

        $members = $workspaceId
            ? Workspace::find($workspaceId)?->members()->select('users.id', 'users.name', 'users.avatar')->get()
            : collect();

        return Inertia::render('Project/Create', [
            'workspaceId' => $workspaceId,
            'members'     => $members,
            'businessUnits' => $workspaceId
                ? BusinessUnit::where('workspace_id', $workspaceId)->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'color'])
                : collect(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $workspaceId = $this->currentWorkspaceId($request);

        $validated = $request->validate([
            'business_unit_id' => [
                'nullable',
                Rule::exists('business_units', 'id')->where(fn ($query) => $query->where('workspace_id', $workspaceId)),
            ],
            'name'        => 'required|string|max:150',
            'code'        => 'nullable|string|max:10|alpha_dash',
            'description' => 'nullable|string',
            'client_name' => 'nullable|string|max:100',
            'manager_id'  => ['nullable', $this->workspaceMemberExists($workspaceId)],
            'start_date'  => 'nullable|date',
            'end_date'    => 'nullable|date|after_or_equal:start_date',
            'priority'    => 'in:low,medium,high,urgent',
            'budget'      => 'nullable|numeric|min:0',
            'cover_color' => 'nullable|string|max:7',
        ]);

        $validated['progress'] = 0;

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
            'businessUnit:id,name,color',
            'manager:id,name,avatar',
            'members:id,name,avatar,email',
            'boards.columns.tasks.assignee:id,name,avatar',
            'boards.columns.tasks.labels',
            'documents' => fn ($q) => $q->latest(),
            'documents.user:id,name',
            'shortcuts' => fn ($q) => $q->where('is_active', true)->orderBy('order')->orderBy('name'),
        ]);

        $workspaceMembers = $project->workspace
            ->members()
            ->select('users.id', 'users.name', 'users.avatar', 'users.email')
            ->get()
            ->map(fn ($user) => array_merge($user->toArray(), ['avatar_url' => $user->avatar_url]));

        $activities = \Spatie\Activitylog\Models\Activity::query()
            ->where(function ($q) use ($project) {
                $q->where(fn ($sq) => $sq
                    ->where('subject_type', Project::class)
                    ->where('subject_id', $project->id))
                    ->orWhere('properties->project_id', $project->id);
            })
            ->with('causer:id,name,avatar')
            ->latest()
            ->limit(30)
            ->get();

        return Inertia::render('Project/Show/Index', [
            'project' => $project,
            'workspaceMembers' => $workspaceMembers,
            'activities' => $activities,
        ]);
    }

    public function edit(Project $project): Response
    {
        $this->authorize('update', $project);

        $members = $project->workspace->members()->select('users.id', 'users.name', 'users.avatar')->get();

        return Inertia::render('Project/Edit', [
            'project' => $project,
            'members' => $members,
            'businessUnits' => BusinessUnit::where('workspace_id', $project->workspace_id)->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'color']),
        ]);
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        $this->authorize('update', $project);

        $validated = $request->validate([
            'business_unit_id' => [
                'nullable',
                Rule::exists('business_units', 'id')->where(fn ($query) => $query->where('workspace_id', $project->workspace_id)),
            ],
            'name'        => 'required|string|max:150',
            'code'        => 'nullable|string|max:10|alpha_dash',
            'description' => 'nullable|string',
            'client_name' => 'nullable|string|max:100',
            'manager_id'  => ['nullable', $this->workspaceMemberExists($project->workspace_id)],
            'start_date'  => 'nullable|date',
            'end_date'    => 'nullable|date|after_or_equal:start_date',
            'status'      => 'in:draft,planning,active,on_hold,completed,cancelled,archived',
            'priority'    => 'in:low,medium,high,urgent',
            'budget'      => 'nullable|numeric|min:0',
            'cover_color' => 'nullable|string|max:7',
            'progress'    => 'nullable|integer|min:0|max:100',
        ]);

        if (array_key_exists('progress', $validated) && $validated['progress'] === null) {
            $validated['progress'] = 0;
        }

        $project->update($validated);

        return back()->with('success', 'Project diperbarui.');
    }

    public function destroy(Project $project): RedirectResponse
    {
        $this->authorize('delete', $project);

        $projectName = $project->name;
        $projectId = $project->id;
        $project->delete();

        return redirect()
            ->route('projects.index')
            ->with('success', "Project {$projectName} dihapus.")
            ->with('undo', [
                'type' => 'project_delete',
                'label' => "Project {$projectName} dihapus.",
                'action_label' => 'Undo',
                'shortcut' => 'Ctrl+Z',
                'url' => route('projects.restore', $projectId),
                'expires_at' => now()->addMinutes(self::PROJECT_UNDO_WINDOW_MINUTES)->toIso8601String(),
            ]);
    }

    public function restore(Request $request, int $projectId): RedirectResponse
    {
        $project = Project::withTrashed()->findOrFail($projectId);

        $this->authorize('restore', $project);

        if (!$project->trashed()) {
            return redirect()
                ->route('projects.show', $project)
                ->with('error', 'Project tidak dalam status terhapus.');
        }

        if ($this->undoWindowExpired($project->deleted_at)) {
            return redirect()
                ->route('projects.index')
                ->with('error', 'Batas waktu undo project sudah habis.');
        }

        $project->restore();

        return redirect()
            ->route('projects.show', $project)
            ->with('success', "Project {$project->name} berhasil dikembalikan.");
    }

    public function archive(Project $project): RedirectResponse
    {
        $this->authorize('update', $project);

        $project->update(['status' => 'archived']);

        return back()->with('success', 'Project diarsipkan.');
    }

    private function undoWindowExpired(?CarbonInterface $deletedAt): bool
    {
        if (!$deletedAt) {
            return true;
        }

        return $deletedAt->lt(now()->subMinutes(self::PROJECT_UNDO_WINDOW_MINUTES));
    }
}
