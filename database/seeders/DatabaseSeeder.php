<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\UserGroup;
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
                'group_id' => UserGroup::idFor(UserRole::Administrateur),
                'email_verified_at' => now(),
            ],
        );
    }
}
