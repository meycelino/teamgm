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

        $validated = $request->validate(['content' => 'required|string|max:500']);

        $order = $checklist->items()->max('order') + 1;
        $item = $checklist->items()->create([...$validated, 'order' => $order, 'is_checked' => false]);

        return response()->json($item, 201);
    }

    public function update(Request $request, Task $task, TaskChecklist $checklist, TaskChecklistItem $item): JsonResponse
    {
        $this->authorize('update', $task);

        $validated = $request->validate([
            'content'    => 'sometimes|required|string|max:500',
            'is_checked' => 'sometimes|boolean',
        ]);

        $item->update($validated);

        return response()->json($item);
    }

    public function destroy(Task $task, TaskChecklist $checklist, TaskChecklistItem $item): JsonResponse
    {
        $this->authorize('update', $task);

        $item->delete();

        return response()->json(['ok' => true]);
    }
}
