<?php

declare(strict_types=1);

namespace App\Support;

use App\Services\Qualification\CompanyDirectory;

/**
 * Company chosen by the signed-in user, resolved once per request.
 * Commands and queued jobs have no user: they work on every company explicitly.
 */
final class CurrentCompany
{
    /** @var array<string, int> */
    private array $resolved = [];

    public function __construct(private CompanyDirectory $companies) {}

    public function id(): ?int
    {
        $user = auth()->user();

        if ($user === null) {
            return null;
        }

        $key = $user->getAuthIdentifier().'|'.(int) session('vigimarches.company_id');

        return $this->resolved[$key] ??= (int) $this->companies->current()->id;
    }
}
