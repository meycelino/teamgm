<?php

namespace App\Http\Controllers;

use App\Models\Board;
use App\Models\BoardColumn;
use App\Models\Project;
use App\Models\Task;
use App\Services\NotificationService;
use App\Models\WorkspaceMember;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TaskController extends Controller
{
    public function __construct(private readonly NotificationService $notificationService)
    {
    }

    public function create(Request $request): Response
    {
        $user = $request->user();
        $workspaceId = $user->current_workspace_id ?? $user->workspaces()->first()?->id;
        $isWorkspaceAdmin = WorkspaceMember::where('workspace_id', $workspaceId)
            ->where('user_id', $user->id)
            ->whereIn('role', ['owner', 'admin'])
            ->exists();

        $projects = Project::query()
            ->where('workspace_id', $workspaceId)
            ->when(!$isWorkspaceAdmin, fn ($q) => $q->where(function ($sq) use ($user) {
                $sq->where('manager_id', $user->id)
                    ->orWhereHas('members', fn ($memberQuery) => $memberQuery->where('users.id', $user->id));
            }))
            ->with([
                'boards:id,project_id,name,is_default',
                'boards.columns:id,board_id,name,order',
                'members:id,name,avatar',
            ])
            ->orderBy('name')
            ->get();

        return Inertia::render('Task/Create', [
            'projects' => $projects,
        ]);
    }

    public function index(Request $request): Response
    {
        $user = $request->user();

        $tasks = Task::where('assigned_to', $user->id)
            ->whereNotIn('status', ['done', 'cancelled'])
            ->with(['project:id,name,cover_color', 'column:id,name'])
            ->orderByRaw("CASE status WHEN 'in_progress' THEN 0 WHEN 'review' THEN 1 WHEN 'todo' THEN 2 ELSE 3 END")
            ->orderBy('due_date')
            ->paginate(30);

        return Inertia::render('Task/MyTasks', [
            'tasks' => $tasks,
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'project_id'     => 'required|exists:projects,id',
            'board_column_id'=> 'required|exists:board_columns,id',
            'title'          => 'required|string|max:255',
            'description'    => 'nullable|string',
            'priority'       => 'in:low,medium,high,urgent',
            'assigned_to'    => 'nullable|exists:users,id',
            'due_date'       => 'nullable|date',
            'estimated_hours'=> 'nullable|numeric|min:0',
            'parent_task_id' => 'nullable|exists:tasks,id',
            'redirect_to'    => 'nullable|in:show,my_tasks,project,back',
        ]);

        $redirectTo = $validated['redirect_to'] ?? null;
        unset($validated['redirect_to']);

        $column = BoardColumn::with('board.project')->findOrFail($validated['board_column_id']);
        $project = Project::findOrFail($validated['project_id']);

        $this->authorize('manageTasks', $project);

        abort_if($column->board?->project_id !== $project->id, 422, 'Kolom board tidak sesuai dengan project.');

        // Keep new work visible at the top of the column while preserving the team's manual order for existing tasks.
        Task::where('board_column_id', $column->id)->whereNull('parent_task_id')->increment('order');

        $task = Task::create(array_merge($validated, [
            'board_id'    => $column->board_id,
            'reporter_id' => $request->user()->id,
            'status'      => $column->auto_complete ? 'done' : 'todo',
            'progress'    => $column->auto_complete ? 100 : 0,
            'order'       => 0,
        ]));

        $this->notificationService->notifyTaskCreated($task->load('project'), $request->user());

        if ($request->wantsJson()) {
            return response()->json($task->load(['assignee:id,name,avatar', 'labels']));
        }

        if ($redirectTo === 'show') {
            return redirect()->route('tasks.show', $task)->with('success', 'Task dibuat.');
        }

        if ($redirectTo === 'my_tasks') {
            return redirect()->route('my-tasks')->with('success', 'Task dibuat.');
        }

        if ($redirectTo === 'project') {
            return redirect()->route('projects.show', $task->project_id)->with('success', 'Task dibuat.');
        }

        return back()->with('success', 'Task dibuat.');
    }

    public function show(Request $request, Task $task): Response
    {
        $this->authorize('view', $task);

        $task->load([
            'project:id,name,cover_color',
            'column:id,name,color',
            'assignee:id,name,avatar',
            'reporter:id,name,avatar',
            'subtasks.assignee:id,name,avatar',
            'checklists.items',
            'comments.user:id,name,avatar',
            'comments.reactions.user:id,name,avatar',
            'attachments.uploader:id,name,avatar',
            'labels',
        ]);

        return Inertia::render('Task/Show', [
            'task' => $task,
            'members' => $task->project
                ? $task->project->members()->select('users.id', 'users.name', 'users.avatar')->get()
                : collect(),
            'canUpdateTask' => $request->user()->can('update', $task),
            'canUploadAttachments' => $request->user()->can('uploadAttachment', $task),
            'canDeleteAttachments' => $request->user()->can('deleteAttachment', $task),
            'canReorderAttachments' => $request->user()->can('reorderAttachment', $task),
            'canManageAllComments' => $request->user()->can('comment.manage-all')
                || $request->user()->hasRole('super-admin'),
        ]);
    }

    public function edit(Task $task): Response
    {
        $this->authorize('update', $task);

        $task->load([
            'project:id,name,cover_color',
            'column:id,name',
            'assignee:id,name,avatar',
            'reporter:id,name,avatar',
        ]);

        return Inertia::render('Task/Edit', [
            'task' => $task,
            'members' => $task->project
                ? $task->project->members()->select('users.id', 'users.name', 'users.avatar')->get()
                : collect(),
        ]);
    }

    public function update(Request $request, Task $task): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $task);

        $previousAssigneeId = $task->assigned_to;
        $previousStatus = $task->status;

        $validated = $request->validate([
            'title'          => 'sometimes|required|string|max:255',
            'description'    => 'nullable|string',
            'priority'       => 'sometimes|in:low,medium,high,urgent',
            'status'         => 'sometimes|in:backlog,todo,in_progress,review,done,cancelled',
            'assigned_to'    => 'nullable|exists:users,id',
            'due_date'       => 'nullable|date',
            'start_date'     => 'nullable|date',
            'estimated_hours'=> 'nullable|numeric|min:0',
            'progress'       => 'nullable|integer|min:0|max:100',
        ]);

        if (array_key_exists('progress', $validated) && $validated['progress'] === null) {
            $validated['progress'] = 0;
        }

        if (isset($validated['status']) && $validated['status'] === 'done' && $task->status !== 'done') {
            $validated['completed_at'] = now();
            $validated['completed_by'] = $request->user()->id;
            $validated['progress'] = 100;
        }

        if (isset($validated['status']) && $validated['status'] !== 'done' && $task->status === 'done') {
            $validated['completed_at'] = null;
            $validated['completed_by'] = null;
        }

        $task->update($validated);

        $this->notificationService->notifyTaskUpdated($task->fresh('project'), $request->user(), $previousAssigneeId, $previousStatus);

        if ($request->wantsJson()) {
            return response()->json($task->fresh());
        }

        return back()->with('success', 'Task diperbarui.');
    }

    public function destroy(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('delete', $task);

        $projectId = $task->project_id;
        $task->delete();

        if ($request->get('redirect_to') === 'my_tasks') {
            return redirect()->route('my-tasks')->with('success', 'Task dihapus.');
        }

        return redirect()->route('projects.show', $projectId)->with('success', 'Task dihapus.');
    }
}
