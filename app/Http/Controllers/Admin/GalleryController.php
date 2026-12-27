<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreGalleryPhotoRequest;
use App\Http\Requests\UpdateGalleryPhotoRequest;
use App\Models\Event;
use App\Models\GalleryPhoto;
use App\Support\FileCleanup;
use App\Support\ImageUploader;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GalleryController extends Controller
{
    public function __construct(
        private readonly ImageUploader $imageUploader,
        private readonly FileCleanup $fileCleanup,
    ) {}

    public function index(Request $request): View
    {
        $album = trim((string) $request->query('album', ''));
        $search = trim((string) $request->query('q', ''));

        $albums = GalleryPhoto::query()
            ->select('album')
            ->distinct()
            ->orderBy('album')
            ->pluck('album');

        if (! $albums->contains($album)) {
            $album = '';
        }

        $photos = GalleryPhoto::query()
            ->with('event')
            ->when($album !== '', fn ($query) => $query->where('album', $album))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($inner) use ($search): void {
                    $inner->whereLike('title', '%'.$search.'%')
                        ->orWhereLike('caption', '%'.$search.'%')
                        ->orWhereLike('photographer', '%'.$search.'%');
                });
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(12)
            ->withQueryString();

        $events = Event::query()->orderByDesc('starts_at')->get(['id', 'title', 'starts_at']);
        $nextSortOrder = (int) GalleryPhoto::query()->max('sort_order') + 1;

        return view('admin.gallery.index', compact('photos', 'albums', 'album', 'search', 'events', 'nextSortOrder'));
    }

    public function store(StoreGalleryPhotoRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $uploaded = $this->imageUploader->store($request->file('image'), 'gallery');

        GalleryPhoto::query()->create([
            'title' => $validated['title'],
            'caption' => $validated['caption'] ?? null,
            'image_url' => $uploaded['url'],
            'width' => $uploaded['width'],
            'height' => $uploaded['height'],
            'album' => $validated['album'],
            'event_id' => $validated['event_id'] ?? null,
            'photographer' => $validated['photographer'] ?? null,
            'credit_url' => $validated['credit_url'] ?? null,
            'license' => $validated['license'] ?? null,
            'featured' => $request->boolean('featured'),
            'sort_order' => $validated['sort_order'] ?? ((int) GalleryPhoto::query()->max('sort_order') + 1),
        ]);

        return redirect()
            ->route('admin.gallery.index')
            ->with('success', 'Foto "'.$validated['title'].'" berhasil diunggah ke galeri.');
    }

    public function edit(GalleryPhoto $photo): View
    {
        $events = Event::query()->orderByDesc('starts_at')->get(['id', 'title', 'starts_at']);
        $albums = GalleryPhoto::query()->select('album')->distinct()->orderBy('album')->pluck('album');

        return view('admin.gallery.edit', compact('photo', 'events', 'albums'));
    }

    public function update(UpdateGalleryPhotoRequest $request, GalleryPhoto $photo): RedirectResponse
    {
        $validated = $request->validated();
        $oldImage = $photo->image_url;

        $payload = [
            'title' => $validated['title'],
            'caption' => $validated['caption'] ?? null,
            'album' => $validated['album'],
            'event_id' => $validated['event_id'] ?? null,
            'photographer' => $validated['photographer'] ?? null,
            'credit_url' => $validated['credit_url'] ?? null,
            'license' => $validated['license'] ?? null,
            'featured' => $request->boolean('featured'),
            'sort_order' => $validated['sort_order'] ?? $photo->sort_order,
        ];

        if ($request->hasFile('image')) {
            $uploaded = $this->imageUploader->store($request->file('image'), 'gallery');
            $payload['image_url'] = $uploaded['url'];
            $payload['width'] = $uploaded['width'];
            $payload['height'] = $uploaded['height'];
        }

        $photo->update($payload);

        if ($request->hasFile('image')) {
            $this->fileCleanup->scheduleImage($oldImage);
        }

        return redirect()
            ->route('admin.gallery.index')
            ->with('success', 'Foto "'.$photo->title.'" berhasil diperbarui.');
    }

    public function destroy(GalleryPhoto $photo): RedirectResponse
    {
        $title = $photo->title;
        $image = $photo->image_url;

        $photo->delete();
        $this->fileCleanup->scheduleImage($image);

        return redirect()
            ->route('admin.gallery.index')
            ->with('success', 'Foto "'.$title.'" sudah dihapus dari galeri.');
    }
}
