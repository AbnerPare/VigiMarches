<?php

declare(strict_types=1);

namespace App\Livewire\Notices;

use App\Enums\SourceCategory;
use App\Http\Controllers\NoticeController;
use App\Livewire\Concerns\CallsPageAction;
use App\Models\Edition;
use App\Models\Notice;
use App\Models\Source;
use App\Services\Collection\CollectionRunner;
use App\Services\Collection\IssueGapFinder;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class Board extends Component
{
    use CallsPageAction;
    use WithPagination;

    public string $name = '';

    public string $url = '';

    public string $category = '';

    public bool $official = false;

    public function mount(): void
    {
        $this->category = SourceCategory::cases()[0]->value;
    }

    public function collect(): void
    {
        $this->run(NoticeController::class, 'collect');
    }

    public function store(): void
    {
        $this->run(NoticeController::class, 'store', [
            'name' => $this->name,
            'url' => $this->url,
            'category' => $this->category,
            'official' => $this->official,
        ]);

        $this->reset('name', 'url', 'official');
    }

    public function render(CollectionRunner $runner, IssueGapFinder $gaps): View
    {
        $runner->ensureSources();

        $numbers = Edition::query()
            ->whereHas('source', fn ($query) => $query->where('official', true))
            ->whereNotNull('number')
            ->pluck('number');

        return view('livewire.notices.board', [
            'sources' => Source::query()->orderByDesc('official')->orderBy('name')->paginate(15, pageName: 'sources'),
            'notices' => Notice::query()->with(['sightings.source'])->latest('published_on')->latest('id')->paginate(15, pageName: 'avis'),
            'editions' => Edition::query()->with('source')->orderByRaw('published_on is null')->orderByDesc('published_on')->orderByDesc('number')->paginate(15, pageName: 'editions'),
            'gaps' => $gaps->missing($numbers),
            'categories' => SourceCategory::cases(),
            'noticeCount' => Notice::query()->count(),
            'editionCount' => Edition::query()->count(),
            'sourceCount' => Source::query()->count(),
            'unreadCount' => Notice::query()->whereNull('details')->count(),
        ]);
    }
}
