<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Alleen voor lokale ontwikkeling: maakt het testaccount
     * test@example.com met wachtwoord "admin" aan (of zet het wachtwoord
     * terug als het account al bestaat). In productie doet deze seeder
     * niets; maak daar een account aan met `php artisan admin:create`.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('DatabaseSeeder overgeslagen: het testaccount wordt nooit in productie aangemaakt.');

            return;
        }

        User::updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => 'admin',
                'email_verified_at' => now(),
            ],
        );

        $this->command?->info('Testaccount klaar: test@example.com / admin');
    }
}
