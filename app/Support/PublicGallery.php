<?php

namespace App\Support;

use App\Models\GalleryPhoto;
use Illuminate\Database\Eloquent\Collection;

class PublicGallery
{
    /**
     * @return Collection<int, GalleryPhoto>
     */
    public static function all(): Collection
    {
        return PublicCache::remember(PublicCache::KEY_GALLERY, PublicCache::TTL, fn (): Collection => GalleryPhoto::query()
            ->with('event')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get());
    }
}
