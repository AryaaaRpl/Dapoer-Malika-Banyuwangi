<?php

namespace Tests\Unit;

use App\Services\WhatsApp\TemplateRenderer;
use App\Services\WhatsApp\TemplateRenderResult;
use App\Services\WhatsApp\TemplateValidationResult;
use App\Services\WhatsApp\TemplateValidator;
use App\Services\WhatsApp\WhatsAppVariableRegistry;
use PHPUnit\Framework\TestCase;

class TemplateRendererTest extends TestCase
{
    private WhatsAppVariableRegistry $registry;
    private TemplateValidator $validator;
    private TemplateRenderer $renderer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->registry = new WhatsAppVariableRegistry();
        $this->validator = new TemplateValidator($this->registry);
        $this->renderer = new TemplateRenderer($this->registry);
    }

    public function test_renders_single_and_multiple_variables_with_unicode_emoji_and_newlines(): void
    {
        $body = "Halo {{business_name}} 🙏\r\nNama: {{customer_name}}\nTerima kasih {{business_name}}!";
        $validation = $this->validator->validate('general_contact', $body, allowPending: true);

        $result = $this->renderer->render(
            context: 'general_contact',
            body: $body,
            validation: $validation,
            runtimeValues: [
                'business_name' => 'Dapoer Malika Banyuwangi',
                'customer_name' => 'Siti',
            ],
        );

        $this->assertInstanceOf(TemplateRenderResult::class, $result);
        $this->assertTrue($result->isSuccess);
        $this->assertSame("Halo Dapoer Malika Banyuwangi 🙏\nNama: Siti\nTerima kasih Dapoer Malika Banyuwangi!", $result->renderedText);
        $this->assertSame([], $result->errors);

        // Deterministic repeated rendering
        $second = $this->renderer->render(
            context: 'general_contact',
            body: $body,
            validation: $validation,
            runtimeValues: [
                'business_name' => 'Dapoer Malika Banyuwangi',
                'customer_name' => 'Siti',
            ],
        );
        $this->assertSame($result->renderedText, $second->renderedText);
    }

    public function test_rejects_invalid_validation_result_and_context_mismatch(): void
    {
        $invalid = new TemplateValidationResult(isValid: false, context: 'general_contact', errors: ['Invalid']);
        $res1 = $this->renderer->render('general_contact', 'Halo', $invalid, []);
        $this->assertFalse($res1->isSuccess);
        $this->assertNull($res1->renderedText);

        $validOther = $this->validator->validate('general_contact', 'Halo');
        $res2 = $this->renderer->render('order', 'Halo', $validOther, []);
        $this->assertFalse($res2->isSuccess);
    }

    public function test_rejects_missing_required_values_unknown_runtime_keys_and_unsupported_types(): void
    {
        $body = 'Halo {{business_name}}, produk: {{product_name}}, qty: {{quantity}}';
        $validation = $this->validator->validate('product_inquiry', $body, allowPending: true);

        // Missing required variable (product_name) must fail
        $missingRequired = $this->renderer->render('product_inquiry', $body, $validation, ['business_name' => 'Dapoer Malika']);
        $this->assertFalse($missingRequired->isSuccess);

        // Empty required variable (business_name) must fail
        $emptyStr = $this->renderer->render('product_inquiry', $body, $validation, [
            'business_name' => '',
            'product_name' => 'Klepon',
            'quantity' => 2,
        ]);
        $this->assertFalse($emptyStr->isSuccess);

        $unknownKey = $this->renderer->render('product_inquiry', $body, $validation, [
            'business_name' => 'Dapoer Malika',
            'product_name' => 'Klepon',
            'quantity' => 2,
            'hacked_key' => 'x',
        ]);
        $this->assertFalse($unknownKey->isSuccess);

        $badType = $this->renderer->render('product_inquiry', $body, $validation, [
            'business_name' => ['array_not_allowed'],
            'product_name' => 'Klepon',
            'quantity' => '2',
        ]);
        $this->assertFalse($badType->isSuccess);
    }

    public function test_optional_variables_render_cleanly_when_missing_null_or_empty(): void
    {
        $body = "Halo {{business_name}}\nNama: {{customer_name}}\nQty: {{quantity}}";
        $validation = $this->validator->validate('product_inquiry', $body, allowPending: true);

        $missingOptional = $this->renderer->render('product_inquiry', $body, $validation, [
            'business_name' => 'Dapoer Malika',
        ]);
        $this->assertTrue($missingOptional->isSuccess);
        $this->assertSame("Halo Dapoer Malika\nNama:\nQty:", $missingOptional->renderedText);
        $this->assertStringNotContainsString('{{customer_name}}', $missingOptional->renderedText ?? '');
        $this->assertStringNotContainsString('{{quantity}}', $missingOptional->renderedText ?? '');

        $nullAndEmpty = $this->renderer->render('product_inquiry', $body, $validation, [
            'business_name' => 'Dapoer Malika',
            'customer_name' => null,
            'quantity' => null,
        ]);
        $this->assertTrue($nullAndEmpty->isSuccess);
        $this->assertSame("Halo Dapoer Malika\nNama:\nQty:", $nullAndEmpty->renderedText);
    }

    public function test_enforces_trusted_source_for_financial_values(): void
    {
        $body = 'Total {{order_total}}';
        $validation = $this->validator->validate('order', $body, allowPending: true);

        $missingSource = $this->renderer->render('order', $body, $validation, ['order_total' => 'Rp 50.000']);
        $this->assertFalse($missingSource->isSuccess);

        $browserSource = $this->renderer->render(
            'order',
            $body,
            $validation,
            ['order_total' => 'Rp 1'],
            ['order_total' => 'browser_input']
        );
        $this->assertFalse($browserSource->isSuccess);

        $trusted = $this->renderer->render(
            'order',
            $body,
            $validation,
            ['order_total' => 'Rp 50.000'],
            ['order_total' => 'server_computed']
        );
        $this->assertTrue($trusted->isSuccess);
        $this->assertSame('Total Rp 50.000', $trusted->renderedText);
    }

    public function test_prevents_double_interpolation_and_verifies_result_immutability(): void
    {
        $body = 'Nama: {{customer_name}}, Bisnis: {{business_name}}';
        $validation = $this->validator->validate('general_contact', $body, allowPending: true);

        $result = $this->renderer->render(
            'general_contact',
            $body,
            $validation,
            [
                'customer_name' => '{{business_name}}',
                'business_name' => 'Dapoer Malika',
            ]
        );

        $this->assertTrue($result->isSuccess);
        $this->assertSame('Nama: {{business_name}}, Bisnis: Dapoer Malika', $result->renderedText);

        $reflection = new \ReflectionClass($result);
        $this->assertTrue($reflection->isReadOnly());
    }

    public function test_rejects_forged_pending_validation_or_unvalidated_body_bypass(): void
    {
        $forged = new TemplateValidationResult(
            isValid: true,
            context: 'general_contact',
            placeholders: ['business_name'],
            metadata: ['allow_pending' => false],
        );

        $res1 = $this->renderer->render('general_contact', 'Halo {{business_name}}', $forged, ['business_name' => 'DM']);
        $this->assertFalse($res1->isSuccess);

        $plainValidation = $this->validator->validate('general_contact', 'Halo');
        $res2 = $this->renderer->render('general_contact', 'Halo {{business_name}}', $plainValidation, ['business_name' => 'DM']);
        $this->assertFalse($res2->isSuccess);
    }
}
