<?php

namespace Tests\Unit;

use App\Services\WhatsApp\WhatsAppVariableDefinition;
use App\Services\WhatsApp\WhatsAppVariableRegistry;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class WhatsAppVariableRegistryTest extends TestCase
{
    public function test_it_exposes_all_four_confirmed_contexts(): void
    {
        $registry = new WhatsAppVariableRegistry();

        $this->assertSame(
            ['order', 'product_inquiry', 'availability_inquiry', 'general_contact'],
            $registry->contexts()
        );

        foreach (['order', 'product_inquiry', 'availability_inquiry', 'general_contact'] as $context) {
            $this->assertTrue($registry->hasContext($context));
        }

        $this->assertFalse($registry->hasContext('unknown_context'));
    }

    public function test_it_returns_expected_variables_for_each_context(): void
    {
        $registry = new WhatsAppVariableRegistry();

        $this->assertSame(
            ['business_name', 'customer_name', 'product_name', 'product_price', 'quantity', 'order_items', 'order_total'],
            array_keys($registry->forContext('order'))
        );

        $this->assertSame(
            ['business_name', 'customer_name', 'product_name', 'product_price', 'quantity'],
            array_keys($registry->forContext('product_inquiry'))
        );

        $this->assertSame(
            ['business_name', 'customer_name', 'product_name', 'product_price', 'quantity'],
            array_keys($registry->forContext('availability_inquiry'))
        );

        $this->assertSame(
            ['business_name', 'customer_name'],
            array_keys($registry->forContext('general_contact'))
        );
    }

    public function test_it_distinguishes_known_unknown_and_wrong_context_variables(): void
    {
        $registry = new WhatsAppVariableRegistry();

        $this->assertTrue($registry->has('order', 'order_total'));
        $this->assertFalse($registry->has('order', 'non_existent_var'));
        $this->assertFalse($registry->has('general_contact', 'order_total'));
        $this->assertFalse($registry->has('general_contact', 'product_price'));
        $this->assertFalse($registry->has('product_inquiry', 'order_total'));
        $this->assertFalse($registry->has('unknown_context', 'business_name'));
    }

    public function test_it_retrieves_specific_variable_definition_with_trusted_source_and_pending_status(): void
    {
        $registry = new WhatsAppVariableRegistry();

        $orderTotal = $registry->get('order', 'order_total');

        $this->assertInstanceOf(WhatsAppVariableDefinition::class, $orderTotal);
        $this->assertSame('order_total', $orderTotal->key);
        $this->assertSame('formatted_currency', $orderTotal->valueType);
        $this->assertTrue($orderTotal->required);
        $this->assertSame('server_computed', $orderTotal->trustedSource);
        $this->assertSame(WhatsAppVariableRegistry::STATUS_PENDING_OQ011, $orderTotal->approvalStatus);

        $orderItems = $registry->get('order', 'order_items');
        $this->assertSame(WhatsAppVariableRegistry::STATUS_CONDITIONAL_OQ009_OQ011, $orderItems->approvalStatus);
    }

    public function test_it_throws_on_unknown_context_or_unregistered_variable(): void
    {
        $registry = new WhatsAppVariableRegistry();

        $this->expectException(InvalidArgumentException::class);
        $registry->forContext('invalid_context');
    }

    public function test_get_throws_on_wrong_context_variable(): void
    {
        $registry = new WhatsAppVariableRegistry();

        $this->expectException(InvalidArgumentException::class);
        $registry->get('general_contact', 'product_name');
    }

    public function test_registry_and_definitions_are_protected_against_external_mutation(): void
    {
        $registry = new WhatsAppVariableRegistry();

        $copy = $registry->forContext('general_contact');
        unset($copy['business_name']);

        $allCopy = $registry->all();
        $allCopy['general_contact'] = [];

        $this->assertTrue($registry->has('general_contact', 'business_name'));
        $this->assertCount(2, $registry->forContext('general_contact'));

        $definition = $registry->get('general_contact', 'business_name');
        $reflection = new \ReflectionClass($definition);
        $this->assertTrue($reflection->isReadOnly());
    }

    public function test_it_provides_indonesian_ux_metadata_and_single_product_only_flags(): void
    {
        $registry = new WhatsAppVariableRegistry();

        $meta = $registry->contextMetadata();
        $this->assertSame(['order', 'product_inquiry', 'availability_inquiry', 'general_contact'], array_keys($meta));
        $this->assertSame('Pesanan Pelanggan', $meta['order']['label']);

        $this->assertSame(['product_name', 'product_price', 'quantity'], $registry->singleProductOnlyKeysForOrder());

        $orderItems = $registry->get('order', 'order_items')->toArray();
        $this->assertSame('Daftar Menu Pesanan', $orderItems['label']);
        $this->assertFalse($orderItems['single_product_only']);
        $this->assertFalse($orderItems['required']);
        $this->assertSame('Selalu tersedia pada checkout keranjang (1 atau banyak menu)', $orderItems['runtime_availability']);
        $this->assertTrue($registry->get('order', 'order_total')->required);

        $singleMenu = $registry->get('order', 'product_name')->toArray();
        $this->assertTrue($singleMenu['single_product_only']);
    }
}
