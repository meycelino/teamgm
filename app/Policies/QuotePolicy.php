<?php

namespace App\Policies;

use App\Models\Quote;
use App\Models\User;

class QuotePolicy
{
    private function canManage(User $user): bool
    {
        try {
            return $user->hasPermissionTo('quote.manage');
        } catch (\Throwable) {
            return false;
        }
    }

    public function viewAny(User $user): bool
    {
        return $this->canManage($user);
    }

    public function view(User $user, Quote $quote): bool
    {
        return $this->canManage($user);
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function update(User $user, Quote $quote): bool
    {
        return $this->canManage($user);
    }

    public function delete(User $user, Quote $quote): bool
    {
        return $this->canManage($user);
    }
}
