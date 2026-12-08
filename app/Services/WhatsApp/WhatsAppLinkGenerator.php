<?php

namespace App\Services\WhatsApp;

use App\Services\Cart\CartSummary;

/**
 * Generates WhatsApp Click-to-Chat URLs from server-configured phone numbers,
 * active validated templates, and server-derived runtime data (SRS FR-005, FR-012,
 * FR-018, BR-003, ADR-006, ADR-007).
 *
 * Never sends WhatsApp messages, never stores orders, and never accepts financial
 * values or target phone numbers from browser input.
 */
final class WhatsAppLinkGenerator
{
    private const MAX_CUSTOMER_NAME_LENGTH = 100;

    private readonly WhatsAppSettingsService $settingsService;

    public function __construct(
        private readonly WhatsAppVariableRegistry $registry,
        private readonly TemplateLifecycleService $lifecycleService,
        private readonly WhatsAppPhoneNormalizer $phoneNormalizer,
        private readonly WhatsAppProductProviderInterface $productProvider = new NullWhatsAppProductProvider(),
        private readonly ?TemplateValidator $validator = null,
        ?WhatsAppSettingsService $settingsService = null,
    ) {
        $this->settingsService = $settingsService ?? new WhatsAppSettingsService($phoneNormalizer);
    }

    public function generate(
        string $context,
        WhatsAppCustomerInput $input = new WhatsAppCustomerInput(),
        bool $allowPending = false,
        bool $allowConditional = false,
    ): WhatsAppLinkResult {
        if (! $this->registry->hasContext($context)) {
            return new WhatsAppLinkResult(
                isSuccess: false,
                context: $context,
                errors: ["Unknown WhatsApp template context [{$context}]."],
            );
        }

        $rawPhone = $this->settingsService->getConfiguredRawNumber();
        $normalizedPhone = $this->phoneNormalizer->normalize($rawPhone);

        if ($normalizedPhone === null) {
            return new WhatsAppLinkResult(
                isSuccess: false,
                context: $context,
                errors: ['Official business WhatsApp number is not configured or has an invalid format.'],
            );
        }

        $runtimeValues = [
            'business_name' => $this->resolveBusinessName(),
        ];
        $trustedSources = [];

        if ($input->customerName !== null) {
            $sanitizedName = $this->sanitizeCustomerName($input->customerName);
            if ($sanitizedName === null) {
                return new WhatsAppLinkResult(
                    isSuccess: false,
                    context: $context,
                    errors: ['Customer name exceeds maximum allowed length of ' . self::MAX_CUSTOMER_NAME_LENGTH . ' characters.'],
                );
            }

            if ($sanitizedName !== '') {
                $runtimeValues['customer_name'] = $sanitizedName;
            }
        }

        if ($context !== 'general_contact') {
            $productResolution = $this->resolveProductRuntimeData($context, $input, $runtimeValues, $trustedSources);
            if ($productResolution !== null) {
                return $productResolution;
            }
        }

        $renderResult = $this->lifecycleService->renderActive(
            contextKey: $context,
            runtimeValues: $runtimeValues,
            trustedSources: $trustedSources,
            allowPending: $allowPending,
            allowConditional: $allowConditional,
        );

        if (! $renderResult->isSuccess || $renderResult->renderedText === null) {
            return new WhatsAppLinkResult(
                isSuccess: false,
                context: $context,
                normalizedPhone: $normalizedPhone,
                errors: $renderResult->errors,
            );
        }

        return $this->buildValidatedUrlResult(
            context: $context,
            normalizedPhone: $normalizedPhone,
            renderedText: $renderResult->renderedText,
        );
    }

    /**
     * Generate a multi-product WhatsApp Click-to-Chat URL from a server-revalidated CartSummary.
     */
    public function generateForCart(
        CartSummary $summary,
        ?string $customerName = null,
        bool $allowPending = true,
        bool $allowConditional = true,
    ): WhatsAppLinkResult {
        $context = 'order';
        $rawPhone = $this->settingsService->getConfiguredRawNumber();
        $normalizedPhone = $this->phoneNormalizer->normalize($rawPhone);

        if ($normalizedPhone === null) {
            return new WhatsAppLinkResult(
                isSuccess: false,
                context: $context,
                errors: ['Nomor WhatsApp resmi toko belum dikonfigurasi atau formatnya tidak valid.'],
            );
        }

        if ($summary->hasStaleItems()) {
            return new WhatsAppLinkResult(
                isSuccess: false,
                context: $context,
                normalizedPhone: $normalizedPhone,
                errors: ['Beberapa produk di keranjang tidak lagi tersedia. Hapus item yang tidak tersedia sebelum checkout.'],
            );
        }

        if ($summary->eligibleItems === []) {
            return new WhatsAppLinkResult(
                isSuccess: false,
                context: $context,
                normalizedPhone: $normalizedPhone,
                errors: ['Keranjang belanja masih kosong.'],
            );
        }

        $runtimeValues = [
            'business_name' => $this->resolveBusinessName(),
        ];

        if ($customerName !== null) {
            $sanitizedName = $this->sanitizeCustomerName($customerName);
            if ($sanitizedName === null) {
                return new WhatsAppLinkResult(
                    isSuccess: false,
                    context: $context,
                    normalizedPhone: $normalizedPhone,
                    errors: ['Nama pemesan melebihi batas maksimal ' . self::MAX_CUSTOMER_NAME_LENGTH . ' karakter.'],
                );
            }

            if ($sanitizedName !== '') {
                $runtimeValues['customer_name'] = $sanitizedName;
            }
        }

        $itemLines = [];
        foreach ($summary->eligibleItems as $item) {
            $itemLines[] = sprintf(
                '- %dx %s (%s) = %s',
                $item->quantity,
                $item->name,
                $item->unitPriceFormatted(),
                $item->lineTotalFormatted(),
            );
        }

        $firstItem = $summary->eligibleItems[0];
        $itemCount = count($summary->eligibleItems);

        if ($itemCount > 1) {
            $activeResult = $this->lifecycleService->getActive($context);
            if (! $activeResult->isSuccess || $activeResult->template === null) {
                return new WhatsAppLinkResult(
                    isSuccess: false,
                    context: $context,
                    normalizedPhone: $normalizedPhone,
                    errors: $activeResult->errors,
                );
            }

            $validation = $this->resolveValidator()->validate(
                context: $context,
                body: $activeResult->template->body,
                allowPending: $allowPending,
                allowConditional: $allowConditional,
            );

            if (! $validation->isValid) {
                return new WhatsAppLinkResult(
                    isSuccess: false,
                    context: $context,
                    normalizedPhone: $normalizedPhone,
                    errors: $validation->errors,
                );
            }

            if (! in_array('order_items', $validation->placeholders, true)) {
                return new WhatsAppLinkResult(
                    isSuccess: false,
                    context: $context,
                    normalizedPhone: $normalizedPhone,
                    errors: ['Template pesan WhatsApp aktif belum mendukung pesanan multi-produk ({{order_items}}). Kurangi keranjang menjadi satu jenis menu atau perbarui template order.'],
                );
            }

            $singleProductOnly = array_values(array_intersect(
                $validation->placeholders,
                ['product_name', 'product_price', 'quantity'],
            ));
            if ($singleProductOnly !== []) {
                return new WhatsAppLinkResult(
                    isSuccess: false,
                    context: $context,
                    normalizedPhone: $normalizedPhone,
                    errors: ['Template pesan WhatsApp aktif menggunakan variabel produk tunggal yang tidak berlaku untuk keranjang multi-produk. Gunakan {{order_items}} dan {{order_total}} pada template order.'],
                );
            }
        }

        $runtimeValues['order_items'] = implode("\n", $itemLines);
        $runtimeValues['order_total'] = $summary->subtotalFormatted();

        $trustedSources = [
            'order_items' => 'server_computed',
            'order_total' => 'server_computed',
        ];

        if ($itemCount === 1) {
            $runtimeValues['product_name'] = $firstItem->name;
            $runtimeValues['product_price'] = $firstItem->unitPriceFormatted();
            $runtimeValues['quantity'] = $firstItem->quantity;
            $trustedSources['product_name'] = 'database_product';
            $trustedSources['product_price'] = 'database_product';
        }

        $renderResult = $this->lifecycleService->renderActive(
            contextKey: $context,
            runtimeValues: $runtimeValues,
            trustedSources: $trustedSources,
            allowPending: $allowPending,
            allowConditional: $allowConditional,
        );

        if (! $renderResult->isSuccess || $renderResult->renderedText === null) {
            return new WhatsAppLinkResult(
                isSuccess: false,
                context: $context,
                normalizedPhone: $normalizedPhone,
                errors: $renderResult->errors,
            );
        }

        return $this->buildValidatedUrlResult(
            context: $context,
            normalizedPhone: $normalizedPhone,
            renderedText: $renderResult->renderedText,
            extraMetadata: [
                'item_count' => $itemCount,
                'total_quantity' => $summary->totalQuantity,
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $extraMetadata
     */
    private function buildValidatedUrlResult(
        string $context,
        string $normalizedPhone,
        string $renderedText,
        array $extraMetadata = [],
    ): WhatsAppLinkResult {
        if (trim($renderedText) === '') {
            return new WhatsAppLinkResult(
                isSuccess: false,
                context: $context,
                normalizedPhone: $normalizedPhone,
                errors: ['Pesan WhatsApp tidak dapat dibuat karena hasil pesan kosong.'],
                metadata: $extraMetadata,
            );
        }

        $encodedMessage = rawurlencode($renderedText);
        $url = "https://wa.me/{$normalizedPhone}?text={$encodedMessage}";
        $urlLength = strlen($url);
        $encodedLength = strlen($encodedMessage);
        $maxUrlLength = (int) config('whatsapp.max_url_length', 2048);

        if ($maxUrlLength > 0 && $urlLength > $maxUrlLength) {
            return new WhatsAppLinkResult(
                isSuccess: false,
                context: $context,
                normalizedPhone: $normalizedPhone,
                errors: ["Panjang tautan WhatsApp ({$urlLength} karakter) melebihi batas maksimal aplikasi ({$maxUrlLength} karakter). Kurangi jumlah item atau persingkat pesan."],
                metadata: array_merge([
                    'encoded_length' => $encodedLength,
                    'url_length' => $urlLength,
                    'max_url_length' => $maxUrlLength,
                ], $extraMetadata),
            );
        }

        return new WhatsAppLinkResult(
            isSuccess: true,
            context: $context,
            url: $url,
            plainText: $renderedText,
            normalizedPhone: $normalizedPhone,
            metadata: array_merge([
                'encoded_length' => $encodedLength,
                'url_length' => $urlLength,
            ], $extraMetadata),
        );
    }

    private function resolveValidator(): TemplateValidator
    {
        return $this->validator ?? new TemplateValidator($this->registry);
    }

    /**
     * @param  array<string, mixed>  $runtimeValues
     * @param  array<string, string>  $trustedSources
     */
    private function resolveProductRuntimeData(
        string $context,
        WhatsAppCustomerInput $input,
        array &$runtimeValues,
        array &$trustedSources,
    ): ?WhatsAppLinkResult {
        if ($input->productId === null || $input->productId < 1) {
            return new WhatsAppLinkResult(
                isSuccess: false,
                context: $context,
                errors: ["A valid product ID is required for context [{$context}]."],
            );
        }

        if ($context === 'order' && ($input->quantity === null || $input->quantity < 1)) {
            return new WhatsAppLinkResult(
                isSuccess: false,
                context: $context,
                errors: ['Order quantity must be a positive integer (>= 1).'],
            );
        }

        if ($input->quantity !== null && $input->quantity < 1) {
            return new WhatsAppLinkResult(
                isSuccess: false,
                context: $context,
                errors: ['Quantity must be a positive integer (>= 1).'],
            );
        }

        $product = $this->productProvider->findPublishedById($input->productId);

        if ($product === null || ! $product->isPublished) {
            return new WhatsAppLinkResult(
                isSuccess: false,
                context: $context,
                errors: ["Product [{$input->productId}] was not found or is not published."],
            );
        }

        if ($context === 'order' && ! $product->isAvailable) {
            return new WhatsAppLinkResult(
                isSuccess: false,
                context: $context,
                errors: ["Product [{$product->id}] is currently unavailable for direct ordering."],
            );
        }

        if ($product->priceIdr < 0) {
            return new WhatsAppLinkResult(
                isSuccess: false,
                context: $context,
                errors: ["Product [{$product->id}] has an invalid price."],
            );
        }

        $runtimeValues['product_name'] = $product->name;
        $runtimeValues['product_price'] = $this->formatIdr($product->priceIdr);
        $trustedSources['product_name'] = 'database_product';
        $trustedSources['product_price'] = 'database_product';

        if ($input->quantity !== null) {
            $runtimeValues['quantity'] = $input->quantity;
        }

        if ($context === 'order') {
            $quantity = (int) $input->quantity;
            if ($product->priceIdr > 0 && $quantity > intdiv(PHP_INT_MAX, $product->priceIdr)) {
                return new WhatsAppLinkResult(
                    isSuccess: false,
                    context: $context,
                    errors: ['Order total calculation exceeds maximum supported integer range.'],
                );
            }

            // Strictly server-computed from authoritative DB unit price (SRS BR-003).
            $totalIdr = $product->priceIdr * $quantity;
            $runtimeValues['order_total'] = $this->formatIdr($totalIdr);
            $trustedSources['order_total'] = 'server_computed';
        }

        return null;
    }

    private function sanitizeCustomerName(string $rawName): ?string
    {
        $cleaned = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $rawName) ?? '';
        $trimmed = trim(preg_replace('/\s+/u', ' ', $cleaned) ?? '');

        if (mb_strlen($trimmed) > self::MAX_CUSTOMER_NAME_LENGTH) {
            return null;
        }

        return $trimmed;
    }

    private function resolveBusinessName(): string
    {
        $configuredName = trim((string) config('whatsapp.business_name', ''));

        return ($configuredName === '' || $configuredName === 'Laravel')
            ? 'Dapoer Malika Banyuwangi'
            : $configuredName;
    }

    private function formatIdr(int $amount): string
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }
}
