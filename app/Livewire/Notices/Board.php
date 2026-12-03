<?php

declare(strict_types=1);

namespace App\Livewire\Notices;

use App\Enums\SourceCategory;
use App\Http\Controllers\NoticeController;
use App\Livewire\Concerns\CallsPageAction;
use App\Livewire\Concerns\WithRecordDrawer;
use App\Models\Edition;
use App\Models\Notice;
use App\Models\Source;
use App\Models\NoticeSighting;
use App\Services\Collection\CollectionRunner;
use App\Services\Collection\IssueGapFinder;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class Board extends Component
{
    use CallsPageAction;
    use WithPagination;
    use WithRecordDrawer;

    public ?int $editingId = null;

    public string $name = '';

    public string $url = '';

    public string $category = '';

    public bool $official = false;

    public function mount(): void
    {
        $this->category = SourceCategory::cases()[0]->value;
        $this->openFromQuery('source', function (int $id): void {
            if (Source::query()->whereKey($id)->exists()) {
                $this->edit($id);
            }
        });
    }

    public function create(): void
    {
        Gate::authorize('avis.ecrire');
        $this->reset('editingId', 'name', 'url', 'official', 'linked', 'related');
        $this->category = SourceCategory::cases()[0]->value;
        $this->resetValidation();
        $this->drawer = true;
        $this->status = null;
    }

    public function edit(int $sourceId): void
    {
        Gate::authorize('avis.ecrire');
        $source = Source::query()->findOrFail($sourceId);
        $this->editingId = $source->id;
        $this->name = $source->name;
        $this->url = $source->url;
        $this->category = $source->category->value;
        $this->official = (bool) $source->official;
        $this->linked = [];
        $this->related = null;
        $this->resetValidation();
        $this->drawer = true;
        $this->status = null;
    }

    public function collect(): void
    {
        $this->run(NoticeController::class, 'collect');
    }

    public function store(): void
    {
        $this->run(NoticeController::class, 'store', [
            'source_id' => $this->editingId,
            'name' => $this->name,
            'url' => $this->url,
            'category' => $this->category,
            'official' => $this->official,
        ]);

        if ($this->editingId === null && $this->getErrorBag()->isEmpty()) {
            $this->editingId = Source::query()->where('url', $this->url)->value('id');
        }
    }

    public function delete(int $sourceId): void
    {
        Gate::authorize('avis.supprimer');
        $source = Source::query()->findOrFail($sourceId);

        if ($source->collector !== 'html') {
            $this->status = 'Cette source fait partie de la collecte. Elle ne se supprime pas.';

            return;
        }

        $source->delete();
        $this->status = 'La source est supprimée.';

        if ($this->editingId === $sourceId) {
            $this->editingId = null;
            $this->closeDrawer();
        }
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
            'sourceEditions' => $this->drawer && $this->editingId
                ? Edition::query()->where('source_id', $this->editingId)->orderByDesc('number')->limit(30)->get()
                : collect(),
            'sourceSightings' => $this->drawer && $this->editingId
                ? NoticeSighting::query()->where('source_id', $this->editingId)->with('notice')->latest('id')->limit(30)->get()
                : collect(),
        ]);
    }
}
