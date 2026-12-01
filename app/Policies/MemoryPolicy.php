<?php

namespace App\Policies;

use App\Models\Memory;
use App\Models\User;

class MemoryPolicy
{
    public function moderate(User $user): bool
    {
        return $user->isStaff();
    }

    public function delete(User $user, Memory $memory): bool
    {
        return $user->isStaff() || $memory->user_id === $user->id;
    }
}
