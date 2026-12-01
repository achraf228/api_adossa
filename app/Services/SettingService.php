<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SettingService
{
    private const CACHE_KEY = 'site_settings.raw';

    public function definitions(): array
    {
        return config('adossa.settings');
    }

    /** @return array<string,string|null> valeurs brutes en base */
    private function raw(): array
    {
        return Cache::remember(self::CACHE_KEY, 3600, fn () => SiteSetting::query()->pluck('value', 'key')->all());
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $def = $this->definitions()[$key] ?? null;
        $value = $this->raw()[$key] ?? null;

        return ($def === null || $value === null || $value === '') ? $default : $this->cast($value, $def['type']);
    }

    /** @return array<string,mixed> tous les paramètres (null si non renseigné) */
    public function all(bool $publicOnly = false): array
    {
        $out = [];
        foreach ($this->definitions() as $key => $def) {
            if ($publicOnly && ! $def['public']) {
                continue;
            }
            $out[$key] = $this->get($key);
        }

        return $out;
    }

    public function update(array $values): array
    {
        DB::transaction(function () use ($values) {
            foreach ($values as $key => $value) {
                $def = $this->definitions()[$key];
                $stored = $value === null || $value === '' ? null : (is_bool($value) ? ($value ? '1' : '0') : (string) $value);
                SiteSetting::updateOrCreate(['key' => $key], ['value' => $stored, 'type' => $def['type'], 'is_public' => $def['public'], 'group' => $def['group']]);
            }
        });
        Cache::forget(self::CACHE_KEY);

        return $this->all();
    }

    private function cast(string $value, string $type): mixed
    {
        return match ($type) {
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'integer' => (int) $value,
            default => $value,
        };
    }
}
