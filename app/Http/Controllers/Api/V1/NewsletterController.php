<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\NewsletterRequest;
use App\Http\Requests\NewsletterTokenRequest;
use App\Services\NewsletterService;
use Illuminate\Http\JsonResponse;

class NewsletterController extends Controller
{
    public function __construct(private NewsletterService $newsletter) {}

    public function subscribe(NewsletterRequest $request): JsonResponse
    {
        $result = $this->newsletter->subscribe($request->validated('email'));

        return $this->ok($result, $result['confirmation_email_sent']
            ? 'Si cette adresse n’est pas déjà inscrite, un e-mail de confirmation vient de lui être envoyé.'
            : 'Demande enregistrée, en attente de confirmation. L’envoi d’e-mails n’étant pas configuré sur ce serveur, aucun e-mail n’a été envoyé.');
    }

    public function confirm(NewsletterTokenRequest $request): JsonResponse
    {
        $this->newsletter->confirm($request->validated('email'), $request->validated('token'));

        return $this->ok(null, 'Inscription confirmée. Merci !');
    }

    public function unsubscribe(NewsletterTokenRequest $request): JsonResponse
    {
        $this->newsletter->unsubscribe($request->validated('email'), $request->validated('token'));

        return $this->ok(null, 'Vous êtes désinscrit(e) de la lettre d’information.');
    }
}
