<?php

namespace App\Http\Controllers;

use App\Models\Board;
use App\Models\BoardColumn;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TaskController extends Controller
{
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
        ]);

        $column = BoardColumn::findOrFail($validated['board_column_id']);

        $order = Task::where('board_column_id', $column->id)->max('order') + 1;

        $task = Task::create(array_merge($validated, [
            'board_id'    => $column->board_id,
            'reporter_id' => $request->user()->id,
            'status'      => $column->auto_complete ? 'done' : 'todo',
            'order'       => $order,
        ]));

        if ($request->wantsJson()) {
            return response()->json($task->load(['assignee:id,name,avatar', 'labels']));
        }

        return back()->with('success', 'Task dibuat.');
    }

    public function show(Task $task): Response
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
            'attachments',
            'labels',
        ]);

        return Inertia::render('Task/Show', [
            'task' => $task,
        ]);
    }

    public function update(Request $request, Task $task): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $task);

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

        if (isset($validated['status']) && $validated['status'] === 'done' && $task->status !== 'done') {
            $validated['completed_at'] = now();
            $validated['completed_by'] = $request->user()->id;
        }

        $task->update($validated);

        if ($request->wantsJson()) {
            return response()->json($task->fresh());
        }

        return back()->with('success', 'Task diperbarui.');
    }

    public function destroy(Task $task): RedirectResponse
    {
        $this->authorize('delete', $task);

        $task->delete();

        return back()->with('success', 'Task dihapus.');
    }
}
