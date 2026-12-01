<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\SubscriberStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\SubscriberResource;
use App\Models\NewsletterSubscriber;
use App\Support\Csv;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NewsletterController extends Controller
{
    private function filtered(Request $request, ?string $defaultStatus = null)
    {
        $request->validate(['status' => ['nullable', Rule::enum(SubscriberStatus::class)]]);

        return NewsletterSubscriber::query()
            ->when($request->query('status', $defaultStatus), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('search'), fn ($q, $s) => $q->where('email', 'like', '%'.addcslashes((string) $s, '%_\\').'%'));
    }

    public function index(Request $request): JsonResponse
    {
        return $this->paginated($this->filtered($request)->latest()->paginate($this->perPage($request)), SubscriberResource::class);
    }

    /** Export CSV (par défaut : abonnés confirmés uniquement, ceux qui ont réellement consenti). */
    public function export(Request $request): StreamedResponse
    {
        $rows = $this->filtered($request, SubscriberStatus::Subscribed->value)->orderBy('id')->lazy()->map(fn ($s) => [
            $s->email, $s->status->value, $s->consent_at?->toDateTimeString(), $s->subscribed_at?->toDateTimeString(),
        ]);

        return Csv::download('abonnes-newsletter-'.now()->format('Ymd-His').'.csv', ['email', 'statut', 'consentement_le', 'inscrit_le'], $rows);
    }

    public function destroy(NewsletterSubscriber $subscriber): JsonResponse
    {
        $subscriber->delete();

        return $this->noContent();
    }
}
