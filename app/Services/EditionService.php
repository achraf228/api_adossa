<?php

namespace App\Services;

use App\Enums\PublicationStatus;
use App\Exceptions\ApiException;
use App\Models\Edition;
use App\Models\ProgramDay;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class EditionService
{
    public function __construct(private FileStorage $files, private SettingService $settings) {}

    /**
     * Règle « édition en cours » :
     *  1. si le paramètre current_edition_id désigne une édition publiée, c'est elle ;
     *  2. sinon, l'édition publiée la plus proche dont la fin n'est pas passée (en cours ou à venir) ;
     *  3. sinon, la dernière édition publiée (par année).
     */
    public function current(): ?Edition
    {
        $published = Edition::query()->where('status', PublicationStatus::Published->value);

        if ($id = $this->settings->get('current_edition_id')) {
            if ($forced = (clone $published)->find($id)) {
                return $forced;
            }
        }

        return (clone $published)->whereDate('end_date', '>=', today())->orderBy('start_date')->first()
            ?? (clone $published)->orderByDesc('year')->first();
    }

    public function create(array $data, User $user, ?UploadedFile $poster = null, ?UploadedFile $announcement = null): Edition
    {
        return DB::transaction(function () use ($data, $user, $poster, $announcement) {
            $days = $data['program_days'] ?? null;
            unset($data['program_days'], $data['official_poster'], $data['official_announcement_file'], $data['status']);

            $edition = Edition::create($data + ['status' => PublicationStatus::Draft->value, 'created_by' => $user->id]);
            $files = [];
            if ($poster) {
                $files['official_poster'] = $this->storePoster($poster);
            }
            if ($announcement) {
                $files['official_announcement'] = $this->storeAnnouncement($announcement);
            }
            if ($files) {
                $edition->update($files);
            }
            if ($days !== null) {
                $this->syncDays($edition, $days);
            }

            return $edition->load('days.events');
        });
    }

    public function update(Edition $edition, array $data, ?UploadedFile $poster = null, ?UploadedFile $announcement = null): Edition
    {
        return DB::transaction(function () use ($edition, $data, $poster, $announcement) {
            $days = $data['program_days'] ?? null;
            unset($data['program_days'], $data['official_poster'], $data['official_announcement_file'], $data['status']);

            $edition->fill($data);
            $oldFiles = [];
            if ($poster) {
                $oldFiles[] = $edition->official_poster;
                $edition->official_poster = $this->storePoster($poster);
            }
            if ($announcement) {
                $oldFiles[] = $edition->official_announcement;
                $edition->official_announcement = $this->storeAnnouncement($announcement);
            }
            $edition->save();
            $this->files->delete(...$oldFiles);
            if ($days !== null) {
                $this->syncDays($edition, $days);
            }

            return $edition->load('days.events');
        });
    }

    public function publish(Edition $edition): Edition
    {
        if (! $edition->start_date || ! $edition->end_date) {
            throw new ApiException('Renseignez les dates de début et de fin avant de publier l’édition.', 422, ['start_date' => ['Les dates sont requises pour publier.']]);
        }
        $edition->update(['status' => PublicationStatus::Published->value, 'published_at' => $edition->published_at ?? now()]);

        return $edition;
    }

    public function archive(Edition $edition): Edition
    {
        $edition->update(['status' => PublicationStatus::Archived->value]);

        return $edition;
    }

    /** Suppression réservée aux brouillons vides : une édition qui a vécu n'est jamais supprimée. */
    public function delete(Edition $edition): void
    {
        $hasData = $edition->candidates()->exists() || $edition->media()->exists() || $edition->announcements()->exists();
        if ($edition->status !== PublicationStatus::Draft || $hasData) {
            throw new ApiException('Seule une édition en brouillon et sans données liées peut être supprimée. Archivez-la plutôt.', 409);
        }
        DB::transaction(function () use ($edition) {
            $this->files->delete($edition->official_poster, $edition->official_announcement);
            $edition->delete();
        });
    }

    /** Synchronise les journées : met à jour celles qui ont un id, crée les autres, supprime les absentes. L'ordre = position. */
    private function syncDays(Edition $edition, array $days): void
    {
        $keep = [];
        foreach (array_values($days) as $i => $d) {
            $attrs = ['title' => $d['title'], 'description' => $d['description'] ?? null, 'event_date' => $d['event_date'] ?? null, 'position' => $i];
            $day = ! empty($d['id']) ? ProgramDay::where('edition_id', $edition->id)->find($d['id']) : null;
            $day ? $day->update($attrs) : $day = $edition->days()->create($attrs);
            $keep[] = $day->id;
        }
        ProgramDay::where('edition_id', $edition->id)->whereNotIn('id', $keep)->delete();
    }

    private function storePoster(UploadedFile $poster): string
    {
        return $this->files->store($poster, 'editions/posters', ['image', 'document'], 'official_poster')['path'];
    }

    private function storeAnnouncement(UploadedFile $announcement): string
    {
        return $this->files->store($announcement, 'editions/announcements', ['document'], 'official_announcement_file')['path'];
    }
}
