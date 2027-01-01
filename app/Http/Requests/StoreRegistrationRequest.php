<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'full_name' => trim((string) $this->input('full_name')),
            'email' => strtolower(trim((string) $this->input('email'))),
            'phone' => $this->normalizePhone((string) $this->input('phone')),
            'emergency_phone' => $this->normalizePhone((string) $this->input('emergency_phone')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'regex:/^08[1-9][0-9]{6,11}$/'],
            'gender' => ['required', 'in:Laki-laki,Perempuan'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'emergency_name' => ['required', 'string', 'min:3', 'max:100'],
            'emergency_phone' => ['required', 'regex:/^08[1-9][0-9]{6,11}$/'],
            'jersey_size' => ['required', 'in:S,M,L,XL,XXL,3XL'],
            'category' => ['required', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:500'],
            'terms' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'full_name.min' => 'Nama lengkap minimal 3 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email belum benar. Contoh: nama@email.com.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'phone.regex' => 'Nomor WhatsApp harus nomor Indonesia aktif, contoh 081234567890.',
            'emergency_name.required' => 'Nama kontak darurat wajib diisi.',
            'emergency_phone.required' => 'Nomor kontak darurat wajib diisi.',
            'emergency_phone.regex' => 'Nomor kontak darurat harus nomor Indonesia aktif, contoh 081234567890.',
            'gender.required' => 'Pilih gender: Laki-laki atau Perempuan.',
            'gender.in' => 'Pilih gender: Laki-laki atau Perempuan.',
            'jersey_size.required' => 'Pilih ukuran jersey.',
            'jersey_size.in' => 'Pilih ukuran jersey yang tersedia.',
            'category.required' => 'Pilih kategori lari.',
            'terms.accepted' => 'Centang persetujuan agar pendaftaran bisa diproses.',
            'birth_date.before' => 'Tanggal lahir harus sebelum hari ini.',
        ];
    }

    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/[^0-9+]/', '', $phone) ?? '';

        if (str_starts_with($digits, '+62')) {
            return '0'.substr($digits, 3);
        }

        if (str_starts_with($digits, '62')) {
            return '0'.substr($digits, 2);
        }

        return $digits;
    }
}
