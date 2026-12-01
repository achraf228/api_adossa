<?php

namespace App\Services;

use App\Models\Edition;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class MediaService
{
    public function __construct(private FileStorage $files) {}

    public function create(array $data, UploadedFile $file, ?UploadedFile $thumbnail, User $user, string $source = 'admin'): Media
    {
        $stored = $this->files->store($file, 'media/'.now()->format('Y'), ['image', 'video', 'document']);
        $thumb = $this->makeThumbnail($stored, $thumbnail);

        try {
            return DB::transaction(function () use ($data, $stored, $thumb, $user, $source) {
                $year = $data['year'] ?? (isset($data['edition_id']) ? Edition::find($data['edition_id'])?->year : null) ?? (int) now()->format('Y');

                return Media::create([
                    'edition_id' => $data['edition_id'] ?? null,
                    'title' => $data['title'],
                    'description' => $data['description'] ?? null,
                    'file_path' => $stored['path'],
                    'thumbnail_path' => $thumb,
                    'media_type' => $stored['kind'],
                    'category' => $data['category'] ?? 'other',
                    'year' => $year,
                    'is_featured' => (bool) ($data['is_featured'] ?? false),
                    'status' => $data['status'] ?? 'draft',
                    'source' => $source,
                    'mime_type' => $stored['mime'],
                    'size_bytes' => $stored['size'],
                    'original_name' => $stored['name'],
                    'uploaded_by' => $user->id,
                ]);
            });
        } catch (\Throwable $e) {
            $this->files->delete($stored['path'], $thumb);
            throw $e;
        }
    }

    public function update(Media $media, array $data, ?UploadedFile $file = null, ?UploadedFile $thumbnail = null): Media
    {
        return DB::transaction(function () use ($media, $data, $file, $thumbnail) {
            $oldFiles = [];
            if ($file) {
                $stored = $this->files->store($file, 'media/'.now()->format('Y'), ['image', 'video', 'document']);
                $oldFiles = [$media->file_path, $media->thumbnail_path];
                $data += [
                    'file_path' => $stored['path'], 'media_type' => $stored['kind'], 'mime_type' => $stored['mime'],
                    'size_bytes' => $stored['size'], 'original_name' => $stored['name'], 'thumbnail_path' => $this->makeThumbnail($stored, $thumbnail),
                ];
            } elseif ($thumbnail) {
                $oldFiles = [$media->thumbnail_path];
                $data['thumbnail_path'] = $this->files->store($thumbnail, 'media/thumbnails', ['image'], 'thumbnail')['path'];
            }
            $media->update($data);
            $this->files->delete(...$oldFiles);

            return $media;
        });
    }

    public function delete(Media $media): void
    {
        DB::transaction(function () use ($media) {
            $this->files->delete($media->file_path, $media->thumbnail_path);
            $media->delete();
        });
    }

    private function makeThumbnail(array $stored, ?UploadedFile $custom): ?string
    {
        if ($custom) {
            return $this->files->store($custom, 'media/thumbnails', ['image'], 'thumbnail')['path'];
        }

        return $stored['kind'] === 'image' ? $this->files->thumbnail($stored['path']) : null;
    }
}
