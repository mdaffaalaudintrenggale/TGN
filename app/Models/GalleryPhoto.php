<?php

namespace App\Models;

use Database\Factories\GalleryPhotoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'title', 'caption', 'image_url', 'width', 'height', 'album', 'event_id',
    'photographer', 'credit_url', 'license', 'featured', 'sort_order',
])]
class GalleryPhoto extends Model
{
    /** @use HasFactory<GalleryPhotoFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'width' => 'integer',
            'height' => 'integer',
            'featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function aspectRatio(): float
    {
        if ($this->width && $this->height) {
            return round($this->width / $this->height, 4);
        }

        return 1.5;
    }

    public function creditLabel(): string
    {
        if (! $this->photographer) {
            return '';
        }

        return $this->license
            ? $this->photographer.' ('.$this->license.')'
            : $this->photographer;
    }
}
