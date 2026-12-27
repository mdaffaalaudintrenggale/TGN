<?php

namespace App\Support;

use App\Models\Setting;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class FileCleanup
{
    public const RETENTION_DAYS = 7;

    public const SETTING_KEY = 'pending_file_deletions';

    private const CHECK_CACHE_KEY = 'files:cleanup-checked';

    public function __construct(
        private readonly ImageUploader $images,
        private readonly GpxStorage $gpx,
    ) {}

    /**
     * Schedule an old uploaded image for automatic deletion after the retention window.
     */
    public function scheduleImage(?string $url): void
    {
        if (! $this->images->ownsUpload($url)) {
            return;
        }

        $this->schedule([
            'type' => 'image',
            'target' => (string) $url,
            'disk' => null,
        ]);
    }

    /**
     * Schedule an old GPX route file for automatic deletion after the retention window.
     */
    public function scheduleGpx(?string $disk, ?string $path): void
    {
        if (! $this->gpx->canDelete($disk, $path)) {
            return;
        }

        $this->schedule([
            'type' => 'gpx',
            'target' => (string) $path,
            'disk' => (string) $disk,
        ]);
    }

    /**
     * Delete every pending file whose retention window has passed.
     */
    public function purgeDue(): int
    {
        $entries = $this->entries();
        $now = now();
        $remaining = [];
        $deleted = 0;
        $changed = false;

        foreach ($entries as $entry) {
            $dueAt = CarbonImmutable::parse((string) ($entry['delete_at'] ?? '1970-01-01'));

            if ($dueAt->greaterThan($now)) {
                $remaining[] = $entry;

                continue;
            }

            $changed = true;

            if (($entry['type'] ?? null) === 'image') {
                $this->images->delete((string) ($entry['target'] ?? ''));
            } elseif (($entry['type'] ?? null) === 'gpx') {
                $this->gpx->delete(
                    isset($entry['disk']) ? (string) $entry['disk'] : null,
                    isset($entry['target']) ? (string) $entry['target'] : null,
                );
            }

            $deleted++;
        }

        if ($changed) {
            Setting::write(self::SETTING_KEY, $remaining);
        }

        return $deleted;
    }

    /**
     * Run the due cleanup at most once per 30 minutes on regular web traffic.
     */
    public function purgeDueIfNeeded(): int
    {
        try {
            if (Cache::has(self::CHECK_CACHE_KEY)) {
                return 0;
            }

            Cache::put(self::CHECK_CACHE_KEY, true, now()->addMinutes(30));

            return $this->purgeDue();
        } catch (Throwable $exception) {
            Log::warning('Gagal membersihkan berkas unggahan lama.', [
                'error' => $exception->getMessage(),
            ]);

            return 0;
        }
    }

    public function pendingCount(): int
    {
        return count($this->entries());
    }

    /**
     * @param  array{type: string, target: string, disk: string|null}  $item
     */
    private function schedule(array $item): void
    {
        $entries = $this->entries();

        foreach ($entries as $entry) {
            if (($entry['type'] ?? null) === $item['type']
                && ($entry['target'] ?? null) === $item['target']
                && ($entry['disk'] ?? null) === $item['disk']) {
                return;
            }
        }

        $entries[] = [
            'type' => $item['type'],
            'target' => $item['target'],
            'disk' => $item['disk'],
            'delete_at' => now()->addDays(self::RETENTION_DAYS)->toIso8601String(),
        ];

        Setting::write(self::SETTING_KEY, $entries);
    }

    /**
     * @return list<array{type?: string, target?: string, disk?: string|null, delete_at?: string}>
     */
    private function entries(): array
    {
        $value = Setting::query()->find(self::SETTING_KEY)?->value;

        if (! is_array($value)) {
            return [];
        }

        return array_values(array_filter($value, static fn (mixed $entry): bool => is_array($entry)));
    }
}
