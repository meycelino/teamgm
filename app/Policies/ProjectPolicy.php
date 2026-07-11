<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use App\Models\WorkspaceMember;

class ProjectPolicy
{
    private function getMemberRole(User $user, Project $project): ?string
    {
        return ProjectMember::where('project_id', $project->id)
            ->where('user_id', $user->id)
            ->value('role');
    }

    private function isWorkspaceOwnerOrAdmin(User $user, Project $project): bool
    {
        return WorkspaceMember::where('workspace_id', $project->workspace_id)
            ->where('user_id', $user->id)
            ->whereIn('role', ['owner', 'admin'])
            ->exists();
    }

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Project $project): bool
    {
        if ($this->isWorkspaceOwnerOrAdmin($user, $project)) return true;
        return $this->getMemberRole($user, $project) !== null;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Project $project): bool
    {
        if ($this->isWorkspaceOwnerOrAdmin($user, $project)) return true;
        $role = $this->getMemberRole($user, $project);
        return in_array($role, ['manager']);
    }

    public function delete(User $user, Project $project): bool
    {
        return $this->isWorkspaceOwnerOrAdmin($user, $project);
    }

    public function restore(User $user, Project $project): bool
    {
        return $this->delete($user, $project);
    }

    public function manageTasks(User $user, Project $project): bool
    {
        if ($this->isWorkspaceOwnerOrAdmin($user, $project)) return true;
        $role = $this->getMemberRole($user, $project);
        return in_array($role, ['manager', 'member']);
    }

    public function manageMembers(User $user, Project $project): bool
    {
        if ($this->isWorkspaceOwnerOrAdmin($user, $project)) return true;
        return $this->getMemberRole($user, $project) === 'manager';
    }
}
