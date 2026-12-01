<?php

namespace App\Console\Commands;

use App\Models\VaultItem;
use App\Models\VaultReminder;
use Illuminate\Console\Command;

class RemindVaultCommand extends Command
{
    protected $signature = 'vigimarches:coffre';

    protected $description = 'Signale les pièces du coffre qui expirent dans 30 jours';

    public function handle(): int
    {
        $today = now()->timezone(config('vigimarches.timezone'))->toDateString();
        $limit = now()->timezone(config('vigimarches.timezone'))->addDays(30)->toDateString();
        $count = 0;

        $items = VaultItem::query()
            ->where('kind', 'piece')
            ->whereNotNull('expires_on')
            ->whereDate('expires_on', '>=', $today)
            ->whereDate('expires_on', '<=', $limit)
            ->get();

        foreach ($items as $item) {
            $exists = VaultReminder::query()
                ->where('vault_item_id', $item->id)
                ->whereDate('remind_on', $today)
                ->exists();

            if ($exists) {
                continue;
            }

            VaultReminder::query()->create([
                'vault_item_id' => $item->id,
                'remind_on' => $today,
                'status' => 'À renouveler avant le '.$item->expires_on->format('d/m/Y').'.',
            ]);
            $count++;
        }

        $this->info($count.' pièce(s) à renouveler.');

        return self::SUCCESS;
    }
}
