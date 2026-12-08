<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $existingCount = DB::table('whatsapp_settings')->count();
        if ($existingCount > 1) {
            throw new RuntimeException(
                "Cannot enforce whatsapp_settings singleton invariant: found {$existingCount} existing records.",
            );
        }

        Schema::table('whatsapp_settings', function (Blueprint $table): void {
            $table->string('setting_key', 32)->default('primary')->after('id');
        });

        if ($existingCount === 1) {
            DB::table('whatsapp_settings')->update(['setting_key' => 'primary']);
        }

        Schema::table('whatsapp_settings', function (Blueprint $table): void {
            $table->unique('setting_key', 'uq_whatsapp_settings_singleton_key');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('whatsapp_settings', function (Blueprint $table): void {
            $table->dropUnique('uq_whatsapp_settings_singleton_key');
            $table->dropColumn('setting_key');
        });
    }
};
