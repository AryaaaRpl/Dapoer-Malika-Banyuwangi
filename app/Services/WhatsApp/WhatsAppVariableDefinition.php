<?php

namespace App\Services\WhatsApp;

/**
 * Immutable value object describing a single registered WhatsApp template variable.
 */
final readonly class WhatsAppVariableDefinition
{
    public function __construct(
        public string $key,
        public string $description,
        public string $valueType,
        public bool $required,
        public string $trustedSource,
        public string $approvalStatus,
    ) {}

    /**
     * @return array{
     *     key: string,
     *     description: string,
     *     value_type: string,
     *     required: bool,
     *     trusted_source: string,
     *     approval_status: string,
     * }
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'description' => $this->description,
            'value_type' => $this->valueType,
            'required' => $this->required,
            'trusted_source' => $this->trustedSource,
            'approval_status' => $this->approvalStatus,
        ];
    }
}
