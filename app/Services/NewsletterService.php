<?php

namespace App\Services;

use App\Enums\SubscriberStatus;
use App\Exceptions\ApiException;
use App\Mail\ConfirmNewsletterSubscription;
use App\Models\NewsletterSubscriber;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class NewsletterService
{
    /** @return array{confirmation_email_sent:bool} */
    public function subscribe(string $email): array
    {
        $sub = NewsletterSubscriber::firstOrNew(['email' => Str::lower($email)]);

        if ($sub->exists && $sub->status === SubscriberStatus::Subscribed) {
            return ['confirmation_email_sent' => false]; // idempotent : ne révèle pas si l'adresse est déjà inscrite
        }

        $confirmation = Str::random(40);
        $sub->fill([
            'status' => SubscriberStatus::Pending->value,
            'consent_at' => now(),
            'confirmation_token' => hash('sha256', $confirmation),
            'unsubscribe_token' => $sub->unsubscribe_token ?: Str::random(40),
            'unsubscribed_at' => null,
        ])->save();

        $sent = false;
        if (config('adossa.mail_enabled')) {
            $url = rtrim(config('adossa.frontend_url'), '/').'/newsletter/confirm?email='.urlencode($sub->email).'&token='.$confirmation;
            Mail::to($sub->email)->send(new ConfirmNewsletterSubscription($url));
            $sent = true;
        }

        return ['confirmation_email_sent' => $sent];
    }

    public function confirm(string $email, string $token): void
    {
        $sub = NewsletterSubscriber::where('email', Str::lower($email))->first();

        if (! $sub || ! $sub->confirmation_token || ! hash_equals($sub->confirmation_token, hash('sha256', $token))) {
            throw new ApiException('Lien de confirmation invalide ou expiré.', 422);
        }
        $sub->update([
            'status' => SubscriberStatus::Subscribed->value, 'confirmed_at' => now(),
            'subscribed_at' => $sub->subscribed_at ?? now(), 'confirmation_token' => null,
        ]);
    }

    public function unsubscribe(string $email, string $token): void
    {
        $sub = NewsletterSubscriber::where('email', Str::lower($email))->first();

        if (! $sub || ! $sub->unsubscribe_token || ! hash_equals($sub->unsubscribe_token, $token)) {
            throw new ApiException('Lien de désinscription invalide.', 422);
        }
        $sub->update(['status' => SubscriberStatus::Unsubscribed->value, 'unsubscribed_at' => now()]);
    }
}
