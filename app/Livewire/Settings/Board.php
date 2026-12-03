<?php

declare(strict_types=1);

namespace App\Livewire\Settings;

use App\Enums\UserRole;
use App\Livewire\Concerns\WithPerPage;
use App\Livewire\Concerns\WithResponsiveLists;
use App\Models\Company;
use App\Models\User;
use App\Models\UserGroup;
use App\Support\Access;
use App\Support\DrawerStack;
use App\Support\GroupGrants;
use App\Support\ListLayout;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Settings hub: user groups, their permissions and the permission catalogue.
 */
class Board extends Component
{
    use WithPagination;
    use WithPerPage;
    use WithResponsiveLists;

    /** Sections reachable from the hub cards or the URL. */
    private const SECTIONS = ['hub', 'groups', 'permissions'];

    /** Drawers that can open beside the group drawer. */
    private const LINKED = ['permissions', 'users'];

    #[Url(as: 'vue', except: 'hub')]
    public string $section = 'hub';

    public string $permSearch = '';

    public string $permModule = '';

    public bool $drawer = false;

    /** @var list<string> */
    public array $linked = [];

    /**
     * Record opened from a linked drawer, shown in its own drawer on the left.
     *
     * @var array{type: string, id: int}|null
     */
    public ?array $related = null;

    public string $search = '';

    public string $usage = '';

    public string $name = '';

    public ?int $editingId = null;

    public ?int $selectedGroupId = null;

    /** @var array<string, array<string, bool>> */
    public array $grants = [];

    public ?string $status = null;

    public function mount(): void
    {
        Gate::authorize('parametres.lire');

        $legacyCreate = $this->section === 'form';

        if (! in_array($this->section, self::SECTIONS, true)) {
            $this->section = in_array($this->section, ['form', 'drawer'], true) ? 'groups' : 'hub';
        }

        $this->selectedGroupId = UserGroup::query()->where('slug', UserRole::Administrateur->value)->value('id')
            ?? UserGroup::query()->orderBy('id')->value('id');
        $this->loadGrants();

        if ($legacyCreate && Gate::allows('parametres.ecrire')) {
            $this->create();
        }

        $groupId = request()->integer('groupe');

        if (! $legacyCreate && $groupId > 0 && UserGroup::query()->whereKey($groupId)->exists()) {
            $this->section = $this->section === 'hub' ? 'groups' : $this->section;
            $this->openGroup($groupId);
        }
    }

    /**
     * Open one hub section.
     */
    public function show(string $section): void
    {
        Gate::authorize('parametres.lire');

        $this->section = in_array($section, self::SECTIONS, true) ? $section : 'hub';
        $this->status = null;
        $this->closeDrawer();
    }

    public function updatingPermSearch(): void
    {
        $this->resetPage('permissions');
    }

    public function updatingPermModule(): void
    {
        $this->resetPage('permissions');
    }

    public function create(): void
    {
        Gate::authorize('parametres.ecrire');

        $this->editingId = null;
        $this->name = '';
        $this->linked = [];
        $this->related = null;
        $this->resetValidation();
        $this->section = $this->section === 'hub' ? 'groups' : $this->section;
        $this->drawer = true;
        $this->status = null;
    }

    public function edit(int $groupId): void
    {
        Gate::authorize('parametres.ecrire');

        $group = UserGroup::query()->findOrFail($groupId);
        $this->openGroup($group->id);
    }

    public function openGroup(int $groupId): void
    {
        Gate::authorize('parametres.lire');

        $group = UserGroup::query()->findOrFail($groupId);
        $this->editingId = $group->id;
        $this->name = $group->name;
        $this->selectedGroupId = $group->id;
        $this->linked = [];
        $this->related = null;
        $this->resetValidation();
        $this->section = $this->section === 'hub' ? 'groups' : $this->section;
        $this->drawer = true;
        $this->status = null;
        $this->loadGrants();
    }

    /**
     * Close the group drawer and every linked drawer.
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
        Gate::authorize('parametres.lire');

        if (! in_array($panel, self::LINKED, true) || $this->editingId === null) {
            return;
        }

        if (in_array($panel, $this->linked, true)) {
            $this->closeLinked($panel);

            return;
        }

        $this->pushLinked($panel);
    }

    /**
     * Open a linked drawer within DrawerStack::MAX; the member drawer closes first when room is short.
     */
    private function pushLinked(string $panel): void
    {
        $this->linked = DrawerStack::open($this->linked, $panel);

        if ($this->related !== null && 1 + count($this->linked) + 1 > DrawerStack::MAX) {
            $this->related = null;
        }

        if (! in_array('users', $this->linked, true)) {
            $this->related = null;
        }
    }

    public function closeLinked(string $panel): void
    {
        $this->linked = array_values(array_diff($this->linked, [$panel]));

        if ($panel === 'users') {
            $this->related = null;
        }
    }

    /**
     * Open one member of the edited group in its own drawer.
     */
    public function openRelated(string $type, int $id): void
    {
        Gate::authorize('comptes.ecrire');

        $isMember = $type === 'user'
            && $this->editingId !== null
            && User::query()->whereKey($id)->where('group_id', $this->editingId)->exists();

        if (! $isMember) {
            return;
        }

        $this->related = ['type' => $type, 'id' => $id];
        $this->linked = DrawerStack::trim($this->linked, 1, ['users']);
    }

    public function closeRelated(): void
    {
        $this->related = null;
    }

    /**
     * Refresh members and counts after a related drawer saved.
     */
    #[On('related-saved')]
    public function relatedSaved(): void
    {
        $this->loadGrants();

        $stillMember = $this->related !== null
            && User::query()->whereKey($this->related['id'])->where('group_id', $this->editingId)->exists();

        if (! $stillMember) {
            $this->related = null;
        }
    }

    /**
     * Open the group drawer with one linked drawer beside it.
     */
    private function openWithLinked(int $groupId, string $panel): void
    {
        if (! $this->drawer || $this->editingId !== $groupId) {
            $this->openGroup($groupId);
        }

        if (! in_array($panel, $this->linked, true)) {
            $this->pushLinked($panel);
        }
    }

    public function saveGroup(): void
    {
        Gate::authorize('parametres.ecrire');

        $this->validate(['name' => ['required', 'string', 'max:80']]);

        $group = $this->editingId === null
            ? new UserGroup
            : UserGroup::query()->findOrFail($this->editingId);

        $slug = $group->exists ? $group->slug : $this->uniqueSlug($this->name);

        if (! $group->exists && UserGroup::query()->where('slug', $slug)->exists()) {
            $this->addError('name', __('messages.group_exists'));

            return;
        }

        $group->fill([
            'name' => trim($this->name),
            'slug' => $slug,
            'protected' => $group->exists ? $group->protected : false,
        ])->save();

        Access::forget();
        $this->status = $this->editingId === null ? __('messages.group_created') : __('messages.group_saved');
        $this->editingId = $group->id;
        $this->selectedGroupId = $group->id;
        $this->loadGrants();
    }

    public function deleteGroup(int $groupId): void
    {
        Gate::authorize('parametres.supprimer');

        $group = UserGroup::query()->findOrFail($groupId);

        if ($group->isPermanent()) {
            $this->status = __($group->protected ? 'messages.group_admin_locked' : 'messages.group_signup_locked');

            return;
        }

        $used = User::query()->where('group_id', $group->id)->exists();

        if ($used) {
            $this->status = __('messages.group_in_use');

            return;
        }

        $group->delete();
        Access::forget();

        if ($this->selectedGroupId === $groupId) {
            $this->selectedGroupId = UserGroup::query()->where('slug', UserRole::Administrateur->value)->value('id');
            $this->loadGrants();
        }

        $this->status = __('messages.group_deleted');
        $this->section = 'groups';

        if ($this->editingId === $groupId) {
            $this->editingId = null;
            $this->closeDrawer();
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage('groupes');
    }

    public function updatingUsage(): void
    {
        $this->resetPage('groupes');
    }

    /**
     * Open a group with its permissions drawer.
     */
    public function selectGroup(int $groupId): void
    {
        Gate::authorize('parametres.lire');

        $this->openWithLinked($groupId, 'permissions');
    }

    /**
     * Open a group with its members drawer.
     */
    public function showMembers(int $groupId): void
    {
        Gate::authorize('parametres.lire');

        $this->openWithLinked($groupId, 'users');
    }

    public function updatedSelectedGroupId(): void
    {
        $this->loadGrants();
    }

    public function savePermissions(): void
    {
        Gate::authorize('parametres.ecrire');

        $group = UserGroup::query()->findOrFail($this->selectedGroupId);

        GroupGrants::save($group, $this->grants);
        $this->loadGrants();
        $this->status = $group->protected
            ? __('messages.group_admin_permissions')
            : __('messages.permissions_saved');
    }

    /**
     * @return list<ListLayout>
     */
    protected function listLayouts(): array
    {
        return [
            ListLayout::make('permissions', [
                'module' => ['label' => __('screens.permission'), 'min' => 10],
                'action' => ['label' => __('screens.capability'), 'min' => 8],
                'section' => ['label' => __('screens.section'), 'min' => 8],
                'groups' => ['label' => __('ui.groups'), 'min' => 12, 'grow' => 1.6],
            ]),
            ListLayout::make('groups', [
                'name' => ['label' => __('ui.group'), 'min' => 12, 'grow' => 2],
                'accounts' => ['label' => __('ui.accounts'), 'min' => 6],
                'permissions' => ['label' => __('ui.permissions'), 'min' => 6],
            ], actions: true),
        ];
    }

    public function render(): View
    {
        Gate::authorize('parametres.lire');

        $term = '%'.mb_strtolower($this->search).'%';
        $groups = UserGroup::query()
            ->withCount('permissions')
            ->when($this->search !== '', fn ($query) => $query->whereRaw('lower(name) like ?', [$term]))
            ->when($this->usage === 'with', fn ($query) => $query->whereHas('users'))
            ->when($this->usage === 'without', fn ($query) => $query->whereDoesntHave('users'))
            ->orderBy('name');

        $catalogueSize = count(Access::modules()) * count(Access::actions());

        return view('livewire.settings.board', [
            'hub' => [
                'groupCount' => UserGroup::query()->count(),
                'permissionCount' => $catalogueSize,
                'userCount' => User::query()->count(),
                'companyCount' => Company::query()->count(),
            ],
            'permissionRows' => $this->section === 'permissions' ? $this->permissionRows() : null,
            'groups' => (clone $groups)->paginate($this->perPageFor('groupes'), pageName: 'groupes'),
            'modules' => Access::modules(),
            'moduleGroups' => Access::moduleGroups(),
            'actions' => Access::actions(),
            'counts' => User::query()->selectRaw('group_id, count(*) as total')->groupBy('group_id')->pluck('total', 'group_id'),
            'selected' => UserGroup::query()->withCount(['permissions', 'users'])->find($this->selectedGroupId),
            'members' => User::query()->where('group_id', $this->selectedGroupId)->orderBy('name')->get(['id', 'name', 'email']),
        ]);
    }

    private function loadGrants(): void
    {
        $this->grants = GroupGrants::load(UserGroup::query()->find($this->selectedGroupId));
    }

    /**
     * Every module × action pair with the groups that hold it, filtered and paginated.
     */
    private function permissionRows(): LengthAwarePaginator
    {
        $matrix = Access::matrix();
        $groups = UserGroup::query()->orderBy('name')->get(['id', 'name', 'slug']);
        $modules = Access::modules();
        $actions = Access::actions();
        $term = mb_strtolower(trim($this->permSearch));
        $rows = [];

        foreach (Access::moduleGroups() as $groupKey => $moduleKeys) {
            if ($this->permModule !== '' && $this->permModule !== $groupKey) {
                continue;
            }

            foreach ($moduleKeys as $module) {
                foreach ($actions as $action => $actionLabel) {
                    $holders = $groups
                        ->filter(fn (UserGroup $group): bool => in_array($module.'.'.$action, $matrix[$group->slug] ?? [], true))
                        ->map(fn (UserGroup $group): array => ['id' => $group->id, 'name' => $group->name])
                        ->values()
                        ->all();
                    $row = [
                        'key' => $module.'.'.$action,
                        'module' => $modules[$module] ?? $module,
                        'action' => $actionLabel,
                        'section' => __('nav.groups.'.$groupKey),
                        'holders' => $holders,
                    ];
                    $haystack = mb_strtolower($row['module'].' '.$row['action'].' '.$row['section'].' '.implode(' ', array_column($holders, 'name')));

                    if ($term === '' || str_contains($haystack, $term)) {
                        $rows[] = $row;
                    }
                }
            }
        }

        $perPage = $this->perPageFor('permissions');
        $page = max(1, $this->getPage('permissions'));
        $lastPage = max(1, (int) ceil(count($rows) / $perPage));
        $page = min($page, $lastPage);

        return new LengthAwarePaginator(
            array_slice($rows, ($page - 1) * $perPage, $perPage),
            count($rows),
            $perPage,
            $page,
            ['pageName' => 'permissions'],
        );
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $base = $base === '' ? 'groupe' : $base;
        $slug = $base;
        $suffix = 2;

        while (UserGroup::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
