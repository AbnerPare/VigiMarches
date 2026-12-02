<?php

declare(strict_types=1);

namespace App\Livewire\Compliance;

use App\Http\Controllers\VersionFourController;
use App\Livewire\Concerns\CallsPageAction;
use App\Models\Appeal;
use App\Models\Outcome;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class Board extends Component
{
    use CallsPageAction;
    use WithPagination;

    public string|int|null $outcomeId = null;

    public string $title = '';

    public string $article = '';

    public string $proof = '';

    public string $source = '';

    public function save(): void
    {
        $this->run(VersionFourController::class, 'storeAppeal', [
            'outcome_id' => $this->outcomeId,
            'title' => $this->title,
            'article' => $this->article,
            'proof' => $this->proof,
            'source' => $this->source,
        ]);

        $this->reset('outcomeId', 'title', 'article', 'proof', 'source');
    }

    public function render(): View
    {
        return view('livewire.compliance.board', [
            'appeals' => Appeal::query()->latest('id')->paginate(15, pageName: 'recours'),
            'outcomes' => Outcome::query()->latest('id')->get(),
        ]);
    }
}
