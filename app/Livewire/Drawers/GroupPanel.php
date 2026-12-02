<?php

declare(strict_types=1);

namespace App\Livewire\Drawers;

use App\Models\UserGroup;
use App\Support\Access;
use App\Support\GroupGrants;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Related drawer editing one user group and its permissions, opened from another drawer (e.g. a user's group).
 */
class GroupPanel extends Component
{
    #[Locked]
    public int $groupId;

    public string $name = '';

    /** @var array<string, array<string, bool>> */
    public array $grants = [];

    public ?string $status = null;

    public function mount(int $groupId): void
    {
        Gate::authorize('parametres.lire');

        $group = UserGroup::query()->findOrFail($groupId);
        $this->groupId = $group->id;
        $this->name = $group->name;
        $this->grants = GroupGrants::load($group);
    }

    public function save(): void
    {
        Gate::authorize('parametres.ecrire');

        $this->validate(['name' => ['required', 'string', 'max:80']]);

        $group = UserGroup::query()->findOrFail($this->groupId);
        $group->name = trim($this->name);
        $group->save();

        GroupGrants::save($group, $this->grants);

        $this->grants = GroupGrants::load($group->refresh());
        $this->status = $group->protected ? __('messages.group_admin_permissions') : __('messages.group_saved');
        $this->dispatch('related-saved', type: 'group', id: $this->groupId);
    }

    public function render(): View
    {
        Gate::authorize('parametres.lire');

        return view('livewire.drawers.group-panel', [
            'group' => UserGroup::query()->withCount('users')->findOrFail($this->groupId),
            'modules' => Access::modules(),
            'moduleGroups' => Access::moduleGroups(),
            'actions' => Access::actions(),
            'canWrite' => Gate::allows('parametres.ecrire'),
        ]);
    }
}
