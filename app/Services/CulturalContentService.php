<?php

namespace App\Services;

use App\Enums\PublicationStatus;
use App\Models\CulturalContent;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CulturalContentService
{
    public function __construct(private FileStorage $files) {}

    public function create(array $data, User $author, ?UploadedFile $cover): CulturalContent
    {
        return DB::transaction(function () use ($data, $author, $cover) {
            unset($data['cover_image']);
            $path = $cover ? $this->files->store($cover, 'culture/covers', ['image'], 'cover_image')['path'] : null;

            return CulturalContent::create($data + [
                'slug' => $this->uniqueSlug($data['title']), 'cover_image' => $path,
                'author_id' => $author->id, 'status' => PublicationStatus::Draft->value,
            ]);
        });
    }

    /** Le slug reste stable après création (les liens existants ne cassent pas). */
    public function update(CulturalContent $content, array $data, ?UploadedFile $cover): CulturalContent
    {
        return DB::transaction(function () use ($content, $data, $cover) {
            unset($data['cover_image']);
            if ($cover) {
                $old = $content->cover_image;
                $data['cover_image'] = $this->files->store($cover, 'culture/covers', ['image'], 'cover_image')['path'];
                $content->update($data);
                $this->files->delete($old);
            } else {
                $content->update($data);
            }

            return $content;
        });
    }

    public function publish(CulturalContent $content): CulturalContent
    {
        $content->update(['status' => PublicationStatus::Published->value, 'published_at' => $content->published_at ?? now()]);

        return $content;
    }

    public function unpublish(CulturalContent $content): CulturalContent
    {
        $content->update(['status' => PublicationStatus::Draft->value]);

        return $content;
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'contenu';
        $slug = $base;
        for ($i = 2; CulturalContent::withTrashed()->where('slug', $slug)->exists(); $i++) {
            $slug = "$base-$i";
        }

        return $slug;
    }
}
