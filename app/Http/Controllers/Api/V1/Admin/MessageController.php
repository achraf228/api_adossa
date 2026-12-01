<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\MessageStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReplyMessageRequest;
use App\Http\Resources\ContactMessageResource;
use App\Models\ContactMessage;
use App\Services\ContactService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MessageController extends Controller
{
    public function __construct(private ContactService $contact) {}

    public function index(Request $request): JsonResponse
    {
        $request->validate(['status' => ['nullable', Rule::enum(MessageStatus::class)]]);
        $items = ContactMessage::query()->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))->latest()->paginate($this->perPage($request));

        return $this->paginated($items, ContactMessageResource::class);
    }

    /** Lire un message ne le marque PAS comme lu : c'est une action explicite (POST …/read). */
    public function show(ContactMessage $message): JsonResponse
    {
        return $this->ok(new ContactMessageResource($message->load('replies.admin:id,name')), 'Message récupéré avec succès.');
    }

    public function read(ContactMessage $message): JsonResponse
    {
        return $this->ok(new ContactMessageResource($this->contact->markRead($message)), 'Message marqué comme lu.');
    }

    public function unread(ContactMessage $message): JsonResponse
    {
        return $this->ok(new ContactMessageResource($this->contact->markUnread($message)), 'Message marqué comme non lu.');
    }

    public function reply(ReplyMessageRequest $request, ContactMessage $message): JsonResponse
    {
        $this->contact->reply($message, $request->user(), $request->validated('body'));

        return $this->created(new ContactMessageResource($message->fresh()->load('replies.admin:id,name')), 'Réponse envoyée.');
    }
}
