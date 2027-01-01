<?php

use App\Models\Setting;
use App\Support\PublicCache;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->replaceColor('#5136c9', '#fe118f');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->replaceColor('#fe118f', '#5136c9');
    }

    private function replaceColor(string $from, string $to): void
    {
        $setting = Setting::query()->find('site');

        if (! $setting || ! is_array($setting->value)) {
            return;
        }

        $value = $this->replaceInArray($setting->value, $from, $to);

        if ($value === $setting->value) {
            return;
        }

        $setting->value = $value;
        $setting->save();

        PublicCache::forgetSite();
    }

    /**
     * @param  array<mixed>  $value
     * @return array<mixed>
     */
    private function replaceInArray(array $value, string $from, string $to): array
    {
        foreach ($value as $key => $item) {
            if (is_array($item)) {
                $value[$key] = $this->replaceInArray($item, $from, $to);
            } elseif (is_string($item) && strtolower(trim($item)) === $from) {
                $value[$key] = $to;
            }
        }

        return $value;
    }
};
