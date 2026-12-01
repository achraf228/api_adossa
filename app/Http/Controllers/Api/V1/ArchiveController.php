<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ArchiveController extends Controller
{
    /** Archives : médias publiés, classés par année décroissante (mêmes filtres que /media). */
    public function index(Request $request): JsonResponse
    {
        $request->validate(['year' => ['nullable', 'integer'], 'type' => ['nullable', 'in:image,video,document'], 'category' => ['nullable', 'string']]);

        $media = Media::inPublicArchive()->filter($request->query())->orderByDesc('year')->orderByDesc('id')->paginate($this->perPage($request));

        return $this->paginated($media, MediaResource::class, 'Archives récupérées avec succès.');
    }

    /** Années disponibles avec le nombre d'éléments par type — calculé depuis la base. */
    public function years(): JsonResponse
    {
        $years = [];
        $rows = Media::inPublicArchive()->whereNotNull('year')->selectRaw('year, media_type, COUNT(*) as total')->groupBy('year', 'media_type')->get();
        foreach ($rows as $row) {
            $years[$row->year]['year'] = (int) $row->year;
            $years[$row->year][$row->media_type->value.'s'] = (int) $row->total;
        }
        $announcements = DB::table('announcements')->join('editions', 'editions.id', '=', 'announcements.edition_id')
            ->where('announcements.status', 'published')->selectRaw('editions.year as year, COUNT(*) as total')->groupBy('editions.year')->pluck('total', 'year');
        foreach ($announcements as $year => $total) {
            $years[$year]['year'] = (int) $year;
            $years[$year]['announcements'] = (int) $total;
        }

        $list = collect($years)->map(function (array $y) {
            $y += ['images' => 0, 'videos' => 0, 'documents' => 0, 'announcements' => 0];
            $y['total'] = $y['images'] + $y['videos'] + $y['documents'] + $y['announcements'];

            return $y;
        })->sortByDesc('year')->values();

        return $this->ok($list, 'Années disponibles récupérées avec succès.');
    }
}
