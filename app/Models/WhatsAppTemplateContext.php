<?php

namespace App\Models;

use Database\Factories\WhatsAppTemplateContextFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['context_key', 'name'])]
class WhatsAppTemplateContext extends Model
{
    /** @use HasFactory<WhatsAppTemplateContextFactory> */
    use HasFactory;

    /**
     * Explicit table name to avoid Laravel's default `whats_app_template_contexts` inflection.
     */
    protected $table = 'whatsapp_template_contexts';

    /**
     * Templates belonging to this context.
     *
     * @return HasMany<WhatsAppTemplate, $this>
     */
    public function templates(): HasMany
    {
        return $this->hasMany(WhatsAppTemplate::class, 'context_id', 'id');
    }
}
