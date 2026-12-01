<?php

namespace App\Mail;

use App\Models\ContactMessage;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ContactReplyMail extends Mailable
{
    public function __construct(public ContactMessage $original, public string $body) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Re : '.$this->original->subject);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.contact-reply', with: ['original' => $this->original, 'body' => $this->body]);
    }
}
