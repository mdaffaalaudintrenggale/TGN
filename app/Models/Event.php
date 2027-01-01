<?php

namespace App\Models;

use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'title', 'slug', 'category', 'excerpt', 'description', 'highlights', 'rundown',
    'categories', 'starts_at', 'ends_at', 'location', 'city', 'maps_url', 'pickup_location', 'pickup_info',
    'distance_label', 'price', 'quota', 'poster_url', 'gpx_disk', 'gpx_path', 'gpx_name', 'gpx_size', 'gpx_preview',
    'registration_open', 'status', 'featured',
])]
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'highlights' => 'array',
            'rundown' => 'array',
            'categories' => 'array',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'price' => 'integer',
            'quota' => 'integer',
            'gpx_size' => 'integer',
            'gpx_preview' => 'array',
            'registration_open' => 'boolean',
            'featured' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Registration, $this>
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    /**
     * @return HasMany<Registration, $this>
     */
    public function activeRegistrations(): HasMany
    {
        return $this->registrations()->whereIn('status', Registration::ACTIVE_STATUSES);
    }

    /**
     * @return HasMany<GalleryPhoto, $this>
     */
    public function galleryPhotos(): HasMany
    {
        return $this->hasMany(GalleryPhoto::class)->orderBy('sort_order');
    }

    /**
     * @param  Builder<Event>  $query
     * @return Builder<Event>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    /**
     * @param  Builder<Event>  $query
     * @return Builder<Event>
     */
    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('starts_at', '>=', now());
    }

    /**
     * @param  Builder<Event>  $query
     * @return Builder<Event>
     */
    public function scopePast(Builder $query): Builder
    {
        return $query->where('starts_at', '<', now());
    }

    public function isPast(): bool
    {
        return $this->starts_at->isPast();
    }

    public function activeCount(): int
    {
        if (array_key_exists('active_registrations_count', $this->attributes)) {
            return (int) $this->attributes['active_registrations_count'];
        }

        return $this->activeRegistrations()->count();
    }

    public function remainingSeats(): int
    {
        return max(0, $this->quota - $this->activeCount());
    }

    public function isFull(): bool
    {
        return $this->remainingSeats() === 0;
    }

    public function registrationState(): string
    {
        if ($this->isPast()) {
            return 'past';
        }

        if (! $this->registration_open) {
            return 'closed';
        }

        if ($this->isFull()) {
            return 'full';
        }

        return 'open';
    }

    public function registrationStateLabel(): string
    {
        return match ($this->registrationState()) {
            'past' => 'Sudah berlangsung',
            'closed' => 'Pendaftaran ditutup',
            'full' => 'Kuota penuh',
            default => 'Pendaftaran dibuka',
        };
    }

    public function canRegister(): bool
    {
        return $this->status === self::STATUS_PUBLISHED && $this->registrationState() === 'open';
    }

    public function priceLabel(): string
    {
        return $this->price === 0
            ? 'Gratis'
            : 'Rp'.number_format($this->price, 0, ',', '.');
    }

    public function pickupLocation(): string
    {
        return filled($this->pickup_location) ? (string) $this->pickup_location : $this->location;
    }

    public function hasGpx(): bool
    {
        return filled($this->gpx_disk) && filled($this->gpx_path);
    }

    public function gpxSizeLabel(): string
    {
        $bytes = (int) ($this->gpx_size ?? 0);

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1, ',', '.').' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 0, ',', '.').' KB';
        }

        return $bytes.' B';
    }

    /**
     * @return list<string>
     */
    public function categoryOptions(): array
    {
        $categories = array_values(array_filter(array_map('trim', $this->categories ?? [])));

        return $categories !== [] ? $categories : [$this->distance_label];
    }
}
