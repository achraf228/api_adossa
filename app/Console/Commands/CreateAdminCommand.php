<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdminCommand extends Command
{
    protected $signature = 'adossa:create-admin {email : Adresse e-mail de l’administrateur} {--name= : Nom complet}';

    protected $description = 'Crée un compte administrateur (mot de passe saisi de façon masquée). À utiliser en production à la place des seeders de démonstration.';

    public function handle(): int
    {
        $email = mb_strtolower($this->argument('email'));
        $name = $this->option('name') ?: $this->ask('Nom complet');
        $password = $this->secret('Mot de passe (8 caractères minimum, avec lettres et chiffres)');

        $v = Validator::make(compact('name', 'email', 'password'), [
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', Password::min(8)->letters()->numbers()],
        ]);
        if ($v->fails()) {
            foreach ($v->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = new User(['name' => $name, 'email' => $email, 'password' => $password]);
        $user->role = Role::Admin;
        $user->email_verified_at = now();
        $user->save();

        $this->info("Administrateur {$email} créé.");

        return self::SUCCESS;
    }
}
