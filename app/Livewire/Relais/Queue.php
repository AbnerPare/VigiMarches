<?php

declare(strict_types=1);

namespace App\Livewire\Relais;

use App\Http\Controllers\VersionFourController;
use App\Livewire\Concerns\CallsPageAction;
use App\Livewire\Concerns\WithPerPage;
use App\Livewire\Concerns\WithRecordDrawer;
use App\Livewire\Concerns\WithResponsiveLists;
use App\Models\RelaisReport;
use App\Services\Relais\RelaisInbox;
use App\Support\ListLayout;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/**
 * Field photos sent by relais: list with actions, and a drawer that turns a photo into a notice.
 */
class Queue extends Component
{
    use CallsPageAction;
    use WithFileUploads;
    use WithPagination;
    use WithPerPage;
    use WithRecordDrawer;
    use WithResponsiveLists;

    /** Status filter: "a_traiter" groups received photos and possible duplicates. */
    public string $state = 'a_traiter';

    public string $search = '';

    public ?int $editingId = null;

    public string $object = '';

    public string $kind = 'avis';

    public string $authority = '';

    public string $reference = '';

    public string $deadlineOn = '';

    /** Photo sent from the add drawer (validators who receive an avis by WhatsApp or by hand). */
    public $photo = null;

    public string $place = '';

    public string $note = '';

    public function create(): void
    {
        Gate::authorize('relais.ecrire');
        $this->reset('editingId', 'photo', 'place', 'note', 'linked', 'related');
        $this->resetValidation();
        $this->drawer = true;
        $this->status = null;
    }

    public function mount(): void
    {
        $this->openFromQuery('relais', function (int $id): void {
            if (RelaisReport::query()->whereKey($id)->exists()) {
                $this->state = '';
                $this->open($id);
            }
        });
    }

    public function updatingSearch(): void
    {
        $this->resetPage('relais_page');
    }

    public function updatingState(): void
    {
        $this->resetPage('relais_page');
    }

    public function open(int $reportId): void
    {
        Gate::authorize('relais.valider');
        $report = RelaisReport::query()->with('original.notice')->findOrFail($reportId);

        $this->editingId = $report->id;
        $this->fillForm($report);
        $this->linked = [];
        $this->related = null;
        $this->resetValidation();
        $this->drawer = true;
        $this->status = null;
    }

    public function save(RelaisInbox $inbox): void
    {
        if ($this->editingId === null) {
            $this->receive($inbox);

            return;
        }

        $report = $this->editingReport();

        if ($report === null) {
            return;
        }

        $this->resetValidation();
        $this->run(VersionFourController::class, 'validateRelais', [
            'object' => $this->object,
            'kind' => $this->kind,
            'authority' => $this->authority,
            'reference' => $this->reference,
            'deadline_on' => $this->deadlineOn,
        ], ['report' => $report]);
    }

    /**
     * Stores the photo from the add drawer, then keeps the drawer open on the new report so it can be validated.
     */
    private function receive(RelaisInbox $inbox): void
    {
        Gate::authorize('relais.ecrire');

        $this->validate([
            'photo' => RelaisInbox::PHOTO_RULES,
            'place' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:2000'],
        ], [
            'photo.required' => __('La photo de l’avis est requise.'),
            'photo.mimes' => __('La photo doit être une image (JPEG, PNG, WebP, GIF ou HEIC).'),
            'photo.max' => __('La photo dépasse 15 Mo.'),
        ]);

        $report = $inbox->receive($this->photo, $this->place, $this->note);
        $this->reset('photo', 'place', 'note');
        $this->open($report->id);
        $this->status = $report->status === RelaisReport::DUPLICATE
            ? __('Relais enregistré. Il ressemble à un relais déjà reçu : vérifiez avant de valider.')
            : __('Relais enregistré. Complétez l’avis pour le valider, ou fermez pour le faire plus tard.');
    }

    public function reject(int $reportId): void
    {
        $this->run(VersionFourController::class, 'rejectRelais', [], [
            'report' => RelaisReport::query()->findOrFail($reportId),
        ]);
    }

    public function delete(int $reportId): void
    {
        $this->run(VersionFourController::class, 'deleteRelais', [], [
            'report' => RelaisReport::query()->findOrFail($reportId),
        ]);

        if ($this->editingId === $reportId) {
            $this->editingId = null;
            $this->closeDrawer();
        }
    }

    /**
     * @return list<ListLayout>
     */
    protected function listLayouts(): array
    {
        return [
            ListLayout::make('relais', [
                'photo' => ['label' => __('Photo'), 'min' => 5, 'grow' => null, 'primary' => true],
                'place' => ['label' => __('Lieu et note'), 'min' => 16, 'grow' => 2.2, 'primary' => true],
                'received' => ['label' => __('Reçu le'), 'min' => 7, 'grow' => null],
                'state' => ['label' => __('Statut'), 'min' => 7, 'grow' => null],
                'notice' => ['label' => __('Avis créé'), 'min' => 12, 'grow' => 1.4],
            ], actions: true),
        ];
    }

    public function render(): View
    {
        Gate::authorize('relais.valider');

        $editing = $this->drawer ? $this->editingReport() : null;

        return view('livewire.relais.queue', [
            'reports' => $this->filtered()->with(['notice', 'original'])->latest('id')->paginate($this->perPageFor('relais'), pageName: 'relais_page'),
            'pendingCount' => RelaisReport::query()->whereNull('notice_id')->whereIn('status', [RelaisReport::RECEIVED, RelaisReport::DUPLICATE])->count(),
            'editing' => $editing,
        ]);
    }

    /**
     * @return Builder<RelaisReport>
     */
    private function filtered(): Builder
    {
        $term = trim($this->search);

        return RelaisReport::query()
            ->when($this->state === 'a_traiter', fn (Builder $query) => $query
                ->whereNull('notice_id')
                ->whereIn('status', [RelaisReport::RECEIVED, RelaisReport::DUPLICATE]))
            ->when(in_array($this->state, [RelaisReport::VALIDATED, RelaisReport::REJECTED, RelaisReport::DUPLICATE], true), fn (Builder $query) => $query->where('status', $this->state))
            ->when($term !== '', fn (Builder $query) => $query->where(fn (Builder $inner) => $inner
                ->whereLike('place', '%'.$term.'%')
                ->orWhereLike('note', '%'.$term.'%')
                ->orWhereLike('read_text', '%'.$term.'%')));
    }

    private function editingReport(): ?RelaisReport
    {
        return $this->editingId === null
            ? null
            : RelaisReport::query()->with(['notice', 'original.notice'])->find($this->editingId);
    }

    /**
     * Prefills the notice from the text read on the photo, else the relais note; a duplicate of a validated photo reuses that notice.
     */
    private function fillForm(RelaisReport $report): void
    {
        $known = $report->notice ?? $report->original?->notice;

        $this->object = (string) ($known?->object ?? Str::limit(trim((string) ($report->read_text ?: $report->note)), 1000, ''));
        $this->kind = (string) ($known?->kind ?? 'avis');
        $this->authority = (string) ($known?->authority ?? '');
        $this->reference = (string) ($known?->reference ?? '');
        $this->deadlineOn = (string) ($known?->deadline_on?->toDateString() ?? '');
    }
}
