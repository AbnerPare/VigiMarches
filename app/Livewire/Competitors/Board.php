<?php

declare(strict_types=1);

namespace App\Livewire\Competitors;

use App\Http\Controllers\VersionFourController;
use App\Livewire\Concerns\CallsPageAction;
use App\Livewire\Concerns\WithPerPage;
use App\Livewire\Concerns\WithRecordDrawer;
use App\Models\Competitor;
use App\Models\Participation;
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

    public ?int $participationId = null;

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

    public function mount(): void
    {
        $this->openFromQuery('concurrent', function (int $id): void {
            if (Competitor::query()->whereKey($id)->exists()) {
                $this->edit($id);
            }
        });
    }

    public function create(): void
    {
        Gate::authorize('concurrents.ecrire');
        $this->reset('editingId', 'participationId', 'name', 'authority', 'object', 'lot', 'forecastAmount', 'readAmount', 'correctedAmount', 'rank', 'won', 'motive', 'grouping', 'sourceNote', 'linked', 'related');
        $this->resetValidation();
        $this->drawer = true;
        $this->status = null;
    }

    public function edit(int $competitorId): void
    {
        Gate::authorize('concurrents.ecrire');
        $competitor = Competitor::query()->findOrFail($competitorId);
        $this->editingId = $competitor->id;
        $this->participationId = null;
        $this->name = $competitor->name;
        $this->reset('authority', 'object', 'lot', 'forecastAmount', 'readAmount', 'correctedAmount', 'rank', 'won', 'motive', 'grouping', 'sourceNote', 'linked', 'related');
        $this->resetValidation();
        $this->drawer = true;
        $this->status = null;
    }

    public function editParticipation(int $participationId): void
    {
        Gate::authorize('concurrents.ecrire');
        $participation = Participation::query()->with('competitor')->findOrFail($participationId);
        $this->edit($participation->competitor_id);
        $this->participationId = $participation->id;
        $this->authority = (string) $participation->authority;
        $this->object = $participation->object;
        $this->lot = (string) $participation->lot;
        $this->forecastAmount = $participation->forecast_amount;
        $this->readAmount = $participation->read_amount;
        $this->correctedAmount = $participation->corrected_amount;
        $this->rank = $participation->rank;
        $this->won = (bool) $participation->won;
        $this->motive = (string) $participation->motive;
        $this->grouping = (string) $participation->grouping;
        $this->sourceNote = (string) $participation->source_note;
        $this->linked = ['participations'];
    }

    public function save(): void
    {
        $this->run(VersionFourController::class, 'storeParticipation', [
            'competitor_id' => $this->editingId,
            'participation_id' => $this->participationId,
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

        if ($this->editingId === null) {
            $this->editingId = Competitor::query()->where('name', $this->name)->value('id');
        }
    }

    public function delete(int $competitorId): void
    {
        Gate::authorize('concurrents.supprimer');
        Competitor::query()->whereKey($competitorId)->delete();
        $this->status = 'Le concurrent est supprimé.';

        if ($this->editingId === $competitorId) {
            $this->editingId = null;
            $this->closeDrawer();
        }
    }

    public function deleteParticipation(int $participationId): void
    {
        Gate::authorize('concurrents.supprimer');
        Participation::query()->whereKey($participationId)->delete();
        $this->status = 'La participation est supprimée.';

        if ($this->participationId === $participationId) {
            $this->participationId = null;
        }
    }

    public function render(): View
    {
        $competitors = Competitor::query()->with('participations')->orderBy('name')->paginate($this->perPageFor('concurrents'), pageName: 'concurrents');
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
            'editingParticipations' => $this->editingId
                ? Participation::query()->where('competitor_id', $this->editingId)->latest('id')->get()
                : collect(),
        ]);
    }
}
