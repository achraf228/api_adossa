<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

class AuthService
{
    /** @return array{user:User,token:string} */
    public function register(array $data, string $device): array
    {
        $user = new User(['name' => $data['name'], 'email' => Str::lower($data['email']), 'phone' => $data['phone'] ?? null, 'password' => $data['password']]);
        $user->save(); // role = member, status = active par défaut : jamais fournis par le client

        return ['user' => $user, 'token' => $this->issueToken($user, $device)];
    }

    /** @return array{user:User,token:string} */
    public function login(string $email, string $password, string $device): array
    {
        $user = User::where('email', Str::lower($email))->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw new ApiException('Identifiants incorrects.', 401);
        }
        if (! $user->isActive()) {
            throw new ApiException('Votre compte est inactif ou suspendu. Contactez le comité.', 403);
        }
        $user->forceFill(['last_login_at' => now()])->save();

        return ['user' => $user, 'token' => $this->issueToken($user, $device)];
    }

    public function logout(User $user): void
    {
        $token = $user->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }
    }

    public function changePassword(User $user, string $current, string $new): void
    {
        if (! Hash::check($current, $user->password)) {
            throw new ApiException('Le mot de passe actuel est incorrect.', 422, ['current_password' => ['Le mot de passe actuel est incorrect.']]);
        }
        $user->forceFill(['password' => $new])->save();

        $currentToken = $user->currentAccessToken();
        $user->tokens()->when($currentToken instanceof PersonalAccessToken, fn ($q) => $q->where('id', '!=', $currentToken->id))->delete();
    }

    public function sendResetLink(string $email): void
    {
        Password::sendResetLink(['email' => Str::lower($email)]); // réponse volontairement identique si l'e-mail est inconnu
    }

    public function resetPassword(array $credentials): void
    {
        $status = Password::reset($credentials, function (User $user, string $password) {
            $user->forceFill(['password' => $password])->save();
            $user->tokens()->delete();
            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw new ApiException(__($status), 422, ['email' => [__($status)]]);
        }
    }

    private function issueToken(User $user, string $device): string
    {
        return $user->createToken(Str::limit($device, 80, ''), ['*'], now()->addDays(config('adossa.token_ttl_days')))->plainTextToken;
    }
}
