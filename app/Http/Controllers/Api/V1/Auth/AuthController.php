<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\UpdatePasswordRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private AuthService $auth) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $result = $this->auth->register($request->validated(), $this->device($request));

        return $this->created($this->session($result), 'Compte créé avec succès.');
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->auth->login($request->validated('email'), $request->validated('password'), $this->device($request));

        return $this->ok($this->session($result), 'Connexion réussie.');
    }

    public function logout(Request $request): JsonResponse
    {
        $this->auth->logout($request->user());

        return $this->ok(null, 'Déconnexion réussie.');
    }

    public function me(Request $request): JsonResponse
    {
        return $this->ok(new UserResource($request->user()), 'Profil récupéré avec succès.');
    }

    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->update($request->validated());

        return $this->ok(new UserResource($user), 'Profil mis à jour.');
    }

    public function updatePassword(UpdatePasswordRequest $request): JsonResponse
    {
        $this->auth->changePassword($request->user(), $request->validated('current_password'), $request->validated('password'));

        return $this->ok(null, 'Mot de passe modifié. Vos autres sessions ont été fermées.');
    }

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        if (! config('adossa.mail_enabled')) {
            throw new ApiException('Le service d’envoi d’e-mails n’est pas configuré sur ce serveur : impossible d’envoyer le lien.', 503);
        }
        $this->auth->sendResetLink($request->validated('email'));

        return $this->ok(null, 'Si un compte correspond à cette adresse, un lien de réinitialisation vient d’être envoyé.');
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $this->auth->resetPassword($request->validated() + ['password_confirmation' => $request->input('password_confirmation')]);

        return $this->ok(null, 'Mot de passe réinitialisé. Vous pouvez vous connecter.');
    }

    private function device(Request $request): string
    {
        return (string) ($request->input('device_name') ?: $request->userAgent() ?: 'web');
    }

    private function session(array $result): array
    {
        return [
            'user' => (new UserResource($result['user']))->resolve(),
            'token' => $result['token'],
            'token_type' => 'Bearer',
            'expires_in_days' => config('adossa.token_ttl_days'),
        ];
    }
}
