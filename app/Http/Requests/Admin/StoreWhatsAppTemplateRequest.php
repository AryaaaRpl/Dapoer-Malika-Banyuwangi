<?php

namespace App\Http\Requests\Admin;

use App\Models\WhatsAppTemplateContext;
use App\Services\WhatsApp\TemplateAdminHelper;
use App\Services\WhatsApp\TemplateValidator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreWhatsAppTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $contextId = $this->integer('context_id');

        return [
            'context_id' => ['required', 'integer', 'exists:whatsapp_template_contexts,id'],
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('whatsapp_templates', 'name')->where('context_id', $contextId),
            ],
            'body' => ['required', 'string', 'max:4000'],
            'activate_now' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'context_id.required' => 'Pilih jenis pesan terlebih dahulu.',
            'context_id.exists' => 'Jenis pesan yang dipilih tidak ditemukan.',
            'name.required' => 'Nama template wajib diisi agar mudah dikenali.',
            'name.max' => 'Nama template maksimal 120 karakter.',
            'name.unique' => 'Nama template ini sudah digunakan untuk jenis pesan yang sama. Gunakan nama lain.',
            'body.required' => 'Isi pesan WhatsApp wajib diisi.',
            'body.max' => 'Isi pesan maksimal 4000 karakter.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $contextId = $this->integer('context_id');
            $body = (string) $this->input('body', '');

            if ($contextId <= 0 || trim($body) === '') {
                return;
            }

            $context = WhatsAppTemplateContext::query()->find($contextId);
            if ($context === null) {
                return;
            }

            $result = app(TemplateValidator::class)->validate(
                context: $context->context_key,
                body: $body,
                allowPending: true,
                allowConditional: true,
            );

            if (! $result->isValid) {
                $helper = app(TemplateAdminHelper::class);
                foreach ($helper->mapValidationErrorsToIndonesian($result->errors, $context->context_key) as $error) {
                    $validator->errors()->add('body', $error);
                }
                return;
            }

            if ($this->boolean('activate_now')) {
                $helper = app(TemplateAdminHelper::class);
                $warning = $helper->orderCompatibilityWarning($context->context_key, $result->placeholders);
                if ($warning !== null) {
                    $validator->errors()->add(
                        'body',
                        'Template pesanan yang langsung diaktifkan tidak boleh memakai data 1 menu saja karena keranjang pelanggan bisa berisi beberapa menu sekaligus. Gunakan "Daftar Menu Pesanan" dan "Total Harga Pesanan", atau simpan sebagai draf terlebih dahulu.',
                    );
                }
            }
        });
    }
}
