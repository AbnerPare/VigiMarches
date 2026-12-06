<?php

namespace App\Http\Controllers;

use App\Models\Appeal;
use App\Models\Buyer;
use App\Models\BuyerTouch;
use App\Models\Competitor;
use App\Models\Notice;
use App\Models\Outcome;
use App\Models\Participation;
use App\Models\RelaisReport;
use App\Services\Qualification\CompanyDirectory;
use App\Services\Relais\RelaisPublisher;
use App\Services\Suite\DossierWriter;
use App\Services\Suite\Rules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VersionFourController extends Controller
{
    public function competitors(): View
    {
        $competitors = Competitor::query()->with('participations')->orderBy('name')->get();

        return view('suite.concurrents', [
            'competitors' => $competitors->map(function (Competitor $competitor) {
                $rows = $competitor->participations;
                $total = $rows->count();
                $wins = $rows->where('won', true)->count();

                return [
                    'model' => $competitor,
                    'total' => $total,
                    'wins' => $wins,
                    'conclusion' => $total < 3 ? 'Pas assez de résultats publiés pour conclure.' : $wins.' gain(s) sur '.$total.' participations enregistrées.',
                ];
            }),
        ]);
    }

    public function storeParticipation(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'authority' => ['nullable', 'string', 'max:180'],
            'object' => [$request->filled('competitor_id') && ! $request->filled('participation_id') ? 'nullable' : 'required', 'string', 'max:180'],
            'lot' => ['nullable', 'string', 'max:80'],
            'forecast_amount' => ['nullable', 'integer', 'min:0'],
            'read_amount' => ['nullable', 'integer', 'min:0'],
            'corrected_amount' => ['nullable', 'integer', 'min:0'],
            'rank' => ['nullable', 'integer', 'min:1'],
            'won' => ['sometimes', 'boolean'],
            'motive' => ['nullable', 'string', 'max:2000'],
            'grouping' => ['nullable', 'string', 'max:180'],
            'source_note' => ['nullable', 'string', 'max:180'],
        ]);

        $participationId = $request->integer('participation_id');
        $competitor = $request->integer('competitor_id') > 0
            ? Competitor::query()->findOrFail($request->integer('competitor_id'))
            : Competitor::query()->firstOrCreate(['name' => $data['name']]);
        $competitor->name = $data['name'];
        $competitor->save();

        if ($participationId === 0 && trim((string) ($data['object'] ?? '')) === '') {
            return redirect('/concurrents')->with('status', 'Le concurrent est enregistré.');
        }

        $row = [
            'competitor_id' => $competitor->id,
            'authority' => $data['authority'] ?? null,
            'object' => $data['object'],
            'lot' => $data['lot'] ?? null,
            'forecast_amount' => $data['forecast_amount'] ?? null,
            'read_amount' => $data['read_amount'] ?? null,
            'corrected_amount' => $data['corrected_amount'] ?? null,
            'rank' => $data['rank'] ?? null,
            'won' => $request->boolean('won'),
            'motive' => $data['motive'] ?? null,
            'grouping' => $data['grouping'] ?? null,
            'source_note' => $data['source_note'] ?? null,
        ];

        if ($participationId > 0) {
            Participation::query()->where('competitor_id', $competitor->id)->findOrFail($participationId)->fill($row)->save();
        } else {
            Participation::query()->create($row);
        }

        return redirect('/concurrents')->with('status', 'La participation publiée est enregistrée.');
    }

    public function buyers(): View
    {
        return view('suite.acheteurs', [
            'buyers' => Buyer::query()->withCount('contacts')->orderBy('name')->get(),
        ]);
    }

    public function syncBuyers(): RedirectResponse
    {
        $count = 0;

        foreach (Notice::query()->whereNotNull('authority')->get() as $notice) {
            $buyer = Buyer::query()->firstOrCreate(['name' => $notice->authority]);
            $filled = Rules::buyerFill($buyer->only([
                'contact_name', 'function_name', 'address', 'phone', 'email', 'withdrawal_place', 'submission_place',
            ]), [
                'withdrawal_place' => $notice->details['withdrawal_place'] ?? null,
                'submission_place' => $notice->details['submission_place'] ?? null,
            ]);
            $buyer->fill($filled);

            if ($buyer->isDirty()) {
                $buyer->save();
                $count++;
            }
        }

        return redirect('/acheteurs')->with('status', $count.' acheteur(s) mis à jour à partir des avis. Aucun téléphone n’est inventé.');
    }

    public function storeTouch(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'buyer_id' => ['required', 'exists:buyers,id'],
            'kind' => ['required', Rule::in(['contact', 'rendez_vous', 'presentation', 'echange'])],
            'note' => ['required', 'string', 'max:2000'],
            'happened_on' => ['nullable', 'date'],
            'owner_name' => ['nullable', 'string', 'max:160'],
        ]);
        BuyerTouch::query()->create($data);

        return redirect('/acheteurs')->with('status', 'La relation est notée.');
    }

    public function compliance(): View
    {
        return view('suite.conformite', [
            'appeals' => Appeal::query()->latest('id')->get(),
            'outcomes' => Outcome::query()->latest('id')->get(),
        ]);
    }

    public function storeAppeal(Request $request, CompanyDirectory $companies, DossierWriter $writer): RedirectResponse
    {
        $data = $request->validate([
            'outcome_id' => ['nullable', Rule::exists('outcomes', 'id')->where('company_id', $companies->current()->id)],
            'title' => ['required', 'string', 'max:180'],
            'article' => ['nullable', 'string', 'max:180'],
            'proof' => ['nullable', 'string', 'max:5000'],
            'source' => ['nullable', 'string', 'max:180'],
        ]);
        $company = $companies->current();
        $appealId = $request->integer('appeal_id');
        $appeal = $appealId > 0
            ? Appeal::query()->where('company_id', $company->id)->findOrFail($appealId)
            : new Appeal(['company_id' => $company->id, 'status' => 'interne']);
        $path = $writer->appeal($company, $data['title'], $data['article'] ?? null, $data['proof'] ?? null, $data['source'] ?? null);
        $appeal->fill([
            ...$data,
            'document_path' => $path,
            'status' => $appeal->status ?: 'interne',
        ])->save();

        return redirect('/conformite')->with('status', 'Le projet de recours est interne. Il n’est pas déposé.');
    }

    public function downloadAppeal(Appeal $appeal): StreamedResponse
    {
        abort_if($appeal->document_path === null || ! Storage::disk('local')->exists($appeal->document_path), 404);

        return Storage::disk('local')->download($appeal->document_path, 'projet-de-recours.docx');
    }

    public function relaisQueue(): View
    {
        return view('suite.relais', [
            'reports' => RelaisReport::query()->latest('id')->get(),
        ]);
    }

    /**
     * Validates a field photo: the notice typed from it joins the notice list with the "Relais terrain" source.
     */
    public function validateRelais(Request $request, RelaisReport $report, RelaisPublisher $publisher): RedirectResponse
    {
        if (! $report->isPending()) {
            return redirect('/relais/suivi')->with('status', __('Ce relais est déjà traité.'));
        }

        $data = $request->validate([
            'object' => ['required', 'string', 'max:2000'],
            'kind' => ['nullable', Rule::in(['avis', 'rectificatif', 'annulation', 'report', 'resultat'])],
            'authority' => ['nullable', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:255'],
            'deadline_on' => ['nullable', 'date'],
        ], [
            'object.required' => __('L’objet de l’avis est requis.'),
            'deadline_on.date' => __('La date limite n’est pas valable.'),
        ]);

        $notice = $publisher->publish($report, $data);
        $joined = $notice->sightings()->where('source_id', '!=', $publisher->source()->id)->exists();

        return redirect('/relais/suivi')->with('status', $joined
            ? __('Relais validé. L’avis existait déjà : la photo du relais y est ajoutée comme source.')
            : __('Relais validé. L’avis est ajouté à la liste des avis.'));
    }

    public function rejectRelais(RelaisReport $report, RelaisPublisher $publisher): RedirectResponse
    {
        if (! $report->isPending()) {
            return redirect('/relais/suivi')->with('status', __('Ce relais est déjà traité.'));
        }

        $publisher->reject($report);

        return redirect('/relais/suivi')->with('status', __('Relais rejeté. Aucun avis n’est créé.'));
    }

    public function deleteRelais(RelaisReport $report, RelaisPublisher $publisher): RedirectResponse
    {
        $publisher->delete($report);

        return redirect('/relais/suivi')->with('status', __('Relais supprimé.'));
    }

    public function relaisPhoto(RelaisReport $report): BinaryFileResponse
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($report->path), 404);

        $mime = (string) $disk->mimeType($report->path);
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true), 404);

        return response()->file($disk->path($report->path), [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, max-age=3600',
            'Content-Security-Policy' => "default-src 'none'",
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
