<?php

declare(strict_types=1);

namespace App\Livewire\Responses;

use App\Http\Controllers\VersionTwoController;
use App\Livewire\Concerns\CallsPageAction;
use App\Livewire\Concerns\WithPerPage;
use App\Livewire\Concerns\WithRecordDrawer;
use App\Livewire\Concerns\WithResponsiveLists;
use App\Models\BidResponse;
use App\Models\Notice;
use App\Models\Registration;
use App\Services\Qualification\CompanyDirectory;
use App\Services\Suite\Rules;
use App\Support\ListLayout;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class Board extends Component
{
    use CallsPageAction;
    use WithFileUploads;
    use WithPagination;
    use WithPerPage;
    use WithRecordDrawer;
    use WithResponsiveLists;

    public ?int $editingId = null;

    public string|int|null $noticeId = null;

    public string $title = '';

    public string $sourceText = '';

    public mixed $file = null;

    /** @var array<int, array{deposited_on: ?string, valid_until: ?string, receipt: ?string}> */
    public array $registers = [];

    public function mount(): void
    {
        $this->openFromQuery('reponse', function (int $id): void {
            if ($this->ownResponses()->whereKey($id)->exists()) {
                $this->edit($id);
            }
        });
    }

    public function create(): void
    {
        Gate::authorize('reponses.ecrire');
        $this->reset('editingId', 'noticeId', 'title', 'sourceText', 'file', 'linked', 'related');
        $this->resetValidation();
        $this->drawer = true;
        $this->status = null;
    }

    public function edit(int $responseId): void
    {
        Gate::authorize('reponses.ecrire');
        $response = $this->ownResponses()->findOrFail($responseId);
        $this->editingId = $response->id;
        $this->noticeId = $response->notice_id;
        $this->title = $response->title;
        $this->sourceText = (string) $response->source_text;
        $this->file = null;
        $this->linked = [];
        $this->related = null;
        $this->resetValidation();
        $this->drawer = true;
        $this->status = null;
    }

    public function save(): void
    {
        $this->run(VersionTwoController::class, 'storeResponse', [
            'response_id' => $this->editingId,
            'notice_id' => $this->noticeId,
            'title' => $this->title,
            'source_text' => $this->sourceText,
            'file' => $this->file,
        ]);

        $this->file = null;

        if ($this->editingId === null) {
            $this->editingId = $this->ownResponses()->latest('id')->value('id');
        }
    }

    public function delete(int $responseId): void
    {
        Gate::authorize('reponses.supprimer');
        $this->ownResponses()->whereKey($responseId)->delete();
        $this->status = 'La réponse est supprimée.';

        if ($this->editingId === $responseId) {
            $this->editingId = null;
            $this->closeDrawer();
        }
    }

    public function validateResponse(int $responseId): void
    {
        $this->run(VersionTwoController::class, 'validateResponse', [], [
            'response' => BidResponse::query()->findOrFail($responseId),
        ]);
    }

    public function prepareRegistration(int $noticeId): void
    {
        $this->run(VersionTwoController::class, 'prepareRegistration', [], [
            'notice' => Notice::query()->findOrFail($noticeId),
        ]);
    }

    public function updateRegistration(int $registrationId): void
    {
        $row = $this->registers[$registrationId] ?? [];

        $this->run(VersionTwoController::class, 'updateRegistration', [
            'deposited_on' => $row['deposited_on'] ?? null,
            'valid_until' => $row['valid_until'] ?? null,
            'receipt' => $row['receipt'] ?? null,
        ], [
            'registration' => Registration::query()->findOrFail($registrationId),
        ]);
    }

    /**
     * @return list<ListLayout>
     */
    protected function listLayouts(): array
    {
        return [
            ListLayout::make('responses', [
                'title' => ['label' => 'Réponse', 'min' => 16, 'grow' => 2],
                'status' => ['label' => __('ui.status'), 'min' => 6, 'grow' => null],
                'gaps' => ['label' => 'Manques', 'min' => 14, 'grow' => 1.5],
            ], actions: true),
        ];
    }

    /**
     * Responses of the current company: records of other companies stay out of reach.
     *
     * @return Builder<BidResponse>
     */
    private function ownResponses(): Builder
    {
        return BidResponse::query()->where('company_id', app(CompanyDirectory::class)->current()->id);
    }

    /**
     * Re-renders the responses once one was saved from the notice drawer.
     */
    #[On('response-saved')]
    public function refreshResponses(): void {}

    public function render(CompanyDirectory $companies): View
    {
        $company = $companies->current();
        $registrations = Registration::query()->where('company_id', $company->id)->latest('id')->paginate($this->perPageFor('inscriptions'), pageName: 'inscriptions');

        foreach ($registrations as $registration) {
            $this->registers[$registration->id] ??= [
                'deposited_on' => $registration->deposited_on?->toDateString(),
                'valid_until' => $registration->valid_until?->toDateString(),
                'receipt' => $registration->receipt,
            ];
        }

        $responses = BidResponse::query()->where('company_id', $company->id);
        $filtered = Notice::query()->latest('id')->limit(200)->get()->filter(
            fn (Notice $notice) => Rules::registrationNotice($notice->object),
        )->values();
        $page = $this->getPage('candidats');
        $candidatesPerPage = $this->perPageFor('candidats');

        return view('livewire.responses.board', [
            'company' => $company,
            'notices' => Notice::query()->latest('id')->limit(80)->get(),
            'responses' => (clone $responses)->with('notice')->latest('id')->paginate($this->perPageFor('reponses'), pageName: 'reponses'),
            'responseCount' => (clone $responses)->count(),
            'proposedCount' => (clone $responses)->where('status', 'proposee')->count(),
            'validatedCount' => (clone $responses)->where('status', 'validee')->count(),
            'gapCount' => (clone $responses)->get(['gaps'])->filter(fn (BidResponse $response): bool => is_array($response->gaps) && $response->gaps !== [])->count(),
            'registrations' => $registrations,
            'registrationCount' => $registrations->total(),
            'candidates' => new LengthAwarePaginator(
                $filtered->forPage($page, $candidatesPerPage)->values(),
                $filtered->count(),
                $candidatesPerPage,
                $page,
                ['pageName' => 'candidats', 'path' => LengthAwarePaginator::resolveCurrentPath()],
            ),
        ]);
    }
}
