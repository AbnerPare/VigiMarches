<?php

declare(strict_types=1);

namespace App\Livewire\Outcomes;

use App\Http\Controllers\VersionThreeController;
use App\Livewire\Concerns\CallsPageAction;
use App\Models\Notice;
use App\Models\Outcome;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class Board extends Component
{
    use CallsPageAction;
    use WithPagination;

    public string|int|null $noticeId = null;

    public string $authority = '';

    public string $object = '';

    public string $result = '';

    public string|int|null $rank = null;

    public string $motive = '';

    public ?string $publishedOn = null;

    public string $winnerName = '';

    public string $sourceText = '';

    public function save(): void
    {
        $this->run(VersionThreeController::class, 'storeOutcome', [
            'notice_id' => $this->noticeId,
            'authority' => $this->authority,
            'object' => $this->object,
            'result' => $this->result,
            'rank' => $this->rank,
            'motive' => $this->motive,
            'published_on' => $this->publishedOn,
            'winner_name' => $this->winnerName,
            'source_text' => $this->sourceText,
        ]);

        $this->reset('noticeId', 'authority', 'object', 'result', 'rank', 'motive', 'publishedOn', 'winnerName', 'sourceText');
    }

    public function render(): View
    {
        return view('livewire.outcomes.board', [
            'outcomes' => Outcome::query()->latest('id')->paginate(15, pageName: 'resultats'),
            'notices' => Notice::query()->latest('id')->limit(80)->get(),
        ]);
    }
}
