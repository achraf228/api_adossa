<?php

namespace App\Policies;

use App\Models\Discussion;
use App\Models\User;

class DiscussionPolicy
{
    public function update(User $user, Discussion $discussion): bool
    {
        return $discussion->user_id === $user->id;
    }

    /** L'auteur peut supprimer sa discussion tant que personne d'autre n'y a répondu ; la modération peut toujours. */
    public function delete(User $user, Discussion $discussion): bool
    {
        if ($user->isStaff()) {
            return true;
        }

        return $discussion->user_id === $user->id
            && ! $discussion->replies()->where('user_id', '!=', $user->id)->exists();
    }

    public function moderate(User $user): bool
    {
        return $user->isStaff();
    }
}
