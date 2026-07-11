<?php

namespace App\Policies;

use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkspaceMember;

class TaskPolicy
{
    private function hasPermission(User $user, string $permission): bool
    {
        try {
            return $user->hasPermissionTo($permission);
        } catch (\Throwable) {
            return false;
        }
    }

    private function isProjectMember(User $user, Task $task): bool
    {
        $project = $task->project;
        if (!$project) return false;

        $isWorkspaceAdminOrOwner = WorkspaceMember::where('workspace_id', $project->workspace_id)
            ->where('user_id', $user->id)
            ->whereIn('role', ['owner', 'admin'])
            ->exists();

        if ($isWorkspaceAdminOrOwner) return true;

        return ProjectMember::where('project_id', $project->id)
            ->where('user_id', $user->id)
            ->exists();
    }

    public function view(User $user, Task $task): bool
    {
        if ($task->assigned_to === $user->id || $task->reporter_id === $user->id) return true;
        return $this->isProjectMember($user, $task);
    }

    public function update(User $user, Task $task): bool
    {
        if ($task->assigned_to === $user->id) return true;
        return $this->isProjectMember($user, $task);
    }

    public function delete(User $user, Task $task): bool
    {
        $project = $task->project;
        if (!$project) return false;

        return WorkspaceMember::where('workspace_id', $project->workspace_id)
            ->where('user_id', $user->id)
            ->whereIn('role', ['owner', 'admin'])
            ->exists()
            || ProjectMember::where('project_id', $project->id)
                ->where('user_id', $user->id)
                ->whereIn('role', ['manager'])
                ->exists();
    }

    public function uploadAttachment(User $user, Task $task): bool
    {
        return $this->isProjectMember($user, $task)
            && $this->hasPermission($user, 'attachment.upload');
    }

    public function deleteAttachment(User $user, Task $task): bool
    {
        return $this->isProjectMember($user, $task)
            && $this->hasPermission($user, 'attachment.delete');
    }

    public function reorderAttachment(User $user, Task $task): bool
    {
        return $this->isProjectMember($user, $task)
            && $this->hasPermission($user, 'attachment.reorder');
    }
}
