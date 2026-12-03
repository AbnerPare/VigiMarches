<?php

declare(strict_types=1);

namespace App\Livewire\Subscribers;

use App\Http\Controllers\VersionThreeController;
use App\Livewire\Concerns\CallsPageAction;
use App\Livewire\Concerns\WithPerPage;
use App\Livewire\Concerns\WithRecordDrawer;
use App\Models\Notice;
use App\Models\Subscriber;
use App\Models\SubscriberAlert;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class Board extends Component
{
    use CallsPageAction;
    use WithPagination;
    use WithPerPage;
    use WithRecordDrawer;

    public ?int $editingId = null;

    public ?int $noticeId = null;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $domains = '';

    public string $regions = '';

    public function mount(): void
    {
        $this->openFromQuery('abonne', function (int $id): void {
            if (Subscriber::query()->whereKey($id)->exists()) {
                $this->edit($id);
            }
        });
    }

    public function create(): void
    {
        Gate::authorize('abonnes.ecrire');
        $this->reset('editingId', 'noticeId', 'name', 'email', 'phone', 'domains', 'regions', 'linked', 'related');
        $this->resetValidation();
        $this->drawer = true;
        $this->status = null;
    }

    public function edit(int $subscriberId): void
    {
        Gate::authorize('abonnes.ecrire');
        $subscriber = Subscriber::query()->findOrFail($subscriberId);
        $this->editingId = $subscriber->id;
        $this->noticeId = null;
        $this->name = $subscriber->name;
        $this->email = $subscriber->email;
        $this->phone = (string) $subscriber->phone;
        $this->domains = implode("\n", $subscriber->domains ?? []);
        $this->regions = implode("\n", $subscriber->regions ?? []);
        $this->linked = [];
        $this->related = null;
        $this->resetValidation();
        $this->drawer = true;
        $this->status = null;
    }

    public function save(): void
    {
        $this->run(VersionThreeController::class, 'storeSubscriber', [
            'subscriber_id' => $this->editingId,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'domains' => $this->domains,
            'regions' => $this->regions,
        ]);

        if ($this->editingId === null && $this->getErrorBag()->isEmpty()) {
            $this->editingId = Subscriber::query()->where('email', $this->email)->value('id');
        }
    }

    public function delete(int $subscriberId): void
    {
        Gate::authorize('abonnes.supprimer');
        Subscriber::query()->whereKey($subscriberId)->delete();
        $this->status = 'L’abonné est supprimé.';

        if ($this->editingId === $subscriberId) {
            $this->editingId = null;
            $this->closeDrawer();
        }
    }

    public function validateSubscriber(int $subscriberId): void
    {
        $this->run(VersionThreeController::class, 'validateSubscriber', [], [
            'subscriber' => Subscriber::query()->findOrFail($subscriberId),
        ]);
    }

    public function prepareAlert(): void
    {
        if ($this->editingId === null) {
            return;
        }

        $this->run(VersionThreeController::class, 'prepareSubscriberAlert', [
            'subscriber_id' => $this->editingId,
            'notice_id' => $this->noticeId,
        ]);
    }

    public function releaseAlert(int $alertId): void
    {
        $this->run(VersionThreeController::class, 'releaseSubscriberAlert', [], [
            'alert' => SubscriberAlert::query()->findOrFail($alertId),
        ]);
    }

    public function deleteAlert(int $alertId): void
    {
        Gate::authorize('abonnes.supprimer');
        SubscriberAlert::query()->where('subscriber_id', $this->editingId)->whereKey($alertId)->delete();
        $this->status = 'L’alerte est supprimée.';
    }

    public function render(): View
    {
        $subscriber = $this->editingId ? Subscriber::query()->find($this->editingId) : null;

        return view('livewire.subscribers.board', [
            'subscribers' => Subscriber::query()->with('alerts.notice')->latest('id')->paginate($this->perPageFor('abonnes'), pageName: 'abonnes'),
            'notices' => Notice::query()->latest('id')->limit(40)->get(),
            'subscriber' => $subscriber,
            'alerts' => $subscriber ? $subscriber->alerts()->with('notice')->latest('id')->get() : collect(),
        ]);
    }
}
