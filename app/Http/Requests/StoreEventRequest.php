<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class StoreEventRequest extends FormRequest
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
        return $this->eventRules();
    }

    /**
     * @return array<string, mixed>
     */
    protected function eventRules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'max:40'],
            'excerpt' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:6000'],
            'highlights_text' => ['nullable', 'string', 'max:1200'],
            'rundown_text' => ['nullable', 'string', 'max:2000'],
            'categories_text' => ['nullable', 'string', 'max:200'],
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'ends_at' => ['nullable', 'date_format:Y-m-d\TH:i', 'after_or_equal:starts_at'],
            'location' => ['required', 'string', 'max:160'],
            'city' => ['required', 'string', 'max:60'],
            'maps_url' => ['nullable', 'url', 'max:255'],
            'pickup_location' => ['nullable', 'string', 'max:160'],
            'pickup_info' => ['nullable', 'string', 'max:2000'],
            'distance_label' => ['required', 'string', 'max:40'],
            'price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'quota' => ['required', 'integer', 'min:1', 'max:100000'],
            'poster' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'gpx' => [
                'nullable',
                'file',
                'max:5120',
                'extensions:gpx',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! $value instanceof UploadedFile) {
                        return;
                    }

                    $contents = @file_get_contents($value->getRealPath());

                    if ($contents === false || stripos($contents, '<gpx') === false) {
                        $fail('Berkas GPX tidak valid. Pastikan isinya rute dengan elemen <gpx>.');
                    }
                },
            ],
            'remove_gpx' => ['nullable', 'boolean'],
            'registration_open' => ['nullable', 'boolean'],
            'status' => ['required', 'in:draft,published'],
            'featured' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Nama event wajib diisi.',
            'excerpt.required' => 'Ringkasan singkat wajib diisi.',
            'description.required' => 'Deskripsi event wajib diisi.',
            'starts_at.required' => 'Tanggal dan jam mulai wajib diisi.',
            'starts_at.date_format' => 'Format tanggal mulai tidak dikenali.',
            'ends_at.after_or_equal' => 'Jam selesai tidak boleh lebih awal dari jam mulai.',
            'location.required' => 'Lokasi wajib diisi.',
            'distance_label.required' => 'Label jarak wajib diisi.',
            'price.required' => 'Harga wajib diisi, isi 0 untuk gratis.',
            'quota.required' => 'Kuota peserta wajib diisi.',
            'poster.image' => 'Poster harus berupa gambar JPG, PNG, atau WebP.',
            'poster.max' => 'Ukuran poster maksimal 5 MB.',
            'gpx.file' => 'Berkas rute GPX tidak bisa diunggah.',
            'gpx.extensions' => 'Berkas rute harus berekstensi .gpx.',
            'gpx.max' => 'Ukuran berkas GPX maksimal 5 MB.',
        ];
    }
}
