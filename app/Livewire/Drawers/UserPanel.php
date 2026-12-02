<?php

declare(strict_types=1);

namespace App\Livewire\Drawers;

use App\Models\Company;
use App\Models\User;
use App\Models\UserGroup;
use App\Support\UserAccounts;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Related drawer editing one user account, opened from another drawer (e.g. group members).
 */
class UserPanel extends Component
{
    #[Locked]
    public int $userId;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $role = '';

    public string|int|null $companyId = null;

    public ?string $status = null;

    public function mount(int $userId): void
    {
        Gate::authorize('comptes.ecrire');

        $user = User::query()->findOrFail($userId);
        $this->userId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->role = (string) $user->roleSlug();
        $this->companyId = $user->company_id;
    }

    public function save(): void
    {
        Gate::authorize('comptes.ecrire');

        $this->validate(UserAccounts::rules($this->userId), UserAccounts::messages());

        $error = UserAccounts::save(User::query()->findOrFail($this->userId), [
            'name' => $this->name,
            'email' => $this->email,
            'password' => $this->password,
            'role' => $this->role,
            'companyId' => $this->companyId,
        ]);

        if ($error !== null) {
            $this->addError('role', $error);

            return;
        }

        $this->password = '';
        $this->status = __('messages.user_saved');
        $this->dispatch('related-saved', type: 'user', id: $this->userId);
    }

    public function render(): View
    {
        Gate::authorize('comptes.ecrire');

        $user = User::query()->with('group')->findOrFail($this->userId);

        return view('livewire.drawers.user-panel', [
            'user' => $user,
            'roles' => UserGroup::query()->orderBy('name')->get(),
            'companies' => Company::query()->orderBy('name')->get(),
            'ownAccount' => $user->is(auth()->user()),
        ]);
    }
}
