<?php

namespace App\Services\WhatsApp;

/**
 * Deterministic, pure-domain plain-text renderer for validated WhatsApp templates
 * (SRS FR-005, FR-010, FR-012, BR-003, ADR-007).
 *
 * Uses single-pass `strtr()` literal substitution with `{{variable_name}}` syntax.
 * Never executes PHP/Blade/eval, never queries the database, and never trusts
 * browser-provided financial values.
 */
final class TemplateRenderer
{
    public function __construct(
        private readonly WhatsAppVariableRegistry $registry,
    ) {}

    /**
     * @param  array<string, mixed>  $runtimeValues
     * @param  array<string, string>  $trustedSources
     */
    public function render(
        string $context,
        string $body,
        TemplateValidationResult $validation,
        array $runtimeValues,
        array $trustedSources = [],
    ): TemplateRenderResult {
        $errors = [];

        if (! $validation->isValid) {
            return new TemplateRenderResult(
                isSuccess: false,
                context: $context,
                errors: ['Cannot render an invalid template validation result.'],
            );
        }

        if ($validation->context !== $context) {
            return new TemplateRenderResult(
                isSuccess: false,
                context: $context,
                errors: ["Template validation context [{$validation->context}] does not match render context [{$context}]."],
            );
        }

        if (! $this->registry->hasContext($context)) {
            return new TemplateRenderResult(
                isSuccess: false,
                context: $context,
                errors: ["Unknown WhatsApp template context [{$context}]."],
            );
        }

        if (trim($body) === '') {
            return new TemplateRenderResult(
                isSuccess: false,
                context: $context,
                errors: ['Template body cannot be empty.'],
            );
        }

        if (! $this->bodyMatchesValidatedPlaceholders($body, $validation->placeholders)) {
            return new TemplateRenderResult(
                isSuccess: false,
                context: $context,
                errors: ['Template body does not match validated placeholders.'],
            );
        }

        foreach ($runtimeValues as $key => $value) {
            if (! is_string($key) || ! $this->registry->has($context, $key)) {
                $keyLabel = is_string($key) ? $key : (string) $key;
                $errors[] = "Unknown runtime variable [{$keyLabel}] for context [{$context}].";
            }
        }

        $replacements = [];
        $allowPending = (bool) ($validation->metadata['allow_pending'] ?? false);
        $allowConditional = (bool) ($validation->metadata['allow_conditional'] ?? false);

        foreach ($validation->placeholders as $placeholder) {
            if (! $this->registry->has($context, $placeholder)) {
                $errors[] = "Variable [{$placeholder}] is not registered for context [{$context}].";
                continue;
            }

            $definition = $this->registry->get($context, $placeholder);

            if (! $this->isApprovalPermitted($definition->approvalStatus, $allowPending, $allowConditional)) {
                $errors[] = "Variable [{$placeholder}] has unpermitted approval status [{$definition->approvalStatus}].";
                continue;
            }

            if ($this->hasUntrustedSource($definition, $trustedSources)) {
                $errors[] = "Untrusted or missing trusted source for [{$placeholder}]; expected [{$definition->trustedSource}].";
                continue;
            }

            if (! array_key_exists($placeholder, $runtimeValues) || $runtimeValues[$placeholder] === null) {
                if ($definition->required) {
                    $errors[] = "Missing runtime value for placeholder [{{{$placeholder}}}].";
                    continue;
                }

                $replacements['{{' . $placeholder . '}}'] = '';
                continue;
            }

            $rawValue = $runtimeValues[$placeholder];
            $converted = $this->convertValue($definition, $rawValue);

            if ($converted === null) {
                $errors[] = "Invalid runtime value type for [{$placeholder}]; expected [{$definition->valueType}].";
                continue;
            }

            if (trim($converted) === '') {
                if ($definition->required) {
                    $errors[] = "Runtime value for placeholder [{{{$placeholder}}}] cannot be empty.";
                    continue;
                }

                $replacements['{{' . $placeholder . '}}'] = '';
                continue;
            }

            $replacements['{{' . $placeholder . '}}'] = $converted;
        }

        if ($errors !== []) {
            return new TemplateRenderResult(
                isSuccess: false,
                context: $context,
                errors: $errors,
            );
        }

        $normalizedBody = str_replace(["\r\n", "\r"], "\n", $body);
        $rendered = strtr($normalizedBody, $replacements);
        $rendered = preg_replace('/[ \t]+\n/', "\n", $rendered) ?? $rendered;
        $rendered = preg_replace('/\n{3,}/', "\n\n", $rendered) ?? $rendered;
        $rendered = trim($rendered);

        return new TemplateRenderResult(
            isSuccess: true,
            context: $context,
            renderedText: $rendered,
            metadata: [
                'placeholders_replaced' => $validation->placeholders,
            ],
        );
    }

    /**
     * @param  list<string>  $validatedPlaceholders
     */
    private function bodyMatchesValidatedPlaceholders(string $body, array $validatedPlaceholders): bool
    {
        preg_match_all('/\{\{(.*?)\}\}/s', $body, $matches);
        $found = [];

        foreach ($matches[1] ?? [] as $token) {
            if (preg_match('/^[a-z][a-z0-9_]*$/', $token) !== 1) {
                return false;
            }
            if (! in_array($token, $found, true)) {
                $found[] = $token;
            }
        }

        $stripped = preg_replace('/\{\{.*?\}\}/s', '', $body) ?? '';
        if (str_contains($stripped, '{') || str_contains($stripped, '}')) {
            return false;
        }

        return $found === $validatedPlaceholders;
    }

    private function isApprovalPermitted(string $status, bool $allowPending, bool $allowConditional): bool
    {
        return match ($status) {
            TemplateValidator::STATUS_APPROVED => true,
            WhatsAppVariableRegistry::STATUS_PENDING_OQ011 => $allowPending,
            WhatsAppVariableRegistry::STATUS_CONDITIONAL_OQ009_OQ011 => $allowConditional,
            default => false,
        };
    }

    /**
     * @param  array<string, string>  $trustedSources
     */
    private function hasUntrustedSource(WhatsAppVariableDefinition $definition, array $trustedSources): bool
    {
        $isFinancial = $definition->valueType === 'formatted_currency'
            || $definition->trustedSource === 'server_computed';

        if ($isFinancial) {
            return ($trustedSources[$definition->key] ?? null) !== $definition->trustedSource;
        }

        if (array_key_exists($definition->key, $trustedSources)) {
            return $trustedSources[$definition->key] !== $definition->trustedSource;
        }

        return false;
    }

    private function convertValue(WhatsAppVariableDefinition $definition, mixed $value): ?string
    {
        if ($definition->valueType === 'integer') {
            return is_int($value) ? (string) $value : null;
        }

        if (! is_string($value)) {
            return null;
        }

        return str_replace(["\r\n", "\r"], "\n", $value);
    }
}
