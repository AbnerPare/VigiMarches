<?php

declare(strict_types=1);

namespace App\Livewire\Intelligence;

use App\Livewire\Concerns\WithPerPage;
use App\Livewire\Concerns\WithResponsiveLists;
use App\Models\AiCall;
use App\Models\AiProposal;
use App\Models\Notice;
use App\Services\Ai\AiGateway;
use App\Services\Ai\HybridBudget;
use App\Services\Ai\NoticePrequalifier;
use App\Services\Ai\ProposalDecision;
use App\Services\Qualification\CompanyDirectory;
use App\Support\ListLayout;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * AI workshop: proposals waiting for a person, real consumption and the settings of each model.
 */
class Board extends Component
{
    use WithPagination;
    use WithPerPage;
    use WithResponsiveLists;

    private const TABS = ['propositions', 'consommation', 'reglages'];

    private const STATUSES = [AiProposal::PENDING, AiProposal::ACCEPTED, AiProposal::REJECTED];

    #[Url(as: 'onglet')]
    public string $tab = 'propositions';

    #[Url(as: 'statut')]
    public string $proposalStatus = AiProposal::PENDING;

    public ?string $status = null;

    public function mount(): void
    {
        $this->tab = in_array($this->tab, self::TABS, true) ? $this->tab : 'propositions';
        $this->proposalStatus = in_array($this->proposalStatus, [...self::STATUSES, ''], true) ? $this->proposalStatus : AiProposal::PENDING;
    }

    public function updatedProposalStatus(): void
    {
        $this->resetPage('propositions');
    }

    public function showTab(string $tab): void
    {
        $this->tab = in_array($tab, self::TABS, true) ? $tab : 'propositions';
    }

    public function runPrequalification(NoticePrequalifier $prequalifier, CompanyDirectory $companies): void
    {
        Gate::authorize('intelligence.ecrire');

        $result = $prequalifier->run($companies->current());
        $this->status = trim(__('intelligence.run_result', ['proposed' => $result['proposed'], 'dropped' => $result['dropped']])
            .' '.($result['stopped'] ?? ''));
        $this->tab = 'propositions';
        $this->proposalStatus = AiProposal::PENDING;
    }

    public function accept(int $proposalId, ProposalDecision $decision, CompanyDirectory $companies): void
    {
        Gate::authorize('qualification.valider');

        $proposal = $this->pending($proposalId);
        $decision->accept($proposal, $companies->current(), auth()->user());
        $this->status = __('intelligence.accepted', [
            'status' => $proposal->verdict === AiProposal::KEEP ? 'retenu' : 'écarté',
        ]);
    }

    public function reject(int $proposalId, ProposalDecision $decision, CompanyDirectory $companies): void
    {
        Gate::authorize('qualification.valider');

        $decision->reject($this->pending($proposalId), $companies->current(), auth()->user());
        $this->status = __('intelligence.rejected');
    }

    public function showNotice(int $noticeId): void
    {
        if (Gate::allows('avis.lire') && Notice::query()->whereKey($noticeId)->exists()) {
            $this->dispatch('open-notice', id: $noticeId);
        }
    }

    /**
     * @return list<ListLayout>
     */
    protected function listLayouts(): array
    {
        return [
            ListLayout::make('ai-proposals', [
                'notice' => ['label' => __('intelligence.col_notice'), 'min' => 20, 'grow' => 3, 'primary' => true],
                'verdict' => ['label' => __('intelligence.col_verdict'), 'min' => 7, 'grow' => null],
                'confidence' => ['label' => __('intelligence.col_confidence'), 'min' => 6, 'grow' => null, 'align' => 'end'],
            ], actions: Gate::allows('qualification.valider') && $this->proposalStatus === AiProposal::PENDING),
            ListLayout::make('ai-calls', [
                'date' => ['label' => __('intelligence.col_date'), 'min' => 9, 'grow' => null, 'primary' => true],
                'task' => ['label' => __('intelligence.col_task'), 'min' => 9, 'grow' => 1],
                'model' => ['label' => __('intelligence.col_model'), 'min' => 11, 'grow' => 1],
                'tokens' => ['label' => __('intelligence.col_tokens'), 'min' => 9, 'grow' => null, 'align' => 'end'],
                'cost' => ['label' => __('intelligence.col_cost'), 'min' => 7, 'grow' => null, 'align' => 'end'],
                'outcome' => ['label' => __('intelligence.col_outcome'), 'min' => 6, 'grow' => null],
            ]),
        ];
    }

    public function render(CompanyDirectory $companies, AiGateway $gateway): View
    {
        $company = $companies->current();
        $decided = AiProposal::query()
            ->whereIn('status', [AiProposal::ACCEPTED, AiProposal::REJECTED])
            ->where('decided_at', '>=', now()->subDays(90));
        $decidedCount = (clone $decided)->count();
        $monthCalls = AiCall::query()->where('created_at', '>=', now()->startOfMonth());

        return view('livewire.intelligence.board', [
            'company' => $company,
            'proposals' => AiProposal::query()
                ->with(['notice', 'decider'])
                ->when($this->proposalStatus !== '', fn ($query) => $query->where('status', $this->proposalStatus))
                ->latest('id')
                ->paginate($this->perPageFor('propositions'), pageName: 'propositions'),
            'calls' => (clone $monthCalls)->latest('id')->paginate($this->perPageFor('appels'), pageName: 'appels'),
            'pendingCount' => AiProposal::query()->where('status', AiProposal::PENDING)->count(),
            'acceptance' => $decidedCount === 0 ? null : (int) round((clone $decided)->where('status', AiProposal::ACCEPTED)->count() * 100 / $decidedCount),
            'monthSpent' => $gateway->monthSpent(),
            'companySpent' => (int) (clone $monthCalls)->sum('cost_millionths'),
            'ceiling' => $gateway->ceilingMillionths(),
            'today' => ['flash' => $gateway->callsToday('flash'), 'haiku' => $gateway->callsToday('haiku')],
            'limits' => ['flash' => $gateway->dailyLimit('flash'), 'haiku' => $gateway->dailyLimit('haiku')],
            'keys' => [
                'flash' => filled(config('vigimarches.ai.flash.key')),
                'haiku' => filled(config('vigimarches.ai.haiku.key')),
            ],
            'projection' => HybridBudget::project(Notice::query()->count()),
        ]);
    }

    private function pending(int $proposalId): AiProposal
    {
        return AiProposal::query()->where('status', AiProposal::PENDING)->findOrFail($proposalId);
    }
}
