<?php

namespace App\Policies;

use App\Models\CulturalContent;
use App\Models\User;

class CulturalContentPolicy
{
    public function manage(User $user): bool
    {
        return $user->isStaff();
    }

    public function update(User $user, CulturalContent $content): bool
    {
        return $user->isStaff();
    }

    /** Un éditeur ne supprime que ses propres contenus ; l'administrateur supprime tout. */
    public function delete(User $user, CulturalContent $content): bool
    {
        return $user->isAdmin() || ($user->isEditor() && $content->author_id === $user->id);
    }
}
