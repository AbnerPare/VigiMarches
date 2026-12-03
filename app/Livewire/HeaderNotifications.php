<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\Alert;
use App\Services\Qualification\CompanyDirectory;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Component;

class HeaderNotifications extends Component
{
    public function render(CompanyDirectory $companies): View
    {
        if (Gate::none(['avis.lire', 'revue.lire'])) {
            return view('livewire.header-notifications', [
                'alerts' => collect(),
                'count' => 0,
            ]);
        }

        $companyId = $companies->current()->id;
        $today = now()->timezone(config('vigimarches.timezone'))->toDateString();

        return view('livewire.header-notifications', [
            'alerts' => Alert::query()
                ->with('notice')
                ->where('company_id', $companyId)
                ->latest('id')
                ->limit(8)
                ->get(),
            'count' => Alert::query()
                ->where('company_id', $companyId)
                ->whereDate('remind_on', $today)
                ->count(),
        ]);
    }
}
