<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Services\Search\NoticeSearch;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Component;

class HeaderSearch extends Component
{
    public string $q = '';

    public function render(NoticeSearch $search): View
    {
        return view('livewire.header-search', [
            'notices' => Gate::allows('avis.lire') ? $search->search($this->q, 8) : collect(),
        ]);
    }
}
