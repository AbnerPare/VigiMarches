<?php

declare(strict_types=1);

namespace App\Livewire\Vault;

use App\Http\Controllers\VersionTwoController;
use App\Livewire\Concerns\CallsPageAction;
use App\Models\VaultItem;
use App\Models\VaultReminder;
use App\Services\Qualification\CompanyDirectory;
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
    }

    public function save(): void
    {
        $this->run(VersionTwoController::class, 'storeVault', [
            'kind' => $this->kind,
            'label' => $this->label,
            'detail' => $this->detail,
            'amount' => $this->amount,
            'expires_on' => $this->expiresOn,
            'file' => $this->file,
        ]);

        $this->reset('label', 'detail', 'amount', 'expiresOn', 'file');
        $this->kind = 'piece';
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

    public function render(CompanyDirectory $companies): View
    {
        $company = $companies->current();
        $today = now()->timezone(config('vigimarches.timezone'))->startOfDay();
        $limit = $today->copy()->addDays(30);
        $items = VaultItem::query()->where('company_id', $company->id);

        return view('livewire.vault.board', [
            'company' => $company,
            'items' => (clone $items)->latest('id')->paginate(15, pageName: 'fiches'),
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
                ->paginate(15, pageName: 'rappels'),
            'today' => $today->toDateString(),
            'soonLimit' => $limit->toDateString(),
        ]);
    }
}
