<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class PreviewWhatsAppTemplateRequest extends FormRequest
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
            'context_id' => ['required', 'integer', 'exists:whatsapp_template_contexts,id'],
            'body' => ['required', 'string', 'max:4000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'context_id.required' => 'Pilih jenis pesan terlebih dahulu untuk melihat pratinjau.',
            'context_id.exists' => 'Jenis pesan yang dipilih tidak ditemukan.',
            'body.required' => 'Isi pesan masih kosong. Tulis pesan terlebih dahulu untuk melihat pratinjau.',
            'body.max' => 'Isi pesan maksimal 4000 karakter.',
        ];
    }
}
