<?php

namespace Database\Seeders;

use App\Models\Coffee;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $adminPassword = env('ADMIN_SEED_PASSWORD');

        if (!empty($adminPassword)) {
            // Create Admin User for Sanctum Authentication using env-provided credential
            User::firstOrCreate(
                ['email' => 'admin@kopinusantara.id'],
                [
                    'name'     => 'Akmal Manggala Putra (Roaster Admin)',
                    'password' => Hash::make($adminPassword),
                ]
            );
        } elseif ($this->command) {
            $this->command->warn('ADMIN_SEED_PASSWORD not set; skipping default admin user seed.');
        }

        $this->call([
            CoffeeSeeder::class,
        ]);
    }
}
