<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TaskChecklist;
use App\Models\TaskChecklistItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChecklistItemController extends Controller
{
    public function store(Request $request, Task $task, TaskChecklist $checklist): JsonResponse
    {
        $this->authorize('update', $task);
        $this->ensureBelongsToTask($task, $checklist);

        $validated = $request->validate(['content' => 'required|string|max:500']);

        $order = $checklist->items()->max('order') + 1;
        $item = $checklist->items()->create([...$validated, 'order' => $order, 'is_completed' => false]);

        return response()->json($item, 201);
    }

    public function update(Request $request, Task $task, TaskChecklist $checklist, TaskChecklistItem $item): JsonResponse
    {
        $this->authorize('update', $task);
        $this->ensureBelongsToTask($task, $checklist, $item);

        $validated = $request->validate([
            'content'    => 'sometimes|required|string|max:500',
            'is_completed' => 'sometimes|boolean',
        ]);

        if (array_key_exists('is_completed', $validated)) {
            $validated['completed_at'] = $validated['is_completed'] ? now() : null;
            $validated['completed_by'] = $validated['is_completed'] ? $request->user()->id : null;
        }

        $item->update($validated);

        return response()->json($item);
    }

    public function destroy(Task $task, TaskChecklist $checklist, TaskChecklistItem $item): JsonResponse
    {
        $this->authorize('update', $task);
        $this->ensureBelongsToTask($task, $checklist, $item);

        $item->delete();

        return response()->json(['ok' => true]);
    }

    private function ensureBelongsToTask(Task $task, TaskChecklist $checklist, ?TaskChecklistItem $item = null): void
    {
        abort_unless($checklist->task_id === $task->id, 404);
        abort_if($item && $item->checklist_id !== $checklist->id, 404);
    }
}
