<?php

namespace Database\Factories;

use App\Models\WhatsAppTemplate;
use App\Models\WhatsAppTemplateContext;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WhatsAppTemplate>
 */
class WhatsAppTemplateFactory extends Factory
{
    protected $model = WhatsAppTemplate::class;

    /**
     * Define the model's default state (inactive by default to avoid active_context_id collisions).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'context_id' => WhatsAppTemplateContext::factory(),
            'name' => ucfirst(fake()->unique()->words(3, true)),
            'body' => 'Halo {business_name}, saya ingin informasi lebih lanjut.',
            'is_active' => false,
        ];
    }

    /**
     * Mark the template as active for its context.
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => true,
        ]);
    }
}
