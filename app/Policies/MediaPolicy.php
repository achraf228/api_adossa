<?php

namespace App\Policies;

use App\Models\Media;
use App\Models\User;

class MediaPolicy
{
    public function manage(User $user): bool
    {
        return $user->isStaff();
    }

    public function update(User $user, Media $media): bool
    {
        return $user->isStaff();
    }

    public function delete(User $user, Media $media): bool
    {
        return $user->isAdmin() || ($user->isEditor() && $media->uploaded_by === $user->id);
    }
}
