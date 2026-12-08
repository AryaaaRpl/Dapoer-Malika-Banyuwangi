<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PreviewWhatsAppTemplateRequest;
use App\Http\Requests\Admin\StoreWhatsAppTemplateRequest;
use App\Http\Requests\Admin\UpdateWhatsAppTemplateRequest;
use App\Models\WhatsAppTemplate;
use App\Models\WhatsAppTemplateContext;
use App\Services\WhatsApp\TemplateAdminHelper;
use App\Services\WhatsApp\TemplateLifecycleService;
use App\Services\WhatsApp\TemplateRenderer;
use App\Services\WhatsApp\TemplateValidator;
use App\Services\WhatsApp\WhatsAppSettingsService;
use App\Services\WhatsApp\WhatsAppVariableDefinition;
use App\Services\WhatsApp\WhatsAppVariableRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class WhatsAppTemplateController extends Controller
{
    public function __construct(
        private readonly WhatsAppVariableRegistry $registry,
        private readonly TemplateLifecycleService $lifecycleService,
        private readonly TemplateValidator $validator,
        private readonly TemplateRenderer $renderer,
        private readonly TemplateAdminHelper $adminHelper,
        private readonly WhatsAppSettingsService $settingsService,
    ) {}

    public function index(): View
    {
        $contexts = WhatsAppTemplateContext::query()
            ->with(['templates' => fn ($query) => $query->orderByDesc('is_active')->orderBy('id')])
            ->orderBy('id')
            ->get();

        $variablesByContext = [];
        $variableCatalogByContext = [];
        $incompatibleTemplateIds = [];

        foreach ($contexts as $context) {
            $definitions = $this->registry->hasContext($context->context_key)
                ? $this->registry->forContext($context->context_key)
                : [];

            $variablesByContext[$context->context_key] = array_keys($definitions);
            $variableCatalogByContext[$context->context_key] = array_values(array_map(
                static fn (WhatsAppVariableDefinition $def): array => $def->toArray(),
                $definitions,
            ));

            foreach ($context->templates as $template) {
                if ($this->adminHelper->hasSingleProductOnlyOrderVariables($context->context_key, $template->body)) {
                    $incompatibleTemplateIds[] = $template->id;
                }
            }
        }

        return view('pages.admin.whatsapp-templates.index', [
            'contexts' => $contexts,
            'contextMetadata' => $this->registry->contextMetadata(),
            'variablesByContext' => $variablesByContext,
            'variableCatalogByContext' => $variableCatalogByContext,
            'incompatibleTemplateIds' => $incompatibleTemplateIds,
        ]);
    }

    public function create(): View
    {
        $contexts = WhatsAppTemplateContext::query()->orderBy('id')->get();
        $variablesByContext = [];
        $variableCatalogByContext = [];

        foreach ($contexts as $context) {
            $definitions = $this->registry->hasContext($context->context_key)
                ? $this->registry->forContext($context->context_key)
                : [];

            $variablesByContext[$context->context_key] = array_keys($definitions);
            $variableCatalogByContext[$context->context_key] = array_values(array_map(
                static fn (WhatsAppVariableDefinition $def): array => $def->toArray(),
                $definitions,
            ));
        }

        return view('pages.admin.whatsapp-templates.create', [
            'contexts' => $contexts,
            'contextMetadata' => $this->registry->contextMetadata(),
            'variablesByContext' => $variablesByContext,
            'variableCatalogByContext' => $variableCatalogByContext,
        ]);
    }

    public function store(StoreWhatsAppTemplateRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $contextId = (int) $validated['context_id'];
        $activateNow = $request->boolean('activate_now');

        try {
            /** @var array{template: WhatsAppTemplate, context_key: string, auto_activated: bool, auto_activation_skipped: bool} $created */
            $created = DB::transaction(function () use ($contextId, $validated): array {
                $context = WhatsAppTemplateContext::query()
                    ->whereKey($contextId)
                    ->lockForUpdate()
                    ->firstOrFail();

                $hasAnyTemplate = WhatsAppTemplate::query()
                    ->where('context_id', $context->id)
                    ->exists();

                $isCompatibleForAutoActivation = ! $this->adminHelper->hasSingleProductOnlyOrderVariables(
                    $context->context_key,
                    $validated['body'],
                );

                $autoActivate = ! $hasAnyTemplate && $isCompatibleForAutoActivation;
                $autoActivationSkipped = ! $hasAnyTemplate && ! $isCompatibleForAutoActivation;

                $template = WhatsAppTemplate::create([
                    'context_id' => $context->id,
                    'name' => $validated['name'],
                    'body' => $validated['body'],
                    'is_active' => $autoActivate,
                ]);

                return [
                    'template' => $template,
                    'context_key' => $context->context_key,
                    'auto_activated' => $autoActivate,
                    'auto_activation_skipped' => $autoActivationSkipped,
                ];
            });
        } catch (QueryException $exception) {
            if ($this->isDuplicateTemplateNameException($exception)) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'name' => 'Nama template ini sudah digunakan untuk jenis pesan yang sama. Gunakan nama lain.',
                    ]);
            }

            throw $exception;
        }

        $template = $created['template'];

        if ($created['auto_activation_skipped']) {
            return redirect()
                ->route('admin.whatsapp-templates.edit', $template)
                ->with('status', "Template \"{$template->name}\" disimpan sebagai draf, tetapi belum diaktifkan otomatis.")
                ->with('warning', 'Template pertama ini memakai data 1 menu saja sehingga tidak diaktifkan otomatis untuk keranjang multi-menu. Ubah ke "Daftar Menu Pesanan" dan "Total Harga Pesanan" lalu klik "Jadikan Template Aktif".');
        }

        if (! $created['auto_activated'] && $activateNow) {
            $activation = $this->lifecycleService->activate(
                contextKey: $created['context_key'],
                templateId: $template->id,
                allowPending: true,
                allowConditional: true,
            );

            if (! $activation->isSuccess) {
                $mapped = $this->adminHelper->mapLifecycleErrorsToIndonesian($activation->errors, $created['context_key']);
                return redirect()
                    ->route('admin.whatsapp-templates.edit', $template)
                    ->withErrors(['template' => $mapped[0] ?? 'Template disimpan, tetapi gagal diaktifkan.']);
            }

            return redirect()
                ->route('admin.whatsapp-templates.edit', $template)
                ->with('status', "Template \"{$template->name}\" berhasil disimpan dan diaktifkan.");
        }

        $statusMessage = $created['auto_activated']
            ? "Template \"{$template->name}\" berhasil disimpan dan langsung diaktifkan."
            : "Template \"{$template->name}\" berhasil disimpan sebagai draf.";

        return redirect()
            ->route('admin.whatsapp-templates.edit', $template)
            ->with('status', $statusMessage);
    }

    public function edit(WhatsAppTemplate $template): View
    {
        $template->load('context');
        $contextKey = $template->context?->context_key ?? '';
        $definitions = $this->registry->hasContext($contextKey)
            ? $this->registry->forContext($contextKey)
            : [];

        $variables = array_keys($definitions);
        $variableCatalog = array_values(array_map(
            static fn (WhatsAppVariableDefinition $def): array => $def->toArray(),
            $definitions,
        ));
        $contextMeta = $this->registry->contextMetadata()[$contextKey] ?? [
            'label' => $template->context?->name ?? $contextKey,
            'when_used' => $template->context?->description ?? '',
            'guidance' => '',
        ];

        return view('pages.admin.whatsapp-templates.edit', [
            'template' => $template,
            'variables' => $variables,
            'variableCatalog' => $variableCatalog,
            'contextMeta' => $contextMeta,
            'orderCompatibilityWarning' => $this->adminHelper->orderCompatibilityWarning(
                $contextKey,
                $this->adminHelper->extractPlaceholders($template->body),
            ),
        ]);
    }

    public function update(UpdateWhatsAppTemplateRequest $request, WhatsAppTemplate $template): RedirectResponse
    {
        $validated = $request->validated();

        $template->update([
            'name' => $validated['name'],
            'body' => $validated['body'],
        ]);

        return redirect()
            ->route('admin.whatsapp-templates.edit', $template)
            ->with('status', "Template \"{$template->name}\" berhasil diperbarui.");
    }

    public function activate(WhatsAppTemplate $template): RedirectResponse
    {
        $template->load('context');
        $contextKey = $template->context?->context_key ?? '';

        if ($this->adminHelper->hasSingleProductOnlyOrderVariables($contextKey, $template->body)) {
            return back()->withErrors([
                'template' => 'Template pesanan ini memakai data 1 menu saja sehingga tidak mendukung keranjang multi-menu. Edit template dan gunakan "Daftar Menu Pesanan" serta "Total Harga Pesanan" terlebih dahulu sebelum mengaktifkan.',
            ]);
        }

        $result = $this->lifecycleService->activate(
            contextKey: $contextKey,
            templateId: $template->id,
            allowPending: true,
            allowConditional: true,
        );

        if (! $result->isSuccess) {
            $mapped = $this->adminHelper->mapLifecycleErrorsToIndonesian($result->errors, $contextKey);
            return back()->withErrors(['template' => $mapped[0] ?? 'Gagal mengaktifkan template.']);
        }

        $contextLabel = $this->registry->contextMetadata()[$contextKey]['label'] ?? $contextKey;

        return back()->with('status', "Template \"{$template->name}\" sekarang aktif untuk {$contextLabel}.");
    }

    public function destroy(WhatsAppTemplate $template): RedirectResponse
    {
        $template->load('context');
        $contextKey = $template->context?->context_key ?? '';
        $name = $template->name;

        $result = $this->lifecycleService->delete($contextKey, $template->id);

        if (! $result->isSuccess) {
            $mapped = $this->adminHelper->mapLifecycleErrorsToIndonesian($result->errors, $contextKey);
            return back()->withErrors(['template' => $mapped[0] ?? 'Gagal menghapus template.']);
        }

        return redirect()
            ->route('admin.whatsapp-templates.index')
            ->with('status', "Template \"{$name}\" berhasil dihapus.");
    }

    public function preview(PreviewWhatsAppTemplateRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $context = WhatsAppTemplateContext::query()->findOrFail((int) $validated['context_id']);
        $contextKey = $context->context_key;
        $body = (string) $validated['body'];

        $validation = $this->validator->validate(
            context: $contextKey,
            body: $body,
            allowPending: true,
            allowConditional: true,
        );

        if (! $validation->isValid) {
            $mappedErrors = $this->adminHelper->mapValidationErrorsToIndonesian($validation->errors, $contextKey);

            if ($request->expectsJson()) {
                return response()->json(['errors' => ['body' => $mappedErrors]], 422);
            }

            return back()
                ->withInput()
                ->withErrors(['body' => $mappedErrors]);
        }

        [$sampleValues, $trustedSources] = $this->sampleRuntimeData($contextKey);
        $renderResult = $this->renderer->render(
            context: $contextKey,
            body: $body,
            validation: $validation,
            runtimeValues: $sampleValues,
            trustedSources: $trustedSources,
        );

        if (! $renderResult->isSuccess || $renderResult->renderedText === null) {
            $mappedErrors = $this->adminHelper->mapValidationErrorsToIndonesian($renderResult->errors, $contextKey);

            if ($request->expectsJson()) {
                return response()->json(['errors' => ['body' => $mappedErrors]], 422);
            }

            return back()
                ->withInput()
                ->withErrors(['body' => $mappedErrors]);
        }

        $warnings = $this->adminHelper->mapValidationWarningsToIndonesian($validation->warnings, $contextKey);
        $compatibilityWarning = $this->adminHelper->orderCompatibilityWarning($contextKey, $validation->placeholders);
        if ($compatibilityWarning !== null) {
            $warnings[] = $compatibilityWarning;
        }

        $metrics = $this->adminHelper->estimateUrlMetrics(
            $renderResult->renderedText,
            $this->settingsService->getNormalizedNumber(),
        );

        if ($metrics['url_exceeds_limit']) {
            $warnings[] = "Panjang tautan WhatsApp ({$metrics['url_length']} karakter) melebihi batas aman {$metrics['max_url_length']} karakter. Pertimbangkan untuk mempersingkat pesan agar tidak terpotong di beberapa perangkat.";
        }

        if ($request->expectsJson()) {
            return response()->json([
                'preview' => $renderResult->renderedText,
                'warnings' => $warnings,
                'length' => $metrics['char_count'],
                'char_count' => $metrics['char_count'],
                'url_length' => $metrics['url_length'],
                'max_url_length' => $metrics['max_url_length'],
                'url_exceeds_limit' => $metrics['url_exceeds_limit'],
            ]);
        }

        return back()
            ->withInput()
            ->with('preview_output', $renderResult->renderedText)
            ->with('preview_warnings', $warnings)
            ->with('preview_metrics', $metrics);
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<string, string>}
     */
    private function sampleRuntimeData(string $contextKey): array
    {
        $configuredName = trim((string) config('whatsapp.business_name', ''));
        $businessName = ($configuredName === '' || $configuredName === 'Laravel')
            ? 'Dapoer Malika Banyuwangi'
            : $configuredName;

        $values = [
            'business_name' => $businessName,
            'customer_name' => 'Ibu Sari (Contoh)',
        ];
        $trusted = [];

        if ($contextKey !== 'general_contact') {
            $values['product_name'] = 'Nasi Tempong Banyuwangi';
            $values['product_price'] = 'Rp 25.000';
            $values['quantity'] = 2;
            $trusted['product_name'] = 'database_product';
            $trusted['product_price'] = 'database_product';
        }

        if ($contextKey === 'order') {
            $values['order_items'] = "- Nasi Tempong Banyuwangi x 2 = Rp 50.000\n- Ayam Kesrut Khas Banyuwangi x 1 = Rp 32.000";
            $values['order_total'] = 'Rp 82.000';
            $trusted['order_items'] = 'server_computed';
            $trusted['order_total'] = 'server_computed';
        }

        return [$values, $trusted];
    }

    private function isDuplicateTemplateNameException(QueryException $exception): bool
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());
        if ($sqlState !== '23000') {
            return false;
        }

        $message = $exception->getMessage();

        return str_contains($message, 'uq_wa_templates_context_name')
            || str_contains($message, 'whatsapp_templates.context_id, whatsapp_templates.name');
    }
}
