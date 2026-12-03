<?php

declare(strict_types=1);

namespace App\Livewire\Vault;

use App\Http\Controllers\VersionTwoController;
use App\Livewire\Concerns\CallsPageAction;
use App\Livewire\Concerns\WithPerPage;
use App\Livewire\Concerns\WithRecordDrawer;
use App\Livewire\Concerns\WithResponsiveLists;
use App\Models\VaultItem;
use App\Models\VaultReminder;
use App\Services\Qualification\CompanyDirectory;
use App\Support\ListLayout;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class Board extends Component
{
    use CallsPageAction;
    use WithFileUploads;
    use WithPagination;
    use WithPerPage;
    use WithRecordDrawer;
    use WithResponsiveLists;

    public ?int $editingId = null;

    public string $kind = 'piece';

    public string $label = '';

    public string $detail = '';

    public string|int|null $amount = null;

    public ?string $expiresOn = null;

    public mixed $file = null;

    public string $taxRegime = '';

    public function mount(CompanyDirectory $companies): void
    {
        $company = $companies->current();
        $tax = trim((string) data_get($company->profile, 'tax_regime', ''));

        if ($tax === '' && $company->slug === 'filinfo') {
            $tax = 'TVA non applicable';
        }

        $this->taxRegime = $tax;
        $this->openFromQuery('piece', function (int $id) use ($company): void {
            if (VaultItem::query()->where('company_id', $company->id)->whereKey($id)->exists()) {
                $this->edit($id);
            }
        });
    }

    public function create(): void
    {
        Gate::authorize('coffre.ecrire');

        $this->reset('editingId', 'label', 'detail', 'amount', 'expiresOn', 'file', 'linked', 'related');
        $this->kind = 'piece';
        $this->resetValidation();
        $this->drawer = true;
        $this->status = null;
    }

    public function edit(int $itemId): void
    {
        Gate::authorize('coffre.ecrire');

        $item = $this->ownItems()->findOrFail($itemId);
        $this->editingId = $item->id;
        $this->kind = $item->kind;
        $this->label = $item->label;
        $this->detail = (string) $item->detail;
        $this->amount = $item->amount;
        $this->expiresOn = $item->expires_on?->toDateString();
        $this->file = null;
        $this->linked = [];
        $this->related = null;
        $this->resetValidation();
        $this->drawer = true;
        $this->status = null;
    }

    public function save(): void
    {
        $this->run(VersionTwoController::class, 'storeVault', [
            'item_id' => $this->editingId,
            'kind' => $this->kind,
            'label' => $this->label,
            'detail' => $this->detail,
            'amount' => $this->amount,
            'expires_on' => $this->expiresOn,
            'file' => $this->file,
        ]);

        $this->file = null;

        if ($this->editingId === null) {
            $this->editingId = $this->ownItems()->latest('id')->value('id');
        }
    }

    public function delete(int $itemId): void
    {
        Gate::authorize('coffre.supprimer');

        $item = $this->ownItems()->findOrFail($itemId);
        $item->delete();
        $this->status = 'L’élément est supprimé.';

        if ($this->editingId === $itemId) {
            $this->editingId = null;
            $this->closeDrawer();
        }
    }

    public function saveTax(CompanyDirectory $companies): void
    {
        Gate::authorize('coffre.ecrire');

        $this->validate([
            'taxRegime' => ['nullable', 'string', 'max:180'],
        ]);

        $company = $companies->current();
        $profile = $company->profile ?? [];
        $written = trim($this->taxRegime);
        $profile['tax_regime'] = $written === '' ? null : $written;
        $company->profile = $profile;
        $company->save();

        if ($written === '' && $company->slug === 'filinfo') {
            $this->taxRegime = 'TVA non applicable';
        }

        $this->status = 'Le régime fiscal est enregistré.';
    }

    /**
     * @return list<ListLayout>
     */
    protected function listLayouts(): array
    {
        return [
            ListLayout::make('vault', [
                'label' => ['label' => 'Élément', 'min' => 16, 'grow' => 2.5],
                'kind' => ['label' => __('ui.type'), 'min' => 7, 'grow' => null],
                'amount' => ['label' => 'Montant', 'min' => 7, 'grow' => null],
                'expiry' => ['label' => 'Échéance', 'min' => 8, 'grow' => null],
            ], actions: true),
            ListLayout::make('vault-reminders', [
                'item' => ['label' => 'Pièce', 'min' => 16, 'grow' => 2],
                'expiry' => ['label' => 'Échéance', 'min' => 9],
                'status' => ['label' => __('ui.status'), 'min' => 9],
            ]),
        ];
    }

    /**
     * Vault items of the current company: records of other companies stay out of reach.
     *
     * @return Builder<VaultItem>
     */
    private function ownItems(): Builder
    {
        return VaultItem::query()->where('company_id', app(CompanyDirectory::class)->current()->id);
    }

    public function render(CompanyDirectory $companies): View
    {
        $company = $companies->current();
        $today = now()->timezone(config('vigimarches.timezone'))->startOfDay();
        $limit = $today->copy()->addDays(30);
        $items = VaultItem::query()->where('company_id', $company->id);

        return view('livewire.vault.board', [
            'company' => $company,
            'items' => (clone $items)->latest('id')->paginate($this->perPageFor('fiches'), pageName: 'fiches'),
            'recordCount' => (clone $items)->count(),
            'pieceCount' => (clone $items)->where('kind', 'piece')->count(),
            'referenceCount' => (clone $items)->whereIn('kind', ['reference', 'attestation'])->count(),
            'tariffCount' => (clone $items)->where('kind', 'tarif')->count(),
            'expiringCount' => (clone $items)
                ->where('kind', 'piece')
                ->whereDate('expires_on', '>=', $today->toDateString())
                ->whereDate('expires_on', '<=', $limit->toDateString())
                ->count(),
            'reminders' => VaultReminder::query()
                ->whereDate('remind_on', $today->toDateString())
                ->whereHas('item', fn ($query) => $query->where('company_id', $company->id))
                ->with('item')
                ->paginate($this->perPageFor('rappels'), pageName: 'rappels'),
            'itemReminders' => $this->drawer && $this->editingId !== null
                ? VaultReminder::query()->where('vault_item_id', $this->editingId)->orderBy('remind_on')->get()
                : collect(),
            'today' => $today->toDateString(),
            'soonLimit' => $limit->toDateString(),
        ]);
    }
}
