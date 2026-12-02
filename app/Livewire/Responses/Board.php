<?php

declare(strict_types=1);

namespace App\Livewire\Responses;

use App\Http\Controllers\VersionTwoController;
use App\Livewire\Concerns\CallsPageAction;
use App\Models\BidResponse;
use App\Models\Notice;
use App\Models\Registration;
use App\Services\Qualification\CompanyDirectory;
use App\Services\Suite\Rules;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class Board extends Component
{
    use CallsPageAction;
    use WithFileUploads;
    use WithPagination;

    public string|int|null $noticeId = null;

    public string $title = '';

    public string $sourceText = '';

    public mixed $file = null;

    /** @var array<int, array{deposited_on: ?string, valid_until: ?string, receipt: ?string}> */
    public array $registers = [];

    public function save(): void
    {
        $this->run(VersionTwoController::class, 'storeResponse', [
            'notice_id' => $this->noticeId,
            'title' => $this->title,
            'source_text' => $this->sourceText,
            'file' => $this->file,
        ]);

        $this->reset('noticeId', 'title', 'sourceText', 'file');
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

    public function render(CompanyDirectory $companies): View
    {
        $company = $companies->current();
        $registrations = Registration::query()->where('company_id', $company->id)->latest('id')->paginate(15, pageName: 'inscriptions');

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

        return view('livewire.responses.board', [
            'company' => $company,
            'notices' => Notice::query()->latest('id')->limit(80)->get(),
            'responses' => (clone $responses)->with('notice')->latest('id')->paginate(15, pageName: 'reponses'),
            'responseCount' => (clone $responses)->count(),
            'proposedCount' => (clone $responses)->where('status', 'proposee')->count(),
            'validatedCount' => (clone $responses)->where('status', 'validee')->count(),
            'gapCount' => (clone $responses)->get(['gaps'])->filter(fn (BidResponse $response): bool => is_array($response->gaps) && $response->gaps !== [])->count(),
            'registrations' => $registrations,
            'registrationCount' => $registrations->total(),
            'candidates' => new LengthAwarePaginator(
                $filtered->forPage($page, 15)->values(),
                $filtered->count(),
                15,
                $page,
                ['pageName' => 'candidats', 'path' => LengthAwarePaginator::resolveCurrentPath()],
            ),
        ]);
    }
}
