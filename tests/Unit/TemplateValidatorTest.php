<?php

namespace Tests\Unit;

use App\Services\WhatsApp\TemplateValidationResult;
use App\Services\WhatsApp\TemplateValidator;
use App\Services\WhatsApp\WhatsAppVariableRegistry;
use PHPUnit\Framework\TestCase;

class TemplateValidatorTest extends TestCase
{
    private TemplateValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new TemplateValidator(new WhatsAppVariableRegistry());
    }

    public function test_plain_text_without_placeholders_is_valid(): void
    {
        $result = $this->validator->validate('general_contact', 'Halo Dapoer Malika, saya ingin bertanya.');

        $this->assertInstanceOf(TemplateValidationResult::class, $result);
        $this->assertTrue($result->isValid);
        $this->assertSame('general_contact', $result->context);
        $this->assertSame([], $result->placeholders);
        $this->assertSame([], $result->errors);
    }

    public function test_pending_variables_are_rejected_by_default_and_allowed_when_opted_in(): void
    {
        $strict = $this->validator->validate('general_contact', 'Halo {{business_name}}, saya {{customer_name}}.');
        $this->assertFalse($strict->isValid);
        $this->assertSame(['business_name', 'customer_name'], $strict->placeholders);
        $this->assertCount(2, $strict->errors);

        $permissive = $this->validator->validate(
            'general_contact',
            'Halo {{business_name}}, saya {{customer_name}}.',
            allowPending: true
        );
        $this->assertTrue($permissive->isValid);
        $this->assertSame(['business_name', 'customer_name'], $permissive->placeholders);
        $this->assertSame([], $permissive->errors);
        $this->assertCount(2, $permissive->warnings);
        $this->assertSame(['business_name', 'customer_name'], $permissive->metadata['pending_variables']);
    }

    public function test_conditional_variable_is_rejected_unless_explicitly_allowed(): void
    {
        $body = 'Pesanan {{business_name}}: {{order_items}} Total: {{order_total}}';

        $withPendingOnly = $this->validator->validate('order', $body, allowPending: true, allowConditional: false);
        $this->assertFalse($withPendingOnly->isValid);
        $this->assertSame(['order_items'], $withPendingOnly->metadata['conditional_variables']);
        $this->assertCount(1, $withPendingOnly->errors);

        $withBoth = $this->validator->validate('order', $body, allowPending: true, allowConditional: true);
        $this->assertTrue($withBoth->isValid);
        $this->assertSame([], $withBoth->errors);
    }

    public function test_duplicate_placeholders_are_deduplicated_deterministically(): void
    {
        $result = $this->validator->validate(
            'general_contact',
            'Halo {{business_name}}! Terima kasih {{business_name}}.',
            allowPending: true
        );

        $this->assertTrue($result->isValid);
        $this->assertSame(['business_name'], $result->placeholders);
    }

    public function test_unknown_and_empty_context_are_rejected(): void
    {
        $empty = $this->validator->validate('   ', 'Halo');
        $this->assertFalse($empty->isValid);
        $this->assertNotEmpty($empty->errors);

        $unknown = $this->validator->validate('non_existent', 'Halo');
        $this->assertFalse($unknown->isValid);
        $this->assertNotEmpty($unknown->errors);
    }

    public function test_empty_body_is_rejected(): void
    {
        $result = $this->validator->validate('general_contact', "  \n\t ");

        $this->assertFalse($result->isValid);
        $this->assertSame(['Template body cannot be empty.'], $result->errors);
    }

    public function test_unknown_variable_and_wrong_context_variable_are_rejected(): void
    {
        $unknownVar = $this->validator->validate('order', 'Halo {{unknown_var}}', allowPending: true);
        $this->assertFalse($unknownVar->isValid);
        $this->assertNotEmpty($unknownVar->errors);

        $wrongContext = $this->validator->validate('general_contact', 'Produk {{product_name}}', allowPending: true);
        $this->assertFalse($wrongContext->isValid);
        $this->assertNotEmpty($wrongContext->errors);
    }

    public function test_malformed_placeholders_and_expression_syntax_are_rejected(): void
    {
        $singleBrace = $this->validator->validate('general_contact', 'Halo {business_name}', allowPending: true);
        $this->assertFalse($singleBrace->isValid);

        $unclosed = $this->validator->validate('general_contact', 'Halo {{business_name', allowPending: true);
        $this->assertFalse($unclosed->isValid);

        $tripleBrace = $this->validator->validate('general_contact', 'Halo {{{business_name}}}', allowPending: true);
        $this->assertFalse($tripleBrace->isValid);

        $expression = $this->validator->validate('general_contact', "Halo {{ system('ls') }}", allowPending: true);
        $this->assertFalse($expression->isValid);

        $bladeRaw = $this->validator->validate('general_contact', 'Halo {!! $name !!}', allowPending: true);
        $this->assertFalse($bladeRaw->isValid);

        $phpTag = $this->validator->validate('general_contact', 'Halo <?php echo 1; ?>', allowPending: true);
        $this->assertFalse($phpTag->isValid);
    }
}
