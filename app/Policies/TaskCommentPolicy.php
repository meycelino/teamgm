<?php

namespace App\Policies;

use App\Models\TaskComment;
use App\Models\User;
use App\Models\WorkspaceMember;

class TaskCommentPolicy
{
    private function hasPermission(User $user, string $permission): bool
    {
        try {
            return $user->hasPermissionTo($permission);
        } catch (\Throwable) {
            return false;
        }
    }

    public function update(User $user, TaskComment $comment): bool
    {
        if ($comment->user_id === $user->id) {
            return true;
        }

        return $this->canModerate($user, $comment);
    }

    public function delete(User $user, TaskComment $comment): bool
    {
        if ($comment->user_id === $user->id) {
            return true;
        }

        return $this->canModerate($user, $comment);
    }

    public function moderate(User $user, TaskComment $comment): bool
    {
        return $this->canModerate($user, $comment);
    }

    private function canModerate(User $user, TaskComment $comment): bool
    {
        if ($this->hasPermission($user, 'comment.manage-all')) {
            return true;
        }

        $project = $comment->task?->project;

        if (!$project) {
            return false;
        }

        return WorkspaceMember::where('workspace_id', $project->workspace_id)
            ->where('user_id', $user->id)
            ->whereIn('role', ['owner', 'admin'])
            ->exists();
    }
}
