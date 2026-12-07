<?php

namespace Database\Factories;

use App\Models\WhatsAppTemplateContext;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WhatsAppTemplateContext>
 */
class WhatsAppTemplateContextFactory extends Factory
{
    protected $model = WhatsAppTemplateContext::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'context_key' => 'ctx_' . fake()->unique()->lexify('????????'),
            'name' => ucfirst(fake()->words(2, true)),
        ];
    }
}
