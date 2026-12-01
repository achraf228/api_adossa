<?php

namespace App\Services;

use App\Enums\MessageStatus;
use App\Exceptions\ApiException;
use App\Mail\ContactReplyMail;
use App\Models\ContactMessage;
use App\Models\ContactMessageReply;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class ContactService
{
    public function markRead(ContactMessage $message): ContactMessage
    {
        if ($message->status === MessageStatus::Unread) {
            $message->update(['status' => MessageStatus::Read->value, 'read_at' => now()]);
        }

        return $message;
    }

    public function markUnread(ContactMessage $message): ContactMessage
    {
        $message->update(['status' => MessageStatus::Unread->value, 'read_at' => null]);

        return $message;
    }

    /** Répond par e-mail UNIQUEMENT si l'envoi est configuré ; sinon erreur explicite (aucune réponse simulée). */
    public function reply(ContactMessage $message, User $admin, string $body): ContactMessageReply
    {
        if (! config('adossa.mail_enabled')) {
            throw new ApiException('Le service d’envoi d’e-mails n’est pas configuré : la réponse n’a pas été envoyée.', 503);
        }
        Mail::to($message->email)->send(new ContactReplyMail($message, $body));

        return DB::transaction(function () use ($message, $admin, $body) {
            $reply = $message->replies()->create(['admin_id' => $admin->id, 'body' => $body, 'sent_at' => now()]);
            $message->update(['status' => MessageStatus::Replied->value, 'read_at' => $message->read_at ?? now()]);

            return $reply;
        });
    }
}
