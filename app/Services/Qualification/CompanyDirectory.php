<?php

namespace App\Services\Qualification;

use App\Models\Company;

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
