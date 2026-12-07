<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WhatsAppTemplateContextSeeder extends Seeder
{
    /**
     * Seed the confirmed WhatsApp template contexts (SRS FR-006 / BR-002).
     */
    public function run(): void
    {
        $now = now();

        $contexts = [
            ['context_key' => 'order', 'name' => 'Order'],
            ['context_key' => 'product_inquiry', 'name' => 'Product Inquiry'],
            ['context_key' => 'availability_inquiry', 'name' => 'Availability Inquiry'],
            ['context_key' => 'general_contact', 'name' => 'General Contact'],
        ];

        $rows = array_map(static fn (array $context): array => [
            'context_key' => $context['context_key'],
            'name' => $context['name'],
            'created_at' => $now,
            'updated_at' => $now,
        ], $contexts);

        DB::table('whatsapp_template_contexts')->upsert(
            $rows,
            ['context_key'],
            ['name', 'updated_at']
        );
    }
}
