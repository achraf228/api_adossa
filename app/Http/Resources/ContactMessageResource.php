<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ContactMessageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'name' => $this->name, 'email' => $this->email, 'subject' => $this->subject, 'message' => $this->message,
            'status' => $this->status->value, 'is_read' => $this->read_at !== null, 'read_at' => $this->read_at?->toIso8601String(),
            'replies' => $this->whenLoaded('replies', fn () => $this->replies->map(fn ($r) => [
                'id' => $r->id, 'body' => $r->body, 'sent_at' => $r->sent_at?->toIso8601String(), 'admin' => $r->admin?->name,
            ])),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
