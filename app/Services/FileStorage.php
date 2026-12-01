<?php

namespace App\Services;

use App\Exceptions\ApiException;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Stockage sécurisé : tout est écrit sur le disque PRIVÉ (config adossa.storage_disk) et servi par des contrôleurs
 * qui vérifient les droits. Le type est détecté sur le CONTENU du fichier (jamais sur l'extension ou le type client).
 */
class FileStorage
{
    public function disk(): FilesystemAdapter
    {
        return Storage::disk(config('adossa.storage_disk'));
    }

    public function detectMime(UploadedFile $file): string
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath());

        return $mime ?: 'application/octet-stream';
    }

    /**
     * @param  list<string>  $kinds  parmi image|document|video
     * @return array{path:string,mime:string,kind:string,size:int,name:string}
     */
    public function store(UploadedFile $file, string $directory, array $kinds, string $field = 'file'): array
    {
        $mime = $this->detectMime($file);
        $kind = null;
        foreach ($kinds as $k) {
            if (isset(config("adossa.uploads.$k.mimes")[$mime])) {
                $kind = $k;
                break;
            }
        }
        if ($kind === null) {
            throw ValidationException::withMessages([$field => ['Type de fichier non autorisé. Formats acceptés : '.$this->describe($kinds).'.']]);
        }
        if ($file->getSize() > config("adossa.uploads.$kind.max_kb") * 1024) {
            throw ValidationException::withMessages([$field => ['Fichier trop volumineux (maximum '.round(config("adossa.uploads.$kind.max_kb") / 1024).' Mo).']]);
        }

        $ext = config("adossa.uploads.$kind.mimes")[$mime];
        $directory = trim($directory, '/');
        $name = Str::uuid().'.'.$ext;

        if ($kind === 'image') {
            $data = $this->reencodeImage($file, $mime, $field); // supprime EXIF/GPS et tout contenu embarqué
            $this->disk()->put("$directory/$name", $data);
            $size = strlen($data);
        } else {
            $this->disk()->putFileAs($directory, $file, $name);
            $size = (int) $file->getSize();
        }

        return ['path' => "$directory/$name", 'mime' => $mime, 'kind' => $kind, 'size' => $size, 'name' => $file->getClientOriginalName()];
    }

    /** Miniature JPEG (largeur max 480 px) d'une image déjà stockée ; null si GD est indisponible. */
    public function thumbnail(string $path, string $directory = 'media/thumbnails', int $width = 480): ?string
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }
        $img = @imagecreatefromstring($this->disk()->get($path));
        if (! $img) {
            return null;
        }
        if (imagesx($img) > $width) {
            $img = imagescale($img, $width);
        }
        ob_start();
        imagejpeg($img, null, 82);
        $data = ob_get_clean();
        imagedestroy($img);

        $thumb = trim($directory, '/').'/'.Str::uuid().'.jpg';
        $this->disk()->put($thumb, $data);

        return $thumb;
    }

    public function delete(?string ...$paths): void
    {
        foreach (array_filter($paths) as $path) {
            $this->disk()->delete($path);
        }
    }

    public function response(?string $path, ?string $name = null, bool $download = false): StreamedResponse
    {
        if (! $path || ! $this->disk()->exists($path)) {
            throw new NotFoundHttpException('Fichier introuvable.');
        }

        return $this->disk()->response($path, $name, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=600',
        ], $download ? 'attachment' : 'inline');
    }

    private function reencodeImage(UploadedFile $file, string $mime, string $field): string
    {
        if (! function_exists('imagecreatefromstring')) {
            throw new ApiException('Traitement d’image indisponible : extension PHP GD manquante sur le serveur.', 500);
        }
        $img = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $img) {
            throw ValidationException::withMessages([$field => ['Image invalide ou corrompue.']]);
        }
        ob_start();
        match ($mime) {
            'image/png' => (function () use ($img) {
                imagealphablending($img, false);
                imagesavealpha($img, true);
                imagepng($img);
            })(),
            'image/webp' => imagewebp($img, null, 85),
            default => imagejpeg($img, null, 88),
        };
        $data = (string) ob_get_clean();
        imagedestroy($img);

        return $data;
    }

    private function describe(array $kinds): string
    {
        $exts = [];
        foreach ($kinds as $k) {
            $exts = array_merge($exts, array_map('strtoupper', array_values(config("adossa.uploads.$k.mimes"))));
        }

        return implode(', ', array_unique($exts));
    }
}
