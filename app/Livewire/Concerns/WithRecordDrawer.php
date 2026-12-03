<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Support\DrawerStack;
use App\Support\NoticeRelations;

/**
 * Shared drawer state: the main record, one or more linked panels, and a related record opened beside them.
 */
trait WithRecordDrawer
{
    public bool $drawer = false;

    /** @var list<string> */
    public array $linked = [];

    /**
     * @var array{type: string, id: int}|null
     */
    public ?array $related = null;

    public function closeDrawer(): void
    {
        $this->drawer = false;
        $this->linked = [];
        $this->related = null;
        $this->resetValidation();
    }

    public function toggleLinked(string $panel): void
    {
        if (in_array($panel, $this->linked, true)) {
            $this->closeLinked($panel);

            return;
        }

        $this->linked = DrawerStack::open($this->linked, $panel);
        $this->forgetClosedRelated();
    }

    public function closeLinked(string $panel): void
    {
        $this->linked = array_values(array_filter(
            $this->linked,
            static fn (string $open): bool => $open !== $panel,
        ));

        if ($this->related !== null && ($this->related['type'] ?? null) === $panel) {
            $this->related = null;
        }
    }

    public function openRelated(string $type, int $id): void
    {
        if ($id < 1) {
            return;
        }

        $this->related = ['type' => $type, 'id' => $id];

        if (! in_array($type, $this->linked, true)) {
            $this->linked = DrawerStack::open($this->linked, $type);
        }
    }

    public function closeRelated(): void
    {
        $this->related = null;
    }

    private function forgetClosedRelated(): void
    {
        if ($this->related !== null && ! in_array($this->related['type'] ?? null, $this->linked, true)) {
            $this->related = null;
        }
    }

    public function showNotice(int $noticeId): void
    {
        if (! NoticeRelations::canView()) {
            return;
        }

        $this->dispatch('open-notice', id: $noticeId);
    }

    protected function openFromQuery(string $parameter, callable $open): void
    {
        $id = request()->integer($parameter);

        if ($id > 0) {
            $open($id);
        }
    }
}
