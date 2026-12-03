<?php

namespace App\Http\Controllers;

use App\Enums\SourceCategory;
use App\Models\Edition;
use App\Models\Notice;
use App\Models\Source;
use App\Services\Collection\CollectionRunner;
use App\Services\Collection\IssueGapFinder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NoticeController extends Controller
{
    public function index(CollectionRunner $runner, IssueGapFinder $gaps): View
    {
        $runner->ensureSources();

        $numbers = Edition::query()
            ->whereHas('source', fn ($query) => $query->where('official', true))
            ->whereNotNull('number')
            ->pluck('number');

        return view('notices.index', [
            'sources' => Source::query()->orderByDesc('official')->orderBy('name')->get(),
            'notices' => Notice::query()->with(['sightings.source'])->latest('published_on')->latest('id')->limit(80)->get(),
            'editions' => Edition::query()->with('source')->orderByRaw('published_on is null')->orderByDesc('published_on')->orderByDesc('number')->limit(12)->get(),
            'gaps' => $gaps->missing($numbers),
            'categories' => SourceCategory::cases(),
        ]);
    }

    public function collect(CollectionRunner $runner): RedirectResponse
    {
        $report = $runner->run();

        return redirect('/avis')->with('status', $report->editions.' édition(s) et '.$report->notices.' avis collectés. '.$report->failed.' source(s) n’ont pas répondu.');
    }

    public function store(Request $request, CollectionRunner $runner): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'url' => ['required', 'url', 'max:500', Rule::unique('sources', 'url')->ignore($request->integer('source_id'))],
            'category' => ['required', Rule::enum(SourceCategory::class)],
            'official' => ['sometimes', 'boolean'],
        ], [
            'name.required' => 'Le nom est requis.',
            'url.required' => 'L’adresse est requise.',
            'url.url' => 'L’adresse n’est pas valable.',
            'url.unique' => 'Cette adresse est déjà une source.',
            'category.required' => 'La catégorie est requise.',
        ]);

        $sourceId = $request->integer('source_id');

        if ($sourceId > 0) {
            $source = Source::query()->findOrFail($sourceId);
            $source->fill([
                'name' => $data['name'],
                'url' => $data['url'],
                'category' => SourceCategory::from($data['category']),
                'official' => $request->boolean('official'),
            ])->save();

            return redirect('/avis')->with('status', 'La source est enregistrée.');
        }

        $runner->addPage(
            $data['name'],
            $data['url'],
            SourceCategory::from($data['category']),
            $request->boolean('official'),
        );

        return redirect('/avis')->with('status', 'La page est ajoutée. La prochaine collecte la lira.');
    }
}
