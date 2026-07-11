<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TaskComment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskCommentController extends Controller
{
    public function store(Request $request, Task $task): JsonResponse
    {
        $this->authorize('view', $task);

        $comment = $task->comments()->create([
            'user_id' => $request->user()->id,
            'content' => $request->validate(['content' => 'required|string|max:5000'])['content'],
        ]);

        return response()->json($comment->load('user:id,name,avatar'), 201);
    }

    public function update(Request $request, Task $task, TaskComment $comment): JsonResponse
    {
        if ($comment->user_id !== $request->user()->id) {
            abort(403);
        }

        $comment->update($request->validate(['content' => 'required|string|max:5000']));

        return response()->json($comment);
    }

    public function destroy(Request $request, Task $task, TaskComment $comment): JsonResponse
    {
        if ($comment->user_id !== $request->user()->id) {
            abort(403);
        }

        $comment->delete();

        return response()->json(['ok' => true]);
    }
}
