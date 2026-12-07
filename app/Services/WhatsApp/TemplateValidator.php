<?php

namespace App\Services\WhatsApp;

/**
 * Deterministic, pure-domain validator for WhatsApp message templates (SRS FR-009, SEC-008, ADR-007).
 *
 * Uses `{{variable_name}}` placeholder syntax. Never executes PHP/Blade/eval,
 * never queries the database, and never treats pending/conditional variables as approved.
 */
final class TemplateValidator
{
    public const STATUS_APPROVED = 'approved';

    public function __construct(
        private readonly WhatsAppVariableRegistry $registry,
    ) {}

    public function validate(
        string $context,
        string $body,
        bool $allowPending = false,
        bool $allowConditional = false,
    ): TemplateValidationResult {
        $errors = [];
        $warnings = [];
        $placeholders = [];
        $approvedVariables = [];
        $pendingVariables = [];
        $conditionalVariables = [];

        if (trim($context) === '') {
            return new TemplateValidationResult(
                isValid: false,
                context: $context,
                errors: ['Template context cannot be empty.'],
                metadata: [
                    'allow_pending' => $allowPending,
                    'allow_conditional' => $allowConditional,
                ],
            );
        }

        if (! $this->registry->hasContext($context)) {
            return new TemplateValidationResult(
                isValid: false,
                context: $context,
                errors: ["Unknown WhatsApp template context [{$context}]."],
                metadata: [
                    'allow_pending' => $allowPending,
                    'allow_conditional' => $allowConditional,
                ],
            );
        }

        if (trim($body) === '') {
            return new TemplateValidationResult(
                isValid: false,
                context: $context,
                errors: ['Template body cannot be empty.'],
                metadata: [
                    'allow_pending' => $allowPending,
                    'allow_conditional' => $allowConditional,
                ],
            );
        }

        if (preg_match('/<\?(?:php|=)|\B@(?:php|endphp|if|endif|foreach|endforeach|while|endwhile|for|endfor)\b|\{!!|!!\}/i', $body) === 1) {
            $errors[] = 'Executable PHP or Blade expression syntax is prohibited in WhatsApp templates.';
        }

        preg_match_all('/\{\{(.*?)\}\}/s', $body, $matches);
        $rawTokens = $matches[1] ?? [];

        foreach ($rawTokens as $rawToken) {
            if (preg_match('/^[a-z][a-z0-9_]*$/', $rawToken) !== 1) {
                $errors[] = "Malformed or unsupported placeholder syntax [{{" . $rawToken . "}}].";
                continue;
            }

            if (! in_array($rawToken, $placeholders, true)) {
                $placeholders[] = $rawToken;
            }
        }

        $strippedBody = preg_replace('/\{\{.*?\}\}/s', '', $body) ?? '';
        if (str_contains($strippedBody, '{') || str_contains($strippedBody, '}')) {
            $errors[] = 'Malformed or unbalanced brace syntax detected; placeholders must use {{variable_name}}.';
        }

        foreach ($placeholders as $variableKey) {
            if (! $this->registry->has($context, $variableKey)) {
                $errors[] = "Variable [{{{$variableKey}}}] is not registered for context [{$context}].";
                continue;
            }

            $definition = $this->registry->get($context, $variableKey);
            $status = $definition->approvalStatus;

            if ($status === self::STATUS_APPROVED) {
                $approvedVariables[] = $variableKey;
                continue;
            }

            if ($status === WhatsAppVariableRegistry::STATUS_CONDITIONAL_OQ009_OQ011) {
                $conditionalVariables[] = $variableKey;
                if ($allowConditional) {
                    $warnings[] = "Variable [{{{$variableKey}}}] is conditional on unresolved decisions (OQ-009, OQ-011).";
                } else {
                    $errors[] = "Variable [{{{$variableKey}}}] is conditional on unresolved business decisions (OQ-009, OQ-011).";
                }
                continue;
            }

            // Default: treat any non-approved / pending status as pending
            $pendingVariables[] = $variableKey;
            if ($allowPending) {
                $warnings[] = "Variable [{{{$variableKey}}}] is pending Business Owner approval (OQ-011).";
            } else {
                $errors[] = "Variable [{{{$variableKey}}}] is pending Business Owner approval (OQ-011).";
            }
        }

        return new TemplateValidationResult(
            isValid: $errors === [],
            context: $context,
            placeholders: $placeholders,
            errors: $errors,
            warnings: $warnings,
            metadata: [
                'allow_pending' => $allowPending,
                'allow_conditional' => $allowConditional,
                'approved_variables' => $approvedVariables,
                'pending_variables' => $pendingVariables,
                'conditional_variables' => $conditionalVariables,
            ],
        );
    }
}
