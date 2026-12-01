<?php

namespace App\Services;

use App\Enums\MemoryStatus;
use App\Models\Memory;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class MemoryService
{
    public function __construct(private MediaService $media) {}

    /** Un souvenir est toujours créé « pending » : il n'est public qu'après modération. */
    public function submit(User $user, array $data, ?UploadedFile $photo): Memory
    {
        return DB::transaction(function () use ($user, $data, $photo) {
            $media = $photo
                ? $this->media->create(['title' => $data['title'], 'category' => 'other', 'status' => 'draft'], $photo, null, $user, 'memory')
                : null;

            return Memory::create([
                'user_id' => $user->id, 'title' => $data['title'], 'content' => $data['content'] ?? null,
                'media_id' => $media?->id, 'status' => MemoryStatus::Pending->value,
            ]);
        });
    }

    public function approve(Memory $memory, User $moderator): Memory
    {
        DB::transaction(function () use ($memory, $moderator) {
            $memory->update(['status' => MemoryStatus::Published->value, 'moderated_by' => $moderator->id, 'moderated_at' => now(), 'rejection_reason' => null]);
            $memory->media?->update(['status' => 'published']);
        });

        return $memory;
    }

    public function reject(Memory $memory, User $moderator, ?string $reason): Memory
    {
        $memory->update(['status' => MemoryStatus::Rejected->value, 'moderated_by' => $moderator->id, 'moderated_at' => now(), 'rejection_reason' => $reason]);
        $memory->media?->update(['status' => 'draft']);

        return $memory;
    }

    public function delete(Memory $memory): void
    {
        DB::transaction(function () use ($memory) {
            $media = $memory->media;
            $memory->delete();
            if ($media) {
                $this->media->delete($media);
            }
        });
    }
}
