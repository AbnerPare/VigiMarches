<?php

namespace App\Console\Commands;

use App\Services\Qualification\CompanyDirectory;
use App\Services\Review\ReminderDispatcher;
use Illuminate\Console\Command;

class SendDeadlineRemindersCommand extends Command
{
    protected $signature = 'vigimarches:alertes';

    protected $description = 'Prépare les rappels J-10, J-5 et J-2 des avis retenus';

    public function handle(CompanyDirectory $companies, ReminderDispatcher $reminders): int
    {
        $count = $reminders->dispatch($companies->filinfo(), now()->timezone(config('vigimarches.timezone')));
        $this->info($count.' rappel(s) préparés.');

        return self::SUCCESS;
    }
}