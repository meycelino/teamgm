<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TaskComment;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskCommentController extends Controller
{
    public function __construct(private readonly NotificationService $notificationService)
    {
    }

    public function store(Request $request, Task $task): JsonResponse
    {
        $this->authorize('view', $task);

        $validated = $request->validate(['content' => 'required|string|max:5000']);

        $comment = $task->comments()->create([
            'user_id' => $request->user()->id,
            'content' => $validated['content'],
        ]);

        $this->notificationService->notifyTaskCommentAdded($comment->load('task.project'), $request->user());

        return response()->json($comment->load('user:id,name,avatar', 'reactions.user:id,name,avatar'), 201);
    }

    public function update(Request $request, Task $task, TaskComment $comment): JsonResponse
    {
        $this->authorize('update', $comment);

        $validated = $request->validate(['content' => 'required|string|max:5000']);
        $comment->update($validated);

        return response()->json($comment->load('user:id,name,avatar', 'reactions.user:id,name,avatar'));
    }

    public function destroy(Request $request, Task $task, TaskComment $comment): JsonResponse
    {
        $this->authorize('delete', $comment);

        $validated = $request->validate([
            'reason' => 'nullable|string|max:1000',
        ]);

        $comment->update([
            'deleted_by' => $request->user()->id,
            'deleted_reason' => $validated['reason'] ?? null,
        ]);

        $comment->delete();

        return response()->json(['ok' => true]);
    }
}
