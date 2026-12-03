<?php

declare(strict_types=1);

namespace App\Livewire\Buyers;

use App\Http\Controllers\VersionFourController;
use App\Livewire\Concerns\CallsPageAction;
use App\Livewire\Concerns\WithPerPage;
use App\Livewire\Concerns\WithRecordDrawer;
use App\Models\Buyer;
use App\Models\BuyerTouch;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class Board extends Component
{
    use CallsPageAction;
    use WithPagination;
    use WithPerPage;
    use WithRecordDrawer;

    public ?int $editingId = null;

    public string $kind = 'contact';

    public string $note = '';

    public ?string $happenedOn = null;

    public string $ownerName = '';

    public function mount(): void
    {
        $this->openFromQuery('acheteur', function (int $id): void {
            if (Buyer::query()->whereKey($id)->exists()) {
                $this->edit($id);
            }
        });
    }

    public function sync(): void
    {
        $this->run(VersionFourController::class, 'syncBuyers');
    }

    public function edit(int $buyerId): void
    {
        $buyer = Buyer::query()->findOrFail($buyerId);
        $this->editingId = $buyer->id;
        $this->kind = 'contact';
        $this->reset('note', 'happenedOn', 'ownerName', 'linked', 'related');
        $this->resetValidation();
        $this->drawer = true;
        $this->status = null;
    }

    public function save(): void
    {
        if ($this->editingId === null) {
            return;
        }

        $this->run(VersionFourController::class, 'storeTouch', [
            'buyer_id' => $this->editingId,
            'kind' => $this->kind,
            'note' => $this->note,
            'happened_on' => $this->happenedOn,
            'owner_name' => $this->ownerName,
        ]);

        if ($this->getErrorBag()->isEmpty()) {
            $this->kind = 'contact';
            $this->reset('note', 'happenedOn', 'ownerName');
            $this->linked = array_values(array_unique([...$this->linked, 'contacts']));
        }
    }

    public function deleteTouch(int $touchId): void
    {
        Gate::authorize('acheteurs.supprimer');
        BuyerTouch::query()->where('buyer_id', $this->editingId)->whereKey($touchId)->delete();
        $this->status = 'La relation est supprimée.';
    }

    public function render(): View
    {
        return view('livewire.buyers.board', [
            'buyers' => Buyer::query()->withCount('contacts')->orderBy('name')->paginate($this->perPageFor('acheteurs'), pageName: 'acheteurs'),
            'buyer' => $this->editingId ? Buyer::query()->find($this->editingId) : null,
            'contacts' => $this->editingId
                ? BuyerTouch::query()->where('buyer_id', $this->editingId)->latest('id')->get()
                : collect(),
        ]);
    }
}
