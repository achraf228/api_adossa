<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ContactRequest;
use App\Models\ContactMessage;
use Illuminate\Http\JsonResponse;

class ContactController extends Controller
{
    public function store(ContactRequest $request): JsonResponse
    {
        ContactMessage::create($request->safe()->only(['name', 'email', 'subject', 'message']) + ['status' => 'unread']);

        return $this->created(null, 'Votre message a été transmis au comité.');
    }
}
