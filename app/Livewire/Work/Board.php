<?php

declare(strict_types=1);

namespace App\Livewire\Work;

use App\Http\Controllers\VersionTwoController;
use App\Livewire\Concerns\CallsPageAction;
use App\Models\Notice;
use App\Models\WorkTask;
use App\Services\Qualification\CompanyDirectory;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class Board extends Component
{
    use CallsPageAction;
    use WithPagination;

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

    public function render(CompanyDirectory $companies): View
    {
        $company = $companies->current();
        $today = now()->timezone(config('vigimarches.timezone'))->toDateString();
        $tasks = WorkTask::query()->where('company_id', $company->id);

        return view('livewire.work.board', [
            'company' => $company,
            'today' => $today,
            'tasks' => (clone $tasks)->with('notice')->orderBy('due_on')->paginate(15, pageName: 'taches'),
            'taskCount' => (clone $tasks)->count(),
            'openCount' => (clone $tasks)->where('status', 'a_faire')->count(),
            'doneCount' => (clone $tasks)->where('status', 'faite')->count(),
            'lateCount' => (clone $tasks)->where('status', 'a_faire')->whereDate('due_on', '<', $today)->count(),
            'notices' => Notice::query()->whereNotNull('deadline_on')->orderBy('deadline_on')->paginate(15, pageName: 'avis'),
        ]);
    }
}
