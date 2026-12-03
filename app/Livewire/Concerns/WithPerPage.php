<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Support\PerPage;

/**
 * Rows per page chosen in x-ui.pagination, one value per paginator (page name).
 *
 * Requires WithPagination on the same component.
 */
trait WithPerPage
{
    /** @var array<string, int> */
    public array $perPage = [];

    /**
     * Rows per page for one paginator; also seeds the value shown by the selector.
     */
    public function perPageFor(string $pageName): int
    {
        return $this->perPage[$pageName] = PerPage::normalize($this->perPage[$pageName] ?? PerPage::DEFAULT);
    }

    /**
     * Keep only allowed values and go back to the first page of the changed list.
     */
    public function updatedPerPage(mixed $value, ?string $key = null): void
    {
        if ($key === null) {
            $sizes = [];
            foreach (is_array($value) ? $value : [] as $name => $size) {
                if (PerPage::isPageName($name)) {
                    $sizes[$name] = PerPage::normalize($size);
                }
            }
            $this->perPage = $sizes;

            return;
        }

        if (! PerPage::isPageName($key)) {
            unset($this->perPage[$key]);

            return;
        }

        $this->perPage[$key] = PerPage::normalize($value);
        $this->resetPage($key);
    }
}
