<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('whatsapp_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('context_id')
                ->constrained('whatsapp_template_contexts')
                ->restrictOnDelete();
            $table->string('name', 120);
            $table->text('body');
            $table->boolean('is_active')->default(false);
            $table->unsignedBigInteger('active_context_id')
                ->virtualAs('CASE WHEN is_active = 1 THEN context_id ELSE NULL END')
                ->nullable();
            $table->timestamps();

            $table->index('context_id', 'idx_wa_templates_context');
            $table->unique(['context_id', 'name'], 'uq_wa_templates_context_name');
            $table->unique('active_context_id', 'uq_wa_templates_active_context');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('whatsapp_templates');
    }
};
