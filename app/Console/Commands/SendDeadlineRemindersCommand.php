<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Services\Qualification\CompanyDirectory;
use App\Services\Review\ReminderDispatcher;
use Illuminate\Console\Command;

class SendDeadlineRemindersCommand extends Command
{
    protected $signature = 'vigimarches:alertes';

    protected $description = 'Prépare les rappels J-10, J-5 et J-2 des avis retenus';

    public function handle(CompanyDirectory $companies, ReminderDispatcher $reminders): int
    {
        $companies->filinfo();
        $day = now()->timezone(config('vigimarches.timezone'));
        $count = 0;

        foreach (Company::query()->orderBy('id')->get() as $company) {
            $count += $reminders->dispatch($company, $day);
        }

        $this->info($count.' reminder(s) prepared.');

        return self::SUCCESS;
    }
}