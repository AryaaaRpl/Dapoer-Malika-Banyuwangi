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
        public string $label = '',
        public string $humanDescription = '',
        public string $example = '',
        public string $runtimeAvailability = '',
        public bool $singleProductOnly = false,
    ) {}

    /**
     * @return array{
     *     key: string,
     *     label: string,
     *     description: string,
     *     human_description: string,
     *     example: string,
     *     runtime_availability: string,
     *     single_product_only: bool,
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
            'label' => $this->label !== '' ? $this->label : $this->key,
            'description' => $this->description,
            'human_description' => $this->humanDescription !== '' ? $this->humanDescription : $this->description,
            'example' => $this->example,
            'runtime_availability' => $this->runtimeAvailability,
            'single_product_only' => $this->singleProductOnly,
            'value_type' => $this->valueType,
            'required' => $this->required,
            'trusted_source' => $this->trustedSource,
            'approval_status' => $this->approvalStatus,
        ];
    }
}
