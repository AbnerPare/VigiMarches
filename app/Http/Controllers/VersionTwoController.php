<?php

namespace App\Http\Controllers;

use App\Models\BidResponse;
use App\Models\Decision;
use App\Models\Notice;
use App\Models\Qualification;
use App\Models\Registration;
use App\Models\Regulation;
use App\Models\VaultItem;
use App\Models\VaultReminder;
use App\Models\WorkTask;
use App\Services\Collection\PdfText;
use App\Services\Collection\RequiredDocumentsParser;
use App\Services\Qualification\CompanyDirectory;
use App\Services\Suite\DossierWriter;
use App\Services\Suite\Rules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VersionTwoController extends Controller
{
    public function decisions(CompanyDirectory $companies): View
    {
        $company = $companies->current();

        return view('suite.decisions', [
            'company' => $company,
            'notices' => $this->candidateNotices(),
            'decisions' => Decision::query()->where('company_id', $company->id)->with('notice')->latest('id')->get(),
        ]);
    }

    public function storeDecision(Request $request, CompanyDirectory $companies): RedirectResponse
    {
        $data = $request->validate([
            'notice_id' => ['required', 'exists:notices,id'],
            'interest' => ['nullable', 'string', 'max:2000'],
            'capacity' => ['nullable', 'string', 'max:2000'],
            'pieces_note' => ['nullable', 'string', 'max:2000'],
            'partners' => ['nullable', 'string', 'max:2000'],
            'risks' => ['nullable', 'string', 'max:2000'],
            'choice' => ['required', Rule::in(['repondre', 'attendre', 'renoncer', 'groupement', 'sous_traitance'])],
            'motive' => ['required', 'string', 'max:2000'],
            'author_name' => ['required', 'string', 'max:160'],
            'direction' => ['sometimes', 'boolean'],
        ]);

        $company = $companies->current();
        $others = Decision::acrossCompanies()
            ->where('notice_id', $data['notice_id'])
            ->where('company_id', '!=', $company->id)
            ->where('choice', 'repondre')
            ->exists();
        $blocked = $data['choice'] === 'repondre'
            ? Rules::blockReason($others, $request->boolean('direction'))
            : null;
        $attributes = [
            'notice_id' => $data['notice_id'],
            'interest' => $data['interest'] ?? null,
            'capacity' => $data['capacity'] ?? null,
            'pieces_note' => $data['pieces_note'] ?? null,
            'partners' => $data['partners'] ?? null,
            'risks' => $data['risks'] ?? null,
            'choice' => $blocked === null ? $data['choice'] : 'bloque',
            'motive' => $data['motive'],
            'author_name' => $data['author_name'],
            'decided_at' => now(),
            'blocked_reason' => $blocked,
        ];
        $decisionId = $request->integer('decision_id');

        if ($decisionId > 0) {
            Decision::query()->where('company_id', $company->id)->findOrFail($decisionId)->fill($attributes)->save();
        } else {
            Decision::query()->updateOrCreate(
                ['company_id' => $company->id, 'notice_id' => $data['notice_id']],
                $attributes,
            );
        }

        return redirect('/decision')->with(
            'status',
            $blocked === null
                ? 'La décision est enregistrée.'
                : 'La décision est bloquée. La direction doit autoriser deux réponses séparées.',
        );
    }

    public function vault(CompanyDirectory $companies): View
    {
        $company = $companies->current();
        $today = now()->timezone(config('vigimarches.timezone'))->toDateString();

        return view('suite.coffre', [
            'items' => VaultItem::query()->where('company_id', $company->id)->latest('id')->get(),
            'reminders' => VaultReminder::query()->with('item')->whereDate('remind_on', $today)->get(),
        ]);
    }

    public function storeVault(Request $request, CompanyDirectory $companies): RedirectResponse
    {
        $data = $request->validate([
            'kind' => ['required', Rule::in(['piece', 'reference', 'attestation', 'cv', 'moyen', 'tarif', 'texte'])],
            'label' => ['required', 'string', 'max:180'],
            'detail' => ['nullable', 'string', 'max:5000'],
            'amount' => ['nullable', 'integer', 'min:0'],
            'expires_on' => ['nullable', 'date'],
            'file' => ['nullable', 'file', 'max:15360'],
        ]);

        $company = $companies->current();
        $item = $request->integer('item_id') > 0
            ? VaultItem::query()->where('company_id', $company->id)->findOrFail($request->integer('item_id'))
            : new VaultItem(['company_id' => $company->id]);
        $path = $request->file('file')?->store('coffre', 'local');

        $item->fill([
            'kind' => $data['kind'],
            'label' => $data['label'],
            'detail' => $data['detail'] ?? null,
            'amount' => $data['kind'] === 'tarif' ? ($data['amount'] ?? null) : null,
            'expires_on' => $data['expires_on'] ?? null,
        ]);

        if ($path !== null) {
            $item->file_path = $path;
        }

        $item->save();

        return redirect('/coffre')->with('status', $item->wasRecentlyCreated ? 'L’élément est dans le coffre.' : 'L’élément est enregistré.');
    }

    public function downloadVault(VaultItem $item, CompanyDirectory $companies): StreamedResponse
    {
        abort_unless($item->company_id === $companies->current()->id, 404);
        abort_if($item->file_path === null || ! Storage::disk('local')->exists($item->file_path), 404);

        return Storage::disk('local')->download($item->file_path, basename($item->file_path));
    }

    public function responses(CompanyDirectory $companies): View
    {
        $company = $companies->current();

        return view('suite.reponses', [
            'notices' => Notice::query()->latest('id')->limit(80)->get(),
            'responses' => BidResponse::query()->where('company_id', $company->id)->latest('id')->get(),
            'registrations' => Registration::query()->where('company_id', $company->id)->latest('id')->get(),
            'candidates' => Notice::query()->latest('id')->limit(200)->get()->filter(
                fn (Notice $notice) => Rules::registrationNotice($notice->object),
            ),
        ]);
    }

    public function storeResponse(Request $request, CompanyDirectory $companies, DossierWriter $writer, RequiredDocumentsParser $documents, PdfText $pdf): RedirectResponse
    {
        $data = $request->validate([
            'notice_id' => ['nullable', 'exists:notices,id'],
            'title' => ['required', 'string', 'max:180'],
            'source_text' => ['nullable', 'string', 'max:20000'],
            'file' => ['nullable', 'file', 'max:15360'],
        ]);

        $text = trim((string) ($data['source_text'] ?? ''));

        if ($text === '' && $request->file('file') !== null) {
            $bytes = file_get_contents($request->file('file')->getRealPath()) ?: '';
            $text = $pdf->read($bytes) ?? '';
        }

        $company = $companies->current();
        $requirements = $text === '' ? [] : $documents->read($text);
        $linkedNotice = $text === '' && $request->file('file') === null && filled($data['notice_id'] ?? null)
            ? Notice::query()->find($data['notice_id'])
            : null;

        if ($linkedNotice !== null && is_array($linkedNotice->requirements)) {
            $requirements = $linkedNotice->requirements;
        }

        $items = VaultItem::query()->where('company_id', $company->id)->get();
        $gaps = Rules::gaps(
            $requirements,
            $items->where('kind', 'piece')->pluck('label')->all(),
            $items->where('kind', 'tarif')->isNotEmpty(),
        );

        if ($request->file('file') !== null && $text === '') {
            $gaps[] = 'Le fichier n’a pas livré de texte.';
        }

        if ($linkedNotice !== null && ! is_array($linkedNotice->requirements)) {
            $gaps[] = 'Les pièces de l’avis lié ne sont pas lues : coller le texte ou déposer le PDF.';
        }
        $tariffs = $items->where('kind', 'tarif')->map(fn (VaultItem $item) => [
            'label' => $item->label,
            'amount' => $item->amount,
        ])->values()->all();
        $path = $writer->response(
            $company,
            $data['title'],
            $gaps,
            $tariffs,
            $items->whereIn('kind', ['reference', 'attestation'])->pluck('label')->all(),
            $items->where('kind', 'cv')->pluck('label')->all(),
        );

        $payload = [
            'notice_id' => $data['notice_id'] ?? null,
            'title' => $data['title'],
            'source_text' => $text === '' ? null : $text,
            'document_path' => $path,
            'gaps' => $gaps,
            'status' => 'proposee',
            'validated_at' => null,
        ];
        $responseId = $request->integer('response_id');

        if ($responseId > 0) {
            BidResponse::query()->where('company_id', $company->id)->findOrFail($responseId)->fill($payload)->save();
        } else {
            BidResponse::query()->create(['company_id' => $company->id, ...$payload]);
        }

        return redirect('/reponses')->with('status', 'La réponse est prête à relire. Les manques sont signalés.');
    }

    public function validateResponse(BidResponse $response, CompanyDirectory $companies): RedirectResponse
    {
        abort_unless($response->company_id === $companies->current()->id, 404);

        if (is_array($response->gaps) && $response->gaps !== []) {
            return redirect('/reponses')->with('status', 'La validation est bloquée : un élément manque.');
        }

        $response->forceFill(['status' => 'validee', 'validated_at' => now()])->save();

        return redirect('/reponses')->with('status', 'La réponse est validée. La signature et le dépôt restent humains.');
    }

    public function downloadResponse(BidResponse $response, CompanyDirectory $companies): StreamedResponse
    {
        abort_unless($response->company_id === $companies->current()->id, 404);
        abort_if($response->document_path === null || ! Storage::disk('local')->exists($response->document_path), 404);

        return Storage::disk('local')->download($response->document_path, 'reponse.docx');
    }

    public function prepareRegistration(Notice $notice, CompanyDirectory $companies, DossierWriter $writer): RedirectResponse
    {
        $company = $companies->current();
        $domains = Rules::matchingDomains($company->profile['domains'] ?? [], $notice->object.' '.json_encode($notice->details));
        $path = $writer->registration($company, $notice->authority ?: 'structure non écrite', $domains);

        Registration::query()->create([
            'company_id' => $company->id,
            'notice_id' => $notice->id,
            'structure' => $notice->authority ?: 'Structure non écrite',
            'domains' => $domains,
            'document_path' => $path,
            'status' => 'proposee',
        ]);

        return redirect('/reponses')->with('status', 'Le dossier d’inscription est préparé.');
    }

    public function updateRegistration(Request $request, Registration $registration, CompanyDirectory $companies): RedirectResponse
    {
        abort_unless($registration->company_id === $companies->current()->id, 404);

        $data = $request->validate([
            'deposited_on' => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date'],
            'receipt' => ['nullable', 'string', 'max:2000'],
        ]);
        $registration->fill($data)->save();

        return redirect('/reponses')->with('status', 'Le registre d’inscription est à jour.');
    }

    public function work(): View
    {
        return view('suite.travail');
    }

    public function plan(Notice $notice, CompanyDirectory $companies): RedirectResponse
    {
        if ($notice->deadline_on === null) {
            return redirect('/travail')->with('status', 'La date limite n’est pas écrite. Aucun rétroplanning n’est proposé.');
        }

        $company = $companies->current();
        $accepted = Decision::query()
            ->where('company_id', $company->id)
            ->where('notice_id', $notice->id)
            ->where('choice', 'repondre')
            ->exists();

        if (! $accepted) {
            return redirect('/travail')->with('status', 'Le rétroplanning est proposé après une décision de répondre.');
        }

        foreach (Rules::retroDates($notice->deadline_on->toDateString()) as $label => $date) {
            WorkTask::query()->firstOrCreate(
                ['company_id' => $company->id, 'notice_id' => $notice->id, 'label' => $label],
                ['due_on' => $date, 'status' => 'a_faire'],
            );
        }

        return redirect('/travail')->with('status', 'Les échéances sont proposées à partir de la date limite écrite.');
    }

    public function completeTask(WorkTask $task, CompanyDirectory $companies): RedirectResponse
    {
        abort_unless($task->company_id === $companies->current()->id, 404);

        $task->forceFill(['status' => 'faite'])->save();

        return redirect('/travail')->with('status', 'La tâche est marquée faite.');
    }

    public function regulations(): View
    {
        return view('suite.reglementation', [
            'texts' => Regulation::query()->latest('id')->get(),
        ]);
    }

    public function storeRegulation(Request $request, CompanyDirectory $companies): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'source' => ['nullable', 'string', 'max:180'],
            'published_on' => ['nullable', 'date'],
            'summary' => ['nullable', 'string', 'max:5000'],
            'obligations' => ['nullable', 'string', 'max:5000'],
            'body' => ['nullable', 'string', 'max:20000'],
        ]);

        $company = $companies->current();
        $regulationId = $request->integer('regulation_id');
        $regulation = $regulationId > 0
            ? Regulation::query()->where('company_id', $company->id)->findOrFail($regulationId)
            : new Regulation(['company_id' => $company->id, 'status' => 'proposee']);
        $regulation->fill($data);

        if (! $regulation->exists) {
            $regulation->status = 'proposee';
        }

        $regulation->save();

        return redirect('/reglementation')->with('status', $regulation->wasRecentlyCreated
            ? 'Le texte est enregistré. Il ne s’applique qu’après validation.'
            : 'Le texte est enregistré.');
    }

    public function validateRegulation(Regulation $regulation): RedirectResponse
    {
        $regulation->forceFill(['status' => 'validee', 'validated_at' => now()])->save();

        return redirect('/reglementation')->with('status', 'La règle est validée.');
    }

    private function candidateNotices()
    {
        $ids = Qualification::query()->where('status', '!=', 'ecarte')->pluck('notice_id');

        return Notice::query()
            ->when($ids->isNotEmpty(), fn ($query) => $query->whereIn('id', $ids))
            ->orderByDesc('id')
            ->limit(80)
            ->get();
    }
}
