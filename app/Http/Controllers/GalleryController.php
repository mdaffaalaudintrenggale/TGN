<?php

namespace App\Http\Controllers;

use App\Models\GalleryPhoto;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class GalleryController extends Controller
{
    public function index(Request $request): View
    {
        $albums = GalleryPhoto::query()
            ->selectRaw('album, count(*) as total')
            ->groupBy('album')
            ->orderBy('album')
            ->get();

        $activeAlbum = trim((string) $request->query('album', ''));
        $activeAlbum = $albums->contains('album', $activeAlbum) ? $activeAlbum : '';

        $query = GalleryPhoto::query()
            ->with('event')
            ->orderBy('sort_order')
            ->orderBy('id');

        if ($activeAlbum !== '') {
            $query->where('album', $activeAlbum);
        }

        $photos = $query->get();
        $totalPhotos = GalleryPhoto::query()->count();

        return view('gallery.index', compact('albums', 'activeAlbum', 'photos', 'totalPhotos'));
    }
}
