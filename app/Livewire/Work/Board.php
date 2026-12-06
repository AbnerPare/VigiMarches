<?php

declare(strict_types=1);

namespace App\Livewire\Work;

use App\Http\Controllers\VersionTwoController;
use App\Livewire\Concerns\CallsPageAction;
use App\Livewire\Concerns\WithPerPage;
use App\Livewire\Concerns\WithResponsiveLists;
use App\Models\Notice;
use App\Models\WorkTask;
use App\Services\Qualification\CompanyDirectory;
use App\Support\ListLayout;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class Board extends Component
{
    use CallsPageAction;
    use WithPagination;
    use WithPerPage;
    use WithResponsiveLists;

    public function plan(int $noticeId): void
    {
        $this->run(VersionTwoController::class, 'plan', [], [
            'notice' => Notice::query()->findOrFail($noticeId),
        ]);
    }

    public function complete(int $taskId): void
    {
        $this->run(VersionTwoController::class, 'completeTask', [], [
            'task' => WorkTask::query()->findOrFail($taskId),
        ]);
    }

    /**
     * @return list<ListLayout>
     */
    protected function listLayouts(): array
    {
        $canPlan = Gate::allows('travail.ecrire');

        return [
            ListLayout::make('tasks', [
                'folder' => ['label' => __('work.folder'), 'min' => 16, 'grow' => 2.4, 'primary' => true],
                'milestone' => ['label' => __('work.milestone'), 'min' => 10, 'grow' => 1.4, 'primary' => true],
                'date' => ['label' => __('ui.date'), 'min' => 8, 'grow' => null],
                'status' => ['label' => __('ui.status'), 'min' => 6, 'grow' => null],
            ], actions: $canPlan),
            ListLayout::make('plannable', [
                'notice' => ['label' => __('ui.notices'), 'min' => 18, 'grow' => 3],
                'deadline' => ['label' => __('ui.deadline'), 'min' => 9, 'grow' => null],
            ], actions: $canPlan),
        ];
    }

    /**
     * Re-renders the tasks once they were planned or ticked off from the notice drawer.
     */
    #[On('tasks-saved')]
    public function refreshTasks(): void {}

    public function render(CompanyDirectory $companies): View
    {
        $company = $companies->current();
        $today = now()->timezone(config('vigimarches.timezone'))->toDateString();
        $tasks = WorkTask::query()->where('company_id', $company->id);

        return view('livewire.work.board', [
            'company' => $company,
            'today' => $today,
            'tasks' => (clone $tasks)->with('notice')->orderBy('due_on')->paginate($this->perPageFor('taches'), pageName: 'taches'),
            'taskCount' => (clone $tasks)->count(),
            'openCount' => (clone $tasks)->where('status', 'a_faire')->count(),
            'doneCount' => (clone $tasks)->where('status', 'faite')->count(),
            'lateCount' => (clone $tasks)->where('status', 'a_faire')->whereDate('due_on', '<', $today)->count(),
            'notices' => Notice::query()->whereNotNull('deadline_on')->orderBy('deadline_on')->paginate($this->perPageFor('avis_page'), pageName: 'avis_page'),
        ]);
    }
}
