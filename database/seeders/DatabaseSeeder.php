<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $adminEmail = config('admin.dev_admin_email') ?: 'admin@dapoermalika.test';

        User::query()->updateOrCreate(
            ['email' => $adminEmail],
            [
                'name' => 'Admin Dapoer Malika',
                'email_verified_at' => now(),
                'password' => 'password',
            ]
        );

        $this->call(WhatsAppTemplateContextSeeder::class);
    }
}
