<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdminCommand extends Command
{
    protected $signature = 'admin:create {email : Adresse e-mail de l’administrateur} {name : Nom complet} {--password= : Mot de passe du compte}';

    protected $description = 'Crée un compte administrateur avec un mot de passe saisi de façon masquée.';

    public function handle(): int
    {
        $email = mb_strtolower(trim($this->argument('email')));
        $name = trim($this->argument('name'));

        $validator = Validator::make(compact('name', 'email'), [
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'email'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        if (User::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            $this->error("Un compte avec l'adresse {$email} existe déjà.");

            return self::FAILURE;
        }

        $password = $this->option('password') ?: $this->secret('Mot de passe (8 caractères minimum, avec lettres et chiffres)');
        $passwordValidator = Validator::make(['password' => $password], [
            'password' => ['required', Password::min(8)->letters()->numbers()],
        ]);

        if ($passwordValidator->fails()) {
            foreach ($passwordValidator->errors()->all() as $error) {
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
