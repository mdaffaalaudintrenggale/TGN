<?php

namespace App\Http\Controllers;

use App\Support\PublicGallery;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class GalleryController extends Controller
{
    public function index(Request $request): View
    {
        $allPhotos = PublicGallery::all();

        $albums = $allPhotos
            ->groupBy('album')
            ->map(fn ($photos, string $album): object => (object) [
                'album' => $album,
                'total' => $photos->count(),
            ])
            ->sortBy(fn (object $album): string => mb_strtolower($album->album))
            ->values();

        $activeAlbum = trim((string) $request->query('album', ''));
        $activeAlbum = $albums->contains(fn (object $album): bool => $album->album === $activeAlbum) ? $activeAlbum : '';

        $totalPhotos = $allPhotos->count();
        $photos = $activeAlbum !== ''
            ? $allPhotos->where('album', $activeAlbum)->values()
            : $allPhotos->values();

        return view('gallery.index', compact('albums', 'activeAlbum', 'photos', 'totalPhotos'));
    }
}
