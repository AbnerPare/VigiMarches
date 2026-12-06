<?php

declare(strict_types=1);

namespace App\Livewire\Drawers;

use App\Http\Controllers\VersionTwoController;
use App\Livewire\Concerns\CallsPageAction;
use App\Models\Notice;
use App\Models\WorkTask;
use App\Services\Qualification\CompanyDirectory;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Work tasks of one notice beside the notice drawer: propose the retro-planning and tick tasks off.
 */
class NoticeTasksPanel extends Component
{
    use CallsPageAction;

    #[Locked]
    public int $noticeId;

    public function mount(int $noticeId): void
    {
        Gate::authorize('travail.ecrire');

        $this->noticeId = Notice::query()->whereKey($noticeId)->value('id') ?? abort(404);
    }

    public function plan(): void
    {
        $this->run(VersionTwoController::class, 'plan', [], [
            'notice' => Notice::query()->findOrFail($this->noticeId),
        ]);
        $this->dispatch('tasks-saved', noticeId: $this->noticeId);
    }

    public function complete(int $taskId): void
    {
        $this->run(VersionTwoController::class, 'completeTask', [], [
            'task' => $this->ownTasks()->findOrFail($taskId),
        ]);
        $this->dispatch('tasks-saved', noticeId: $this->noticeId);
    }

    /**
     * @return Builder<WorkTask>
     */
    private function ownTasks(): Builder
    {
        return WorkTask::query()
            ->where('company_id', app(CompanyDirectory::class)->current()->id)
            ->where('notice_id', $this->noticeId);
    }

    public function render(): View
    {
        Gate::authorize('travail.ecrire');

        $tasks = $this->ownTasks()->orderBy('due_on')->orderBy('id')->get();

        return view('livewire.drawers.notice-tasks-panel', [
            'tasks' => $tasks,
            'doneCount' => $tasks->where('status', 'faite')->count(),
            'today' => CarbonImmutable::now(config('vigimarches.timezone'))->toDateString(),
        ]);
    }
}
