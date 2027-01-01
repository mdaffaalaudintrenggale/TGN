<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePaymentRequest extends FormRequest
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
            'qris_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_qris' => ['nullable', 'boolean'],
            'qris_merchant_name' => ['nullable', 'string', 'max:100'],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'bank_name' => ['nullable', 'array'],
            'bank_name.*' => ['nullable', 'string', 'max:60'],
            'bank_number' => ['nullable', 'array'],
            'bank_number.*' => ['nullable', 'string', 'max:60'],
            'bank_holder' => ['nullable', 'array'],
            'bank_holder.*' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'qris_image.image' => 'Gambar QRIS harus berupa gambar JPG, PNG, atau WebP.',
            'qris_image.mimes' => 'Gambar QRIS harus berupa gambar JPG, PNG, atau WebP.',
            'qris_image.max' => 'Ukuran gambar QRIS maksimal 5 MB.',
            'instructions.max' => 'Instruksi pembayaran maksimal 2000 karakter.',
        ];
    }
}
