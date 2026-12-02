<?php

namespace App\Services\Qualification;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class CompanyDirectory
{
    public function filinfo(): Company
    {
        $definition = config('vigimarches.companies.0');
        $company = Company::query()->firstOrCreate(
            ['slug' => $definition['slug']],
            [
                'name' => $definition['name'],
                'schema_name' => $definition['schema_name'],
                'profile' => $definition['profile'],
            ],
        );

        if ($company->profile === null) {
            $company->profile = $definition['profile'];
            $company->save();
        }

        return $company;
    }

    /**
     * @return Collection<int, Company>
     */
    public function choices(?User $user): Collection
    {
        $this->filinfo();

        $query = Company::query()->orderBy('id');

        if ($user !== null && ! in_array($user->roleSlug(), [UserRole::Administrateur->value, UserRole::Responsable->value], true) && $user->company_id !== null) {
            $query->whereKey($user->company_id);
        }

        return $query->get();
    }

    public function current(): Company
    {
        $choices = $this->choices(auth()->user());
        $selected = (int) session('vigimarches.company_id');
        $company = $choices->firstWhere('id', $selected);

        return $company ?? $choices->firstWhere('slug', 'filinfo') ?? $choices->first() ?? $this->filinfo();
    }

    /**
     * @param  array<string, mixed>  $profile
     */
    public function saveProfile(Company $company, array $profile): void
    {
        $company->profile = $profile;
        $company->save();
    }

    /**
     * @return list<string>
     */
    public function lines(?string $value): array
    {
        $lines = preg_split('/\r\n|\r|\n/', (string) $value) ?: [];

        return array_values(array_unique(array_filter(array_map(
            fn ($line) => trim($line),
            $lines,
        ), fn ($line) => $line !== '')));
    }
}
