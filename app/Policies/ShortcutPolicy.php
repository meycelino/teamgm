<?php

namespace App\Policies;

use App\Models\Shortcut;
use App\Models\User;

class ShortcutPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Shortcut $shortcut): bool
    {
        if ($shortcut->scope === 'personal') {
            return $shortcut->user_id === $user->id;
        }
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Shortcut $shortcut): bool
    {
        return $shortcut->user_id === $user->id;
    }

    public function delete(User $user, Shortcut $shortcut): bool
    {
        return $shortcut->user_id === $user->id;
    }
}
