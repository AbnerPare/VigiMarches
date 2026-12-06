<?php

declare(strict_types=1);

namespace App\Livewire\Accounts;

use App\Livewire\Concerns\WithPerPage;
use App\Livewire\Concerns\WithResponsiveLists;
use App\Models\Company;
use App\Models\User;
use App\Models\UserGroup;
use App\Services\Security\TwoFactor;
use App\Support\GroupGrants;
use App\Support\ListLayout;
use App\Support\UserAccounts;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * User accounts: list, create / edit drawer, the linked group drawer and the related group drawer.
 */
class Board extends Component
{
    use WithPagination;
    use WithPerPage;
    use WithResponsiveLists;

    /** Drawers that can open beside the user drawer. */
    private const LINKED = ['group'];

    public bool $drawer = false;

    /** @var list<string> */
    public array $linked = [];

    /**
     * Record opened from a linked drawer, shown in its own drawer on the left.
     *
     * @var array{type: string, id: int}|null
     */
    public ?array $related = null;

    public ?int $editingId = null;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $role = 'lecteur';

    public string|int|null $companyId = null;

    public string $search = '';

    public string $group = '';

    public ?string $status = null;

    /**
     * Open the drawer of the account given by ?compte= (link from another drawer).
     */
    public function mount(): void
    {
        $userId = request()->integer('compte');

        if ($userId > 0 && Gate::allows('comptes.ecrire') && User::query()->whereKey($userId)->exists()) {
            $this->edit($userId);
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingGroup(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        Gate::authorize('comptes.ecrire');

        $this->reset('editingId', 'name', 'email', 'password', 'companyId', 'linked', 'related');
        $this->resetValidation();
        $this->role = 'lecteur';
        $this->drawer = true;
        $this->status = null;
    }

    public function edit(int $userId): void
    {
        Gate::authorize('comptes.ecrire');

        $user = User::query()->findOrFail($userId);
        $this->editingId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->password = '';
        $this->role = (string) $user->roleSlug();
        $this->companyId = $user->company_id;
        $this->linked = [];
        $this->related = null;
        $this->resetValidation();
        $this->drawer = true;
        $this->status = null;
    }

    /**
     * Close the user drawer and every linked drawer.
     */
    public function closeDrawer(): void
    {
        $this->drawer = false;
        $this->linked = [];
        $this->related = null;
        $this->resetValidation();
    }

    /**
     * Open or close one linked drawer from the actions rail.
     */
    public function toggleLinked(string $panel): void
    {
        Gate::authorize('comptes.lire');

        if (! in_array($panel, self::LINKED, true) || $this->editingId === null) {
            return;
        }

        if (in_array($panel, $this->linked, true)) {
            $this->closeLinked($panel);

            return;
        }

        $this->linked[] = $panel;
    }

    public function closeLinked(string $panel): void
    {
        $this->linked = array_values(array_diff($this->linked, [$panel]));

        if ($panel === 'group') {
            $this->related = null;
        }
    }

    /**
     * Open the group of the edited account in its own drawer.
     */
    public function openRelated(string $type, int $id): void
    {
        Gate::authorize('parametres.lire');

        if ($type !== 'group' || ! UserGroup::query()->whereKey($id)->exists()) {
            return;
        }

        $this->related = ['type' => $type, 'id' => $id];
    }

    public function closeRelated(): void
    {
        $this->related = null;
    }

    /**
     * Refresh the list and the linked drawers after a related drawer saved.
     */
    #[On('related-saved')]
    public function relatedSaved(): void
    {
        $this->resetValidation();
    }

    public function save(): void
    {
        Gate::authorize('comptes.ecrire');

        $this->validate(UserAccounts::rules($this->editingId), UserAccounts::messages());

        $user = $this->editingId === null
            ? new User
            : User::query()->findOrFail($this->editingId);

        $error = UserAccounts::save($user, [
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

        $this->status = $this->editingId === null ? __('messages.user_created') : __('messages.user_saved');
        $this->editingId = $user->id;
        $this->password = '';

        if ($this->related !== null && $this->related['id'] !== $user->group_id) {
            $this->related = null;
        }
    }

    public function delete(int $userId): void
    {
        Gate::authorize('comptes.supprimer');

        $user = User::query()->findOrFail($userId);

        if ($user->is(auth()->user())) {
            $this->status = __('messages.user_self');

            return;
        }

        if ($user->roleSlug() === 'administrateur' && UserAccounts::administratorCount() <= 1) {
            $this->status = __('messages.user_last_admin');

            return;
        }

        $user->delete();
        $this->status = __('messages.user_deleted');

        if ($this->editingId === $userId) {
            $this->editingId = null;
            $this->closeDrawer();
        }
    }

    /**
     * Removes the second factor of another account (lost phone): the person sets it up again at the next login.
     */
    public function resetTwoFactor(int $userId, TwoFactor $twoFactor): void
    {
        Gate::authorize('comptes.ecrire');

        $user = User::query()->findOrFail($userId);

        if ($user->is(auth()->user())) {
            $this->status = __('Votre propre double authentification se gère dans la page Sécurité.');

            return;
        }

        $twoFactor->disable($user);
        $this->status = __('La double authentification de :name est réinitialisée. Elle sera configurée à nouveau à la prochaine connexion.', ['name' => $user->name]);
    }

    /**
     * @return list<ListLayout>
     */
    protected function listLayouts(): array
    {
        return [
            ListLayout::make('users', [
                'name' => ['label' => __('ui.name'), 'min' => 10, 'grow' => 1.2],
                'email' => ['label' => __('ui.email'), 'min' => 12, 'grow' => 1.4],
                'group' => ['label' => __('ui.group'), 'min' => 8],
                'company' => ['label' => __('ui.company'), 'min' => 8],
            ], actions: Gate::any(['comptes.ecrire', 'comptes.supprimer'])),
        ];
    }

    public function render(): View
    {
        Gate::authorize('comptes.lire');

        $term = '%'.mb_strtolower($this->search).'%';
        $users = User::query()
            ->with(['company', 'group'])
            ->when($this->search !== '', function ($query) use ($term): void {
                $query->where(function ($query) use ($term): void {
                    $query->whereRaw('lower(name) like ?', [$term])
                        ->orWhereRaw('lower(email) like ?', [$term]);
                });
            })
            ->when($this->group !== '', fn ($query) => $query->whereRelation('group', 'slug', $this->group))
            ->orderBy('name')
            ->paginate($this->perPageFor('utilisateurs'), pageName: 'utilisateurs');

        $editingUser = $this->drawer && $this->editingId !== null
            ? User::query()->with(['company', 'group'])->find($this->editingId)
            : null;

        return view('livewire.accounts.board', [
            'users' => $users,
            'roles' => UserGroup::query()->orderBy('name')->get(),
            'companies' => Company::query()->orderBy('name')->get(),
            'ownId' => auth()->id(),
            'editingUser' => $editingUser,
            'groupGrants' => $editingUser !== null ? GroupGrants::summary((string) $editingUser->roleSlug()) : [],
        ]);
    }
}
