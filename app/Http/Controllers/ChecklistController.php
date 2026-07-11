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

        $validated = $request->validate(['name' => 'required|string|max:200']);

        $order = $task->checklists()->max('order') + 1;
        $checklist = $task->checklists()->create([...$validated, 'order' => $order]);

        return response()->json($checklist->load('items'), 201);
    }

    public function update(Request $request, Task $task, TaskChecklist $checklist): JsonResponse
    {
        $this->authorize('update', $task);

        $checklist->update($request->validate(['name' => 'required|string|max:200']));

        return response()->json($checklist);
    }

    public function destroy(Task $task, TaskChecklist $checklist): JsonResponse
    {
        $this->authorize('update', $task);

        $checklist->delete();

        return response()->json(['ok' => true]);
    }
}
