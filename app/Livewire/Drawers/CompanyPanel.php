<?php

declare(strict_types=1);

namespace App\Livewire\Drawers;

use App\Models\Company;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Company opened beside another drawer, with its user accounts.
 */
class CompanyPanel extends Component
{
    #[Locked]
    public int $companyId;

    public function mount(int $companyId): void
    {
        $this->companyId = Company::query()->whereKey($companyId)->value('id')
            ?? abort(404);
    }

    public function render(): View
    {
        return view('livewire.drawers.company-panel', [
            'company' => Company::query()->with('users')->findOrFail($this->companyId),
            'canOpenUsers' => Gate::allows('comptes.lire'),
        ]);
    }
}
