<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TaskComment;
use App\Models\TaskCommentReaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskCommentReactionController extends Controller
{
    public function toggle(Request $request, Task $task, TaskComment $comment): JsonResponse
    {
        $this->authorize('view', $task);

        $validated = $request->validate([
            'emoji' => 'required|string|in:' . implode(',', TaskCommentReaction::ALLOWED_EMOJIS),
        ]);

        $reaction = TaskCommentReaction::query()->where([
            'task_comment_id' => $comment->id,
            'user_id' => $request->user()->id,
            'emoji' => $validated['emoji'],
        ])->first();

        if ($reaction) {
            $reaction->delete();
        } else {
            TaskCommentReaction::create([
                'task_comment_id' => $comment->id,
                'user_id' => $request->user()->id,
                'emoji' => $validated['emoji'],
            ]);
        }

        return response()->json([
            'reactions' => $comment->reactions()
                ->with('user:id,name,avatar')
                ->orderBy('emoji')
                ->orderBy('id')
                ->get(),
        ]);
    }
}
