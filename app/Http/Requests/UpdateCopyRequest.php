<?php

namespace App\Http\Requests;

use App\Support\SiteSettings;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCopyRequest extends FormRequest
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
        $rules = [];

        foreach (SiteSettings::copySchema() as $groupKey => $group) {
            foreach ($group['fields'] as $key => $definition) {
                $rules["copy.$groupKey.$key"] = ['nullable', 'string', 'max:'.$definition['max']];
            }
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'copy.*.*.string' => 'Teks harus berupa huruf atau kalimat.',
            'copy.*.*.max' => 'Teks terlalu panjang, maksimal :max karakter.',
        ];
    }
}
