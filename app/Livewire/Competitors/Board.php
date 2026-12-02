<?php

declare(strict_types=1);

namespace App\Livewire\Competitors;

use App\Http\Controllers\VersionFourController;
use App\Livewire\Concerns\CallsPageAction;
use App\Models\Competitor;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class Board extends Component
{
    use CallsPageAction;
    use WithPagination;

    public string $name = '';

    public string $authority = '';

    public string $object = '';

    public string $lot = '';

    public string|int|null $forecastAmount = null;

    public string|int|null $readAmount = null;

    public string|int|null $correctedAmount = null;

    public string|int|null $rank = null;

    public bool $won = false;

    public string $motive = '';

    public string $grouping = '';

    public string $sourceNote = '';

    public function save(): void
    {
        $this->run(VersionFourController::class, 'storeParticipation', [
            'name' => $this->name,
            'authority' => $this->authority,
            'object' => $this->object,
            'lot' => $this->lot,
            'forecast_amount' => $this->forecastAmount,
            'read_amount' => $this->readAmount,
            'corrected_amount' => $this->correctedAmount,
            'rank' => $this->rank,
            'won' => $this->won,
            'motive' => $this->motive,
            'grouping' => $this->grouping,
            'source_note' => $this->sourceNote,
        ]);

        $this->reset('name', 'authority', 'object', 'lot', 'forecastAmount', 'readAmount', 'correctedAmount', 'rank', 'won', 'motive', 'grouping', 'sourceNote');
    }

    public function render(): View
    {
        $competitors = Competitor::query()->with('participations')->orderBy('name')->paginate(15, pageName: 'concurrents');
        $competitors->setCollection($competitors->getCollection()->map(function (Competitor $competitor) {
            $rows = $competitor->participations;
            $total = $rows->count();
            $wins = $rows->where('won', true)->count();

            return [
                'model' => $competitor,
                'total' => $total,
                'wins' => $wins,
                'conclusion' => $total < 3 ? 'Pas assez de résultats publiés pour conclure.' : $wins.' gain(s) sur '.$total.' participations enregistrées.',
            ];
        }));

        return view('livewire.competitors.board', [
            'competitors' => $competitors,
        ]);
    }
}
