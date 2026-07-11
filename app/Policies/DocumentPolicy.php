<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;
use App\Models\WorkspaceMember;

class DocumentPolicy
{
    public function view(User $user, Document $document): bool
    {
        return WorkspaceMember::where('workspace_id', $document->workspace_id)
            ->where('user_id', $user->id)
            ->exists();
    }

    public function update(User $user, Document $document): bool
    {
        if ($document->user_id === $user->id) return true;

        return WorkspaceMember::where('workspace_id', $document->workspace_id)
            ->where('user_id', $user->id)
            ->whereIn('role', ['owner', 'admin'])
            ->exists();
    }

    public function delete(User $user, Document $document): bool
    {
        return $this->update($user, $document);
    }
}
