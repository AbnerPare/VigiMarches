<?php

declare(strict_types=1);

namespace App\Livewire\Regulations;

use App\Http\Controllers\VersionTwoController;
use App\Livewire\Concerns\CallsPageAction;
use App\Models\Regulation;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class Board extends Component
{
    use CallsPageAction;
    use WithPagination;

    public string $title = '';

    public string $source = '';

    public ?string $publishedOn = null;

    public string $summary = '';

    public string $obligations = '';

    public string $body = '';

    public function save(): void
    {
        $this->run(VersionTwoController::class, 'storeRegulation', [
            'title' => $this->title,
            'source' => $this->source,
            'published_on' => $this->publishedOn,
            'summary' => $this->summary,
            'obligations' => $this->obligations,
            'body' => $this->body,
        ]);

        $this->reset('title', 'source', 'publishedOn', 'summary', 'obligations', 'body');
    }

    public function validateRegulation(int $regulationId): void
    {
        $this->run(VersionTwoController::class, 'validateRegulation', [], [
            'regulation' => Regulation::query()->findOrFail($regulationId),
        ]);
    }

    public function render(): View
    {
        return view('livewire.regulations.board', [
            'texts' => Regulation::query()->latest('id')->paginate(15, pageName: 'textes'),
        ]);
    }
}
