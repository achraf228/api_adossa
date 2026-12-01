<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Resources\CandidateResource;
use App\Http\Resources\ContactMessageResource;
use App\Models\Candidate;
use App\Models\ContactMessage;
use App\Models\Discussion;
use App\Models\Media;
use App\Models\Memory;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    /** Tous les chiffres viennent de la base de données. */
    public function __invoke(): JsonResponse
    {
        return $this->ok([
            'stats' => [
                'total_candidates' => Candidate::count(),
                'pending_candidates' => Candidate::where('status', 'pending')->count(),
                'unread_messages' => ContactMessage::whereNull('read_at')->count(),
                'members' => User::where('role', Role::Member->value)->count(),
                'media' => Media::where('source', 'admin')->count(),
                'discussions' => Discussion::count(),
                'pending_memories' => Memory::where('status', 'pending')->count(),
                'open_reports' => Report::where('status', 'open')->count(),
            ],
            // Aucun système de suivi des visites n'existe encore : on le dit au lieu d'inventer un chiffre.
            'visits_this_month' => ['available' => false, 'value' => null, 'reason' => 'Le suivi des visites n’est pas encore implémenté.'],
            'latest_candidates' => CandidateResource::collection(Candidate::with('edition:id,year')->latest()->limit(5)->get())->resolve(request()),
            'latest_messages' => ContactMessageResource::collection(ContactMessage::latest()->limit(5)->get())->resolve(request()),
        ], 'Tableau de bord récupéré avec succès.');
    }
}
