<?php

namespace App\Http\Requests\Admin;

use App\Services\WhatsApp\WhatsAppPhoneNormalizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateWhatsAppSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'phone_number' => ['required', 'string', 'max:32'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone_number.required' => 'Nomor WhatsApp Bisnis wajib diisi.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $raw = (string) $this->input('phone_number', '');
            if (trim($raw) === '') {
                return;
            }

            $normalized = app(WhatsAppPhoneNormalizer::class)->normalizeIndonesian($raw);

            if ($normalized === null) {
                $validator->errors()->add(
                    'phone_number',
                    'Format nomor WhatsApp Indonesia tidak valid. Masukkan nomor seluler Indonesia yang benar setelah +62 (contoh: 81234567890, 9–13 digit).',
                );
            }
        });
    }
}
