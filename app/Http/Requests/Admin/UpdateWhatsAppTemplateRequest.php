<?php

namespace App\Http\Requests\Admin;

use App\Models\WhatsAppTemplate;
use App\Services\WhatsApp\TemplateAdminHelper;
use App\Services\WhatsApp\TemplateValidator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateWhatsAppTemplateRequest extends FormRequest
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
        /** @var WhatsAppTemplate|null $template */
        $template = $this->route('template');

        return [
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('whatsapp_templates', 'name')
                    ->where('context_id', $template?->context_id)
                    ->ignore($template?->id),
            ],
            'body' => ['required', 'string', 'max:4000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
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
            /** @var WhatsAppTemplate|null $template */
            $template = $this->route('template');
            $body = (string) $this->input('body', '');

            if ($template === null || trim($body) === '') {
                return;
            }

            $context = $template->context;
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

            if ($template->is_active) {
                $helper = app(TemplateAdminHelper::class);
                if ($helper->orderCompatibilityWarning($context->context_key, $result->placeholders) !== null) {
                    $validator->errors()->add(
                        'body',
                        'Template ini sedang aktif untuk pesanan keranjang. Hapus data 1 menu dan gunakan "Daftar Menu Pesanan" serta "Total Harga Pesanan" agar pesanan multi-menu tetap berfungsi.',
                    );
                }
            }
        });
    }
}
