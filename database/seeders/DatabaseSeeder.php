<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Compte local pour ouvrir l’application. Mot de passe : password.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@vigimarches.local'],
            [
                'name' => 'Administrateur Filinfo',
                'password' => 'password',
                'role' => UserRole::Administrateur,
                'email_verified_at' => now(),
            ],
        );
    }
}
