<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Console\Command;

/**
 * Creates the first administrator from ADMIN_EMAIL and ADMIN_PASSWORD.
 */
class EnsureAdminCommand extends Command
{
    protected $signature = 'vigimarches:admin';

    protected $description = 'Crée l’administrateur indiqué par ADMIN_EMAIL, s’il n’existe pas encore';

    public function handle(): int
    {
        $email = getenv('ADMIN_EMAIL');
        $password = getenv('ADMIN_PASSWORD');
        $email = is_string($email) ? trim($email) : '';
        $password = is_string($password) ? $password : '';

        if ($email === '' || $password === '') {
            $this->comment('ADMIN_EMAIL ou ADMIN_PASSWORD est vide : aucun compte n’est créé.');

            return self::SUCCESS;
        }

        if (User::query()->where('email', $email)->exists()) {
            $this->info('Compte déjà présent : '.$email);

            return self::SUCCESS;
        }

        User::query()->forceCreate([
            'name' => 'Administrateur',
            'email' => $email,
            'password' => $password,
            'group_id' => UserGroup::idFor(UserRole::Administrateur),
            'email_verified_at' => now(),
        ]);

        $this->info('Administrateur créé : '.$email);

        return self::SUCCESS;
    }
}
