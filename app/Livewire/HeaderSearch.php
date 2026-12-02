<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\Notice;
use Illuminate\View\View;
use Livewire\Component;

class HeaderSearch extends Component
{
    public string $q = '';

    public function render(): View
    {
        $term = trim($this->q);
        $notices = collect();

        if (mb_strlen($term) >= 2) {
            $like = '%'.addcslashes($term, '%_\\').'%';
            $notices = Notice::query()
                ->where(function ($query) use ($like): void {
                    $query->where('object', 'like', $like)
                        ->orWhere('reference', 'like', $like)
                        ->orWhere('authority', 'like', $like);
                })
                ->orderByDesc('published_on')
                ->limit(8)
                ->get();
        }

        return view('livewire.header-search', [
            'notices' => $notices,
        ]);
    }
}
