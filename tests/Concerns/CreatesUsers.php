<?php

namespace Tests\Concerns;

use App\Models\User;
use Laravel\Sanctum\Sanctum;

trait CreatesUsers
{
    protected function asAdmin(): User
    {
        return tap(User::factory()->admin()->create(), fn (User $u) => Sanctum::actingAs($u));
    }

    protected function asEditor(): User
    {
        return tap(User::factory()->editor()->create(), fn (User $u) => Sanctum::actingAs($u));
    }

    protected function asMember(): User
    {
        return tap(User::factory()->create(), fn (User $u) => Sanctum::actingAs($u));
    }

    /** Requête multipart (fichiers) avec réponse JSON. */
    protected function postFiles(string $uri, array $data)
    {
        return $this->post($uri, $data, ['Accept' => 'application/json']);
    }
}
