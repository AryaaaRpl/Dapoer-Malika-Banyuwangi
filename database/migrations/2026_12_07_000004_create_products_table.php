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
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')
                ->constrained('categories')
                ->restrictOnDelete();
            $table->string('name', 180);
            $table->string('slug', 200);
            $table->string('active_slug', 200)
                ->virtualAs('CASE WHEN deleted_at IS NULL THEN slug ELSE NULL END')
                ->nullable();
            $table->text('description');
            $table->unsignedBigInteger('price');
            $table->boolean('is_available')->default(true);
            $table->boolean('is_published')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->string('meta_title', 160)->nullable();
            $table->string('meta_description', 320)->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->unique('active_slug', 'uq_products_active_slug');
            $table->index(
                ['is_published', 'is_available', 'archived_at', 'deleted_at', 'created_at'],
                'idx_products_public_catalog',
            );
            $table->index(
                ['is_published', 'is_featured', 'archived_at', 'deleted_at'],
                'idx_products_featured',
            );
            $table->index('updated_at', 'idx_products_admin_list');
            $table->index(
                ['category_id', 'is_published', 'is_available', 'archived_at', 'deleted_at'],
                'idx_products_category',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
