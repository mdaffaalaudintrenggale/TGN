<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_admin === true;
    }

    protected function prepareForValidation(): void
    {
        $phone = trim((string) $this->input('phone'));

        $this->merge([
            'name' => trim((string) $this->input('name')),
            'email' => strtolower(trim((string) $this->input('email'))),
            'phone' => $phone !== '' ? $this->normalizePhone($phone) : null,
            'city' => trim((string) $this->input('city')) ?: null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $member = $this->route('member');
        $memberId = $member instanceof User ? $member->id : null;

        return [
            'name' => ['required', 'string', 'min:3', 'max:80'],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($memberId),
            ],
            'phone' => ['nullable', 'regex:/^08[1-9][0-9]{6,11}$/'],
            'city' => ['nullable', 'string', 'max:60'],
            'password' => $memberId
                ? ['nullable', 'string', 'min:8', 'confirmed']
                : ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama lengkap minimal 3 karakter.',
            'name.max' => 'Nama lengkap maksimal 80 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email belum benar. Contoh: nama@email.com.',
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'phone.regex' => 'Nomor WhatsApp harus nomor Indonesia aktif, contoh 081234567890.',
            'city.max' => 'Nama kota maksimal 60 karakter.',
            'password.required' => 'Kata sandi wajib diisi untuk anggota baru.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi belum sama.',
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
