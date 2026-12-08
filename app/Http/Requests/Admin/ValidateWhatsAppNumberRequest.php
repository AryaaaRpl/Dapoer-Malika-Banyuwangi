<?php

namespace App\Http\Requests\Admin;

use App\Services\WhatsApp\WhatsAppPhoneNormalizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ValidateWhatsAppNumberRequest extends FormRequest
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

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $raw = (string) $this->input('phone_number', '');
            $normalized = app(WhatsAppPhoneNormalizer::class)->normalize($raw);

            if ($normalized === null) {
                $validator->errors()->add(
                    'phone_number',
                    'Format nomor WhatsApp tidak valid. Gunakan format internasional E.164 tanpa awalan 0 (contoh: 628123456789, 8–15 digit).',
                );
            }
        });
    }
}
