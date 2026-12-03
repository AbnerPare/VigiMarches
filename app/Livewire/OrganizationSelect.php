<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Services\Qualification\CompanyDirectory;
use Illuminate\View\View;
use Livewire\Component;

class OrganizationSelect extends Component
{
    public ?int $companyId = null;

    public function mount(CompanyDirectory $companies): void
    {
        $this->companyId = $companies->current()->id;
    }

    public function updatedCompanyId(mixed $value): void
    {
        $companies = app(CompanyDirectory::class);
        $allowed = $companies->choices(auth()->user())->contains('id', (int) $value);

        if (! $allowed) {
            $this->companyId = $companies->current()->id;

            return;
        }

        session(['vigimarches.company_id' => (int) $value]);

        $this->redirect(url()->previous() ?: url('/'));
    }

    public function openCurrentCompany(): void
    {
        if ($this->companyId !== null) {
            $this->dispatch('open-company', id: $this->companyId);
        }
    }

    public function render(CompanyDirectory $companies): View
    {
        $choices = $companies->choices(auth()->user());

        return view('livewire.organization-select', [
            'companies' => $choices,
            'logoUrl' => $choices->firstWhere('id', $this->companyId)?->logoUrl(),
        ]);
    }
}
