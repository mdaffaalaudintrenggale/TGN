<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreGalleryPhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_admin === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'caption' => ['nullable', 'string', 'max:200'],
            'album' => ['required', 'string', 'max:80'],
            'event_id' => ['nullable', 'integer', 'exists:events,id'],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'photographer' => ['nullable', 'string', 'max:100'],
            'credit_url' => ['nullable', 'url', 'max:255'],
            'license' => ['nullable', 'string', 'max:50'],
            'featured' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul foto wajib diisi.',
            'album.required' => 'Nama album wajib diisi.',
            'image.required' => 'Pilih satu berkas foto untuk diunggah.',
            'image.image' => 'Berkas harus berupa gambar JPG, PNG, atau WebP.',
            'image.max' => 'Ukuran foto maksimal 5 MB.',
            'image.mimes' => 'Format foto harus JPG, PNG, atau WebP.',
            'event_id.exists' => 'Event yang dipilih tidak ditemukan.',
        ];
    }
}
