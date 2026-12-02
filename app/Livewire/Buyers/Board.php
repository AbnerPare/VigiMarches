<?php

declare(strict_types=1);

namespace App\Livewire\Buyers;

use App\Http\Controllers\VersionFourController;
use App\Livewire\Concerns\CallsPageAction;
use App\Models\Buyer;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class Board extends Component
{
    use CallsPageAction;
    use WithPagination;

    /** @var array<int, array{kind: string, note: string, happened_on: ?string, owner_name: string}> */
    public array $touches = [];

    public function sync(): void
    {
        $this->run(VersionFourController::class, 'syncBuyers');
    }

    public function storeTouch(int $buyerId): void
    {
        $row = $this->touches[$buyerId] ?? [];

        $this->run(VersionFourController::class, 'storeTouch', [
            'buyer_id' => $buyerId,
            'kind' => $row['kind'] ?? 'contact',
            'note' => $row['note'] ?? '',
            'happened_on' => $row['happened_on'] ?? null,
            'owner_name' => $row['owner_name'] ?? null,
        ]);

        unset($this->touches[$buyerId]);
    }

    public function render(): View
    {
        return view('livewire.buyers.board', [
            'buyers' => Buyer::query()->withCount('contacts')->orderBy('name')->paginate(15, pageName: 'acheteurs'),
        ]);
    }
}
