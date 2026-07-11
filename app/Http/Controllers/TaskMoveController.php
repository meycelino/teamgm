<?php

namespace App\Http\Controllers;

use App\Models\BoardColumn;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskMoveController extends Controller
{
    public function __invoke(Request $request, Task $task): JsonResponse
    {
        $this->authorize('update', $task);

        $request->validate([
            'board_column_id' => 'required|exists:board_columns,id',
            'order'           => 'nullable|integer|min:0',
        ]);

        $column = BoardColumn::with('board')->findOrFail($request->board_column_id);

        abort_if($column->board?->project_id !== $task->project_id, 422, 'Kolom board tidak sesuai dengan project task.');

        $task->update([
            'board_column_id' => $column->id,
            'board_id'        => $column->board_id,
            'status'          => $column->auto_complete ? 'done' : $task->status,
            'progress'        => $column->auto_complete ? 100 : ($task->progress ?? 0),
            'completed_at'    => $column->auto_complete ? now() : null,
            'completed_by'    => $column->auto_complete ? $request->user()->id : null,
        ]);

        // Reorder tasks in destination column
        if ($request->has('order')) {
            Task::where('board_column_id', $column->id)
                ->where('id', '!=', $task->id)
                ->orderBy('order')
                ->get()
                ->each(function ($t, $idx) use ($request, $task) {
                    $pos = $idx >= $request->order ? $idx + 1 : $idx;
                    $t->update(['order' => $pos]);
                });
            $task->update(['order' => $request->order]);
        }

        return response()->json($task->fresh(['column', 'assignee:id,name,avatar']));
    }
}
