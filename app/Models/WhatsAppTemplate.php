<?php

namespace App\Models;

use Database\Factories\WhatsAppTemplateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Note: `active_context_id` is a database-generated virtual column (read-only)
 * and is intentionally excluded from mass assignment.
 */
#[Fillable(['context_id', 'name', 'body', 'is_active'])]
class WhatsAppTemplate extends Model
{
    /** @use HasFactory<WhatsAppTemplateFactory> */
    use HasFactory;

    /**
     * Explicit table name to avoid Laravel's default `whats_app_templates` inflection.
     */
    protected $table = 'whatsapp_templates';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'context_id' => 'integer',
            'is_active' => 'boolean',
            'active_context_id' => 'integer',
        ];
    }

    /**
     * Owning context for this template.
     *
     * @return BelongsTo<WhatsAppTemplateContext, $this>
     */
    public function context(): BelongsTo
    {
        return $this->belongsTo(WhatsAppTemplateContext::class, 'context_id', 'id');
    }
}
