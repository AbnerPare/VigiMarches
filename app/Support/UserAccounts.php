<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Validation\Rule;

/**
 * Validation and persistence shared by every user account form (list drawer and related drawers).
 */
final class UserAccounts
{
    /**
     * Validation rules for the account form fields.
     *
     * @return array<string, list<mixed>>
     */
    public static function rules(?int $userId): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:180', Rule::unique('users', 'email')->ignore($userId)],
            'password' => [$userId === null ? 'required' : 'nullable', 'string', 'min:8'],
            'role' => ['required', 'exists:user_groups,slug'],
            'companyId' => ['nullable', 'exists:companies,id'],
        ];
    }

    /**
     * French messages for the account form fields.
     *
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'name.required' => __('messages.name_required'),
            'email.required' => __('messages.email_required'),
            'email.email' => __('messages.email_invalid'),
            'email.unique' => __('messages.email_taken'),
            'password.required' => __('messages.password_required'),
            'password.min' => __('messages.password_min'),
            'role.required' => __('messages.role_required'),
        ];
    }

    /**
     * Fill and save one account from validated form data.
     *
     * The signed-in user keeps their own group, and the last administrator keeps the administrator group.
     *
     * @param  array{name: string, email: string, password: string, role: string, companyId: string|int|null}  $data
     * @return string|null Error for the group field, or null once saved.
     */
    public static function save(User $user, array $data): ?string
    {
        $ownAccount = $user->exists && $user->is(auth()->user());
        $role = $ownAccount ? (string) $user->roleSlug() : $data['role'];

        if (! $ownAccount && $user->exists && $user->roleSlug() === 'administrateur' && $role !== 'administrateur' && self::administratorCount() <= 1) {
            return __('messages.user_last_admin_role');
        }

        $group = UserGroup::query()->where('slug', $role)->firstOrFail();
        $user->name = trim($data['name']);
        $user->email = trim($data['email']);
        $user->group_id = $group->id;
        $user->setRelation('group', $group);
        $user->company_id = $data['companyId'] === '' || $data['companyId'] === null ? null : (int) $data['companyId'];

        if ($data['password'] !== '') {
            $user->password = $data['password'];
        }

        $user->save();

        return null;
    }

    public static function administratorCount(): int
    {
        return User::query()->where('group_id', UserGroup::idFor(UserRole::Administrateur))->count();
    }
}
