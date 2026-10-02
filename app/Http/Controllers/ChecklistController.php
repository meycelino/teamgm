<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TaskChecklist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChecklistController extends Controller
{
    public function store(Request $request, Task $task): JsonResponse
    {
        $this->authorize('update', $task);

        $validated = $request->validate([
            'title' => 'required_without:name|string|max:200',
            'name' => 'required_without:title|string|max:200',
        ]);

        $order = $task->checklists()->max('order') + 1;
        $checklist = $task->checklists()->create([
            'title' => $validated['title'] ?? $validated['name'],
            'order' => $order,
        ]);

        return response()->json($checklist->load('items'), 201);
    }

    public function update(Request $request, Task $task, TaskChecklist $checklist): JsonResponse
    {
        $this->authorize('update', $task);
        abort_unless($checklist->task_id === $task->id, 404);

        $validated = $request->validate([
            'title' => 'required_without:name|string|max:200',
            'name' => 'required_without:title|string|max:200',
        ]);

        $checklist->update(['title' => $validated['title'] ?? $validated['name']]);

        return response()->json($checklist);
    }

    public function destroy(Task $task, TaskChecklist $checklist): JsonResponse
    {
        $this->authorize('update', $task);
        abort_unless($checklist->task_id === $task->id, 404);

        $checklist->delete();

        return response()->json(['ok' => true]);
    }
}
