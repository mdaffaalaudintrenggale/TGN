<?php

namespace App\Http\Requests;

use App\Support\SiteSettings;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class UpdateContentRequest extends FormRequest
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
        $imageRule = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'];
        $logoRule = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];

        return [
            'brand' => ['required', 'array'],
            'brand.site_name' => ['required', 'string', 'max:80'],
            'brand.tagline' => ['nullable', 'string', 'max:160'],
            'brand.footer_note' => ['nullable', 'string', 'max:300'],
            'brand.logo' => $logoRule,
            'brand.logo_size' => ['nullable', 'integer', 'min:'.SiteSettings::LOGO_SIZE_MIN, 'max:'.SiteSettings::LOGO_SIZE_MAX],
            'brand.remove_logo' => ['nullable', 'boolean'],

            'hero' => ['required', 'array'],
            'hero.title' => ['required', 'string', 'max:120'],
            'hero.sentence' => ['required', 'string', 'max:240'],
            'hero.image' => $imageRule,
            'hero.remove_image' => ['nullable', 'boolean'],
            'hero.background' => $imageRule,
            'hero.remove_background' => ['nullable', 'boolean'],
            'hero.image_alt' => ['required', 'string', 'max:160'],
            'hero.image_credit' => ['nullable', 'string', 'max:140'],
            'hero.image_credit_url' => ['nullable', 'url', 'max:255'],

            'appearance' => ['nullable', 'array'],
            'appearance.default_mode' => ['nullable', 'in:dark,light'],
            'appearance.font' => ['nullable', 'string', Rule::in(array_keys(SiteSettings::fontPresets()))],
            'appearance.pattern' => ['nullable', 'boolean'],
            'appearance.silhouette_color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],

            'vision' => ['required', 'array'],
            'vision.title' => ['required', 'string', 'max:120'],
            'vision.body' => ['required', 'string', 'max:600'],

            'mission_title' => ['nullable', 'array'],
            'mission_title.*' => ['nullable', 'string', 'max:80'],
            'mission_body' => ['nullable', 'array'],
            'mission_body.*' => ['nullable', 'string', 'max:240'],

            'about' => ['required', 'array'],
            'about.title' => ['required', 'string', 'max:160'],
            'about.body' => ['required', 'string', 'max:4000'],
            'about.image' => $imageRule,
            'about.remove_image' => ['nullable', 'boolean'],
            'about.image_alt' => ['required', 'string', 'max:160'],
            'about.image_credit' => ['nullable', 'string', 'max:140'],
            'about.image_credit_url' => ['nullable', 'url', 'max:255'],

            'values_title' => ['nullable', 'array'],
            'values_title.*' => ['nullable', 'string', 'max:80'],
            'values_body' => ['nullable', 'array'],
            'values_body.*' => ['nullable', 'string', 'max:240'],

            'home_gpx' => ['nullable', 'array'],
            'home_gpx.eyebrow' => ['sometimes', 'required', 'string', 'max:40'],
            'home_gpx.title' => ['sometimes', 'required', 'string', 'max:100'],
            'home_gpx.body' => ['sometimes', 'required', 'string', 'max:300'],
            'home_gpx.download_label' => ['sometimes', 'required', 'string', 'max:60'],
            'home_gpx.maps_label' => ['sometimes', 'required', 'string', 'max:60'],
            'home_gpx.maps_url' => ['nullable', 'url', 'max:255'],
            'home_gpx.gpx' => [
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
                        $fail('Berkas GPX beranda tidak valid. Pastikan isinya rute dengan elemen <gpx>.');
                    }
                },
            ],
            'home_gpx.remove_gpx' => ['nullable', 'boolean'],

            'schedule_day' => ['nullable', 'array'],
            'schedule_day.*' => ['nullable', 'string', 'max:20'],
            'schedule_time' => ['nullable', 'array'],
            'schedule_time.*' => ['nullable', 'string', 'max:10'],
            'schedule_place' => ['nullable', 'array'],
            'schedule_place.*' => ['nullable', 'string', 'max:100'],
            'schedule_type' => ['nullable', 'array'],
            'schedule_type.*' => ['nullable', 'string', 'max:80'],

            'faq_question' => ['nullable', 'array'],
            'faq_question.*' => ['nullable', 'string', 'max:160'],
            'faq_answer' => ['nullable', 'array'],
            'faq_answer.*' => ['nullable', 'string', 'max:500'],

            'contact' => ['required', 'array'],
            'contact.email' => ['nullable', 'email', 'max:120'],
            'contact.whatsapp' => ['required', 'string', 'max:30'],
            'contact.instagram' => ['nullable', 'string', 'max:255'],
            'contact.youtube' => ['nullable', 'string', 'max:255'],
            'contact.x' => ['nullable', 'string', 'max:255'],
            'contact.tiktok' => ['nullable', 'string', 'max:255'],
            'contact.strava' => ['nullable', 'string', 'max:80'],
            'contact.address' => ['nullable', 'string', 'max:200'],
            'contact.maps_url' => ['nullable', 'url', 'max:255'],

            'theme' => ['nullable', 'array'],
            'theme.*' => ['required_with:theme', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'theme_light' => ['nullable', 'array'],
            'theme_light.*' => ['required_with:theme_light', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'brand.site_name.required' => 'Nama situs wajib diisi.',
            'brand.logo_size.integer' => 'Ukuran logo harus berupa angka persen.',
            'brand.logo_size.min' => 'Ukuran logo minimal '.SiteSettings::LOGO_SIZE_MIN.'%.',
            'brand.logo_size.max' => 'Ukuran logo maksimal '.SiteSettings::LOGO_SIZE_MAX.'%.',
            'hero.title.required' => 'Judul hero wajib diisi.',
            'hero.sentence.required' => 'Kalimat pembuka hero wajib diisi.',
            'hero.image_alt.required' => 'Teks alternatif foto hero wajib diisi.',
            'vision.title.required' => 'Judul visi wajib diisi.',
            'vision.body.required' => 'Isi visi wajib diisi.',
            'about.title.required' => 'Judul bagian tentang wajib diisi.',
            'about.body.required' => 'Isi bagian tentang wajib diisi.',
            'about.image_alt.required' => 'Teks alternatif foto tentang wajib diisi.',
            'hero.background.image' => 'Latar belakang hero harus berupa gambar JPG, PNG, atau WebP.',
            'hero.background.mimes' => 'Latar belakang hero harus berupa gambar JPG, PNG, atau WebP.',
            'home_gpx.gpx.file' => 'Berkas rute GPX beranda tidak bisa diunggah.',
            'home_gpx.gpx.extensions' => 'Berkas rute beranda harus berekstensi .gpx.',
            'home_gpx.gpx.max' => 'Ukuran berkas GPX beranda maksimal 5 MB.',
            'home_gpx.maps_url.url' => 'Tautan Google Maps harus diawali http:// atau https://.',
            'appearance.default_mode.in' => 'Mode bawaan situs harus gelap atau cerah.',
            'appearance.font.in' => 'Pilihan font situs tidak dikenal.',
            'appearance.silhouette_color.regex' => 'Warna siluet harus berformat heksadesimal 6 digit, contoh #c6b1ff.',
            'contact.whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'theme.array' => 'Format warna situs tidak valid.',
            'theme.*.required_with' => 'Semua warna situs wajib diisi.',
            'theme.*.string' => 'Kode warna harus berupa teks heksadesimal.',
            'theme.*.regex' => 'Kode warna harus berformat heksadesimal 6 digit, contoh #7954e5.',
            'theme_light.array' => 'Format warna mode cerah tidak valid.',
            'theme_light.*.required_with' => 'Semua warna mode cerah wajib diisi.',
            'theme_light.*.string' => 'Kode warna harus berupa teks heksadesimal.',
            'theme_light.*.regex' => 'Kode warna harus berformat heksadesimal 6 digit, contoh #FE118F.',
            '*.image' => 'Berkas harus berupa gambar JPG, PNG, atau WebP.',
            '*.max' => 'Ukuran berkas terlalu besar.',
            '*.url' => 'Alamat tautan harus diawali http:// atau https://.',
        ];
    }
}
