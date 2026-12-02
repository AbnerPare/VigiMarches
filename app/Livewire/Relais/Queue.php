<?php

declare(strict_types=1);

namespace App\Livewire\Relais;

use App\Http\Controllers\VersionFourController;
use App\Livewire\Concerns\CallsPageAction;
use App\Models\RelaisReport;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class Queue extends Component
{
    use CallsPageAction;
    use WithPagination;

    public function validateReport(int $reportId): void
    {
        $this->run(VersionFourController::class, 'validateRelais', [], [
            'report' => RelaisReport::query()->findOrFail($reportId),
        ]);
    }

    public function render(): View
    {
        return view('livewire.relais.queue', [
            'reports' => RelaisReport::query()->latest('id')->paginate(15, pageName: 'relais'),
        ]);
    }
}
