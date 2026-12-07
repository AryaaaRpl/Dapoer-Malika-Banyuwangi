<?php

namespace App\Services\WhatsApp;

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

    public function __construct(
        private readonly WhatsAppVariableRegistry $registry,
        private readonly TemplateLifecycleService $lifecycleService,
        private readonly WhatsAppPhoneNormalizer $phoneNormalizer,
        private readonly WhatsAppProductProviderInterface $productProvider = new NullWhatsAppProductProvider(),
    ) {}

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

        $rawPhone = config('whatsapp.business_number');
        $normalizedPhone = $this->phoneNormalizer->normalize(is_string($rawPhone) ? $rawPhone : null);

        if ($normalizedPhone === null) {
            return new WhatsAppLinkResult(
                isSuccess: false,
                context: $context,
                errors: ['Official business WhatsApp number is not configured or has an invalid format.'],
            );
        }

        $runtimeValues = [
            'business_name' => (string) config('whatsapp.business_name', 'Dapoer Malika Banyuwangi'),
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

        $encodedMessage = rawurlencode($renderResult->renderedText);
        $url = "https://wa.me/{$normalizedPhone}?text={$encodedMessage}";

        return new WhatsAppLinkResult(
            isSuccess: true,
            context: $context,
            url: $url,
            plainText: $renderResult->renderedText,
            normalizedPhone: $normalizedPhone,
            metadata: [
                'encoded_length' => strlen($encodedMessage),
            ],
        );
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

        if ($product->priceIdr <= 0) {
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
            if ($quantity > intdiv(PHP_INT_MAX, $product->priceIdr)) {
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

    private function formatIdr(int $amount): string
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }
}
