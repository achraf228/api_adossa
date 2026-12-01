<?php

namespace Tests\Feature;

use App\Mail\ConfirmNewsletterSubscription;
use App\Mail\ContactReplyMail;
use App\Models\ContactMessage;
use App\Models\NewsletterSubscriber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class NewsletterContactTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    public function test_subscription_is_pending_and_honest_when_mail_is_not_configured(): void
    {
        config(['adossa.mail_enabled' => false]);

        $this->postJson('/api/v1/newsletter/subscribe', ['email' => 'Vous@Exemple.com'])->assertOk()->assertJsonPath('data.confirmation_email_sent', false);

        $this->assertDatabaseHas('newsletter_subscribers', ['email' => 'vous@exemple.com', 'status' => 'pending']);
    }

    public function test_double_opt_in_flow_with_confirmation_email(): void
    {
        Mail::fake();
        config(['adossa.mail_enabled' => true]);

        $this->postJson('/api/v1/newsletter/subscribe', ['email' => 'a@b.test'])->assertOk()->assertJsonPath('data.confirmation_email_sent', true);
        $this->postJson('/api/v1/newsletter/subscribe', ['email' => 'a@b.test'])->assertOk(); // relance : pas de doublon
        $this->assertSame(1, NewsletterSubscriber::count());

        $token = null;
        Mail::assertSent(ConfirmNewsletterSubscription::class, function ($mail) use (&$token) {
            parse_str((string) parse_url($mail->url, PHP_URL_QUERY), $q);
            $token = $q['token'];

            return true;
        });

        $this->postJson('/api/v1/newsletter/confirm', ['email' => 'a@b.test', 'token' => 'faux'])->assertStatus(422);
        $this->postJson('/api/v1/newsletter/confirm', ['email' => 'a@b.test', 'token' => $token])->assertOk();
        $sub = NewsletterSubscriber::first();
        $this->assertSame('subscribed', $sub->status->value);
        $this->assertNotNull($sub->consent_at);

        // Déjà inscrit : réponse identique, aucun changement.
        $this->postJson('/api/v1/newsletter/subscribe', ['email' => 'a@b.test'])->assertOk();
        $this->assertSame('subscribed', $sub->fresh()->status->value);
    }

    public function test_unsubscribe_requires_the_private_token(): void
    {
        NewsletterSubscriber::factory()->create(['email' => 'a@b.test', 'unsubscribe_token' => 'secret-token']);

        $this->postJson('/api/v1/newsletter/unsubscribe', ['email' => 'a@b.test', 'token' => 'devine'])->assertStatus(422);
        $this->postJson('/api/v1/newsletter/unsubscribe', ['email' => 'a@b.test', 'token' => 'secret-token'])->assertOk();

        $this->assertSame('unsubscribed', NewsletterSubscriber::first()->status->value);
    }

    public function test_newsletter_form_validation_and_honeypot(): void
    {
        $this->postJson('/api/v1/newsletter/subscribe', ['email' => 'pas-un-email'])->assertStatus(422)->assertJsonValidationErrors('email');
        $this->postJson('/api/v1/newsletter/subscribe', ['email' => 'a@b.test', 'website' => 'spam'])->assertStatus(422);
    }

    public function test_admin_lists_and_exports_only_confirmed_subscribers(): void
    {
        NewsletterSubscriber::factory()->create(['email' => 'confirme@b.test']);
        NewsletterSubscriber::factory()->create(['email' => 'attente@b.test', 'status' => 'pending']);
        $this->asAdmin();

        $this->getJson('/api/v1/admin/newsletter')->assertOk()->assertJsonCount(2, 'data')->assertJsonMissingPath('data.0.unsubscribe_token');
        $csv = $this->get('/api/v1/admin/newsletter/export')->assertOk()->streamedContent();

        $this->assertStringContainsString('confirme@b.test', $csv);
        $this->assertStringNotContainsString('attente@b.test', $csv);
    }

    public function test_contact_form_stores_an_unread_message(): void
    {
        $payload = ['name' => 'Visiteur', 'email' => 'v@b.test', 'subject' => 'Une question', 'message' => 'Bonjour, ceci est un message assez long.'];

        $this->postJson('/api/v1/contact', $payload)->assertCreated();
        $this->assertDatabaseHas('contact_messages', ['email' => 'v@b.test', 'status' => 'unread']);
        $this->postJson('/api/v1/contact', ['name' => 'V'])->assertStatus(422);
        $this->postJson('/api/v1/contact', $payload + ['website' => 'x'])->assertStatus(422);
    }

    public function test_admin_reads_and_marks_messages(): void
    {
        $m = ContactMessage::factory()->create();
        $this->asAdmin();

        $this->getJson('/api/v1/admin/messages?status=unread')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/v1/admin/messages/{$m->id}")->assertOk();
        $this->assertNull($m->fresh()->read_at); // consulter ne marque pas comme lu

        $this->postJson("/api/v1/admin/messages/{$m->id}/read")->assertOk()->assertJsonPath('data.is_read', true);
        $this->assertNotNull($m->fresh()->read_at);
        $this->postJson("/api/v1/admin/messages/{$m->id}/unread")->assertOk()->assertJsonPath('data.is_read', false);
    }

    public function test_reply_is_refused_honestly_when_mail_is_not_configured(): void
    {
        $m = ContactMessage::factory()->create();
        config(['adossa.mail_enabled' => false]);
        $this->asAdmin();

        $this->postJson("/api/v1/admin/messages/{$m->id}/reply", ['body' => 'Merci pour votre message.'])->assertStatus(503);
        $this->assertDatabaseCount('contact_message_replies', 0);
        $this->assertSame('unread', $m->fresh()->status->value);
    }

    public function test_reply_is_sent_when_mail_is_configured(): void
    {
        Mail::fake();
        config(['adossa.mail_enabled' => true]);
        $m = ContactMessage::factory()->create(['email' => 'v@b.test']);
        $this->asAdmin();

        $this->postJson("/api/v1/admin/messages/{$m->id}/reply", ['body' => 'Merci pour votre message.'])->assertCreated()->assertJsonPath('data.status', 'replied');

        Mail::assertSent(ContactReplyMail::class, fn ($mail) => $mail->hasTo('v@b.test'));
        $this->assertDatabaseCount('contact_message_replies', 1);
    }
}
