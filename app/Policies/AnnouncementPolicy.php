<?php

namespace App\Policies;

use App\Models\Announcement;
use App\Models\User;

class AnnouncementPolicy
{
    public function manage(User $user): bool
    {
        return $user->isStaff();
    }

    public function update(User $user, Announcement $announcement): bool
    {
        return $user->isStaff();
    }

    public function delete(User $user, Announcement $announcement): bool
    {
        return $user->isAdmin();
    }
}
