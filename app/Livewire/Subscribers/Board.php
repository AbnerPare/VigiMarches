<?php

declare(strict_types=1);

namespace App\Livewire\Subscribers;

use App\Http\Controllers\VersionThreeController;
use App\Livewire\Concerns\CallsPageAction;
use App\Models\Notice;
use App\Models\Subscriber;
use App\Models\SubscriberAlert;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class Board extends Component
{
    use CallsPageAction;
    use WithPagination;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $domains = '';

    public string $regions = '';

    /** @var array<int, string|int|null> */
    public array $chosen = [];

    public function save(): void
    {
        $this->run(VersionThreeController::class, 'storeSubscriber', [
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'domains' => $this->domains,
            'regions' => $this->regions,
        ]);

        $this->reset('name', 'email', 'phone', 'domains', 'regions');
    }

    public function validateSubscriber(int $subscriberId): void
    {
        $this->run(VersionThreeController::class, 'validateSubscriber', [], [
            'subscriber' => Subscriber::query()->findOrFail($subscriberId),
        ]);
    }

    public function prepareAlert(int $subscriberId): void
    {
        $this->run(VersionThreeController::class, 'prepareSubscriberAlert', [
            'subscriber_id' => $subscriberId,
            'notice_id' => $this->chosen[$subscriberId] ?? null,
        ]);
    }

    public function releaseAlert(int $alertId): void
    {
        $this->run(VersionThreeController::class, 'releaseSubscriberAlert', [], [
            'alert' => SubscriberAlert::query()->findOrFail($alertId),
        ]);
    }

    public function render(): View
    {
        return view('livewire.subscribers.board', [
            'subscribers' => Subscriber::query()->with('alerts.notice')->latest('id')->paginate(15, pageName: 'abonnes'),
            'notices' => Notice::query()->latest('id')->limit(40)->get(),
        ]);
    }
}
