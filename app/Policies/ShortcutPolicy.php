<?php

namespace App\Policies;

use App\Models\ProjectMember;
use App\Models\Shortcut;
use App\Models\User;
use App\Models\WorkspaceMember;

class ShortcutPolicy
{
    private function hasPermission(User $user, string $permission): bool
    {
        try {
            return $user->hasPermissionTo($permission);
        } catch (\Throwable) {
            return false;
        }
    }

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Shortcut $shortcut): bool
    {
        if ($shortcut->scope === 'personal') {
            return $shortcut->user_id === $user->id;
        }

        if ($shortcut->scope === 'workspace') {
            return WorkspaceMember::where('workspace_id', $shortcut->workspace_id)
                ->where('user_id', $user->id)
                ->exists();
        }

        if ($shortcut->scope === 'project') {
            return ProjectMember::where('project_id', $shortcut->project_id)
                ->where('user_id', $user->id)
                ->exists()
                || WorkspaceMember::where('workspace_id', $shortcut->workspace_id)
                    ->where('user_id', $user->id)
                    ->whereIn('role', ['owner', 'admin'])
                    ->exists();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Shortcut $shortcut): bool
    {
        if ($this->hasPermission($user, 'shortcut.manage')) {
            return true;
        }

        if ($shortcut->user_id === $user->id) {
            return true;
        }

        if ($shortcut->scope === 'workspace') {
            return WorkspaceMember::where('workspace_id', $shortcut->workspace_id)
                ->where('user_id', $user->id)
                ->whereIn('role', ['owner', 'admin'])
                ->exists();
        }

        if ($shortcut->scope === 'project') {
            return ProjectMember::where('project_id', $shortcut->project_id)
                ->where('user_id', $user->id)
                ->where('role', 'manager')
                ->exists()
                || WorkspaceMember::where('workspace_id', $shortcut->workspace_id)
                    ->where('user_id', $user->id)
                    ->whereIn('role', ['owner', 'admin'])
                    ->exists();
        }

        return false;
    }

    public function delete(User $user, Shortcut $shortcut): bool
    {
        if ($this->hasPermission($user, 'shortcut.manage')) {
            return true;
        }

        return $shortcut->user_id === $user->id;
    }
}
