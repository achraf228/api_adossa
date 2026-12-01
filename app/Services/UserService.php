<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Exceptions\ApiException;
use App\Models\User;
use Illuminate\Support\Str;

class UserService
{
    public function create(array $data): User
    {
        $user = new User(['name' => $data['name'], 'email' => Str::lower($data['email']), 'phone' => $data['phone'] ?? null, 'password' => $data['password']]);
        $user->role = Role::from($data['role']);
        $user->status = AccountStatus::from($data['status'] ?? 'active');
        $user->save();

        return $user;
    }

    /** Un administrateur ne peut pas modifier son propre rôle/statut (évite de se retirer l'accès par erreur). */
    public function update(User $target, User $actor, array $data): User
    {
        $touchesAccess = array_key_exists('role', $data) || array_key_exists('status', $data);
        if ($touchesAccess && $target->is($actor)) {
            throw new ApiException('Vous ne pouvez pas modifier votre propre rôle ou statut.', 403);
        }

        $target->fill(array_intersect_key($data, array_flip(['name', 'phone'])));
        if (isset($data['role'])) {
            $target->role = Role::from($data['role']);
        }
        if (isset($data['status'])) {
            $target->status = AccountStatus::from($data['status']);
        }
        $changedAccess = $target->isDirty(['role', 'status']);
        $target->save();

        if ($changedAccess) {
            $target->tokens()->delete(); // les sessions existantes sont révoquées
        }

        return $target;
    }
}
