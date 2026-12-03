<?php

namespace App\Http\Controllers;

use App\Models\ContractEvent;
use App\Models\Notice;
use App\Models\Outcome;
use App\Models\Subscriber;
use App\Models\SubscriberAlert;
use App\Services\Dashboard\SteeringStatistics;
use App\Services\Qualification\CompanyDirectory;
use App\Services\Suite\DossierWriter;
use App\Services\Suite\Rules;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VersionThreeController extends Controller
{
    public function outcomes(): View
    {
        return view('suite.resultats', [
            'outcomes' => Outcome::query()->latest('id')->get(),
            'notices' => Notice::query()->latest('id')->limit(80)->get(),
        ]);
    }

    public function storeOutcome(Request $request, CompanyDirectory $companies): RedirectResponse
    {
        $data = $request->validate([
            'notice_id' => ['nullable', 'exists:notices,id'],
            'authority' => ['nullable', 'string', 'max:180'],
            'object' => ['required', 'string', 'max:180'],
            'result' => ['nullable', Rule::in(['attribue', 'rejete', 'infructueux'])],
            'rank' => ['nullable', 'integer', 'min:1'],
            'motive' => ['nullable', 'string', 'max:2000'],
            'published_on' => ['nullable', 'date'],
            'winner_name' => ['nullable', 'string', 'max:180'],
            'source_text' => ['nullable', 'string', 'max:5000'],
        ]);

        $company = $companies->current();
        $outcomeId = $request->integer('outcome_id');
        $outcome = $outcomeId > 0
            ? Outcome::query()->where('company_id', $company->id)->findOrFail($outcomeId)
            : new Outcome(['company_id' => $company->id]);
        $outcome->fill([
            ...$data,
            'appeal_on' => Rules::appealDate($data['published_on'] ?? null, (string) ($data['source_text'] ?? '')),
        ])->save();

        return redirect('/resultats')->with('status', 'Le résultat est enregistré. Le délai de recours n’est calculé que s’il est écrit.');
    }

    public function execution(CompanyDirectory $companies): View
    {
        return view('suite.execution', [
            'events' => ContractEvent::query()->latest('id')->get(),
            'outcomes' => Outcome::query()->where('result', 'attribue')->latest('id')->get(),
        ]);
    }

    public function storeEvent(Request $request, CompanyDirectory $companies): RedirectResponse
    {
        $data = $request->validate([
            'outcome_id' => ['nullable', Rule::exists('outcomes', 'id')->where('company_id', $companies->current()->id)],
            'title' => ['required', 'string', 'max:180'],
            'kind' => ['required', Rule::in(['contrat', 'ordre', 'livrable', 'reception', 'facture', 'paiement'])],
            'due_on' => ['nullable', 'date'],
            'amount' => ['nullable', 'integer', 'min:0'],
            'note' => ['nullable', 'string', 'max:2000'],
            'done_on' => ['nullable', 'date'],
        ]);

        if ($data['kind'] === 'facture') {
            $data['note'] = trim(($data['note'] ?? '').' TVA non applicable.');
        }

        $company = $companies->current();
        $eventId = $request->integer('event_id');
        $event = $eventId > 0
            ? ContractEvent::query()->where('company_id', $company->id)->findOrFail($eventId)
            : new ContractEvent(['company_id' => $company->id]);
        $event->fill($data)->save();

        return redirect('/execution')->with('status', 'L’étape d’exécution est enregistrée.');
    }

    public function steering(): View
    {
        return view('suite.pilotage');
    }

    public function exportSteering(Request $request, CompanyDirectory $companies, SteeringStatistics $statistics, DossierWriter $writer): StreamedResponse
    {
        $period = (string) $request->query('periode', SteeringStatistics::DEFAULT_PERIOD);
        $period = array_key_exists($period, SteeringStatistics::PERIODS) ? $period : SteeringStatistics::DEFAULT_PERIOD;
        $company = $companies->current();
        $companyId = (int) $company->id;
        $today = CarbonImmutable::now(config('vigimarches.timezone'))->startOfDay();

        $path = $writer->steering($company, [
            'period' => SteeringStatistics::PERIODS[$period],
            'window' => $statistics->window($period, $today),
            'funnel' => $statistics->funnel($companyId, $period, $today),
            'success' => $statistics->success($companyId, $period, $today),
            'decisions' => $statistics->decisions($companyId, $period, $today),
            'trend' => $statistics->trend($companyId, $today),
            'pending' => $statistics->pending($companyId, $today),
            'today' => $today,
        ]);

        return Storage::disk('local')->download($path, 'pilotage-'.$company->slug.'-'.$today->format('Y-m-d').'.docx');
    }

    public function subscribers(): View
    {
        return view('suite.abonnes', [
            'subscribers' => Subscriber::query()->with('alerts.notice')->latest('id')->get(),
            'notices' => Notice::query()->latest('id')->limit(40)->get(),
        ]);
    }

    public function storeSubscriber(Request $request, CompanyDirectory $companies): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:180'],
            'phone' => ['nullable', 'string', 'max:40'],
            'domains' => ['nullable', 'string', 'max:1000'],
            'regions' => ['nullable', 'string', 'max:1000'],
        ]);

        $subscriberId = $request->integer('subscriber_id');
        $subscriber = $subscriberId > 0
            ? Subscriber::query()->findOrFail($subscriberId)
            : new Subscriber(['status' => 'en_attente']);
        $subscriber->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'domains' => $companies->lines($data['domains'] ?? ''),
            'regions' => $companies->lines($data['regions'] ?? ''),
        ]);

        if (! $subscriber->exists) {
            $subscriber->status = 'en_attente';
        }

        $subscriber->save();

        return redirect('/abonnes')->with('status', $subscriber->wasRecentlyCreated
            ? 'L’abonné est en attente de validation. Aucun envoi n’est parti.'
            : 'L’abonné est enregistré.');
    }

    public function validateSubscriber(Subscriber $subscriber): RedirectResponse
    {
        $subscriber->forceFill(['status' => 'valide', 'validated_at' => now()])->save();

        return redirect('/abonnes')->with('status', 'L’abonné est validé.');
    }

    public function prepareSubscriberAlert(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'subscriber_id' => ['required', 'exists:subscribers,id'],
            'notice_id' => ['required', 'exists:notices,id'],
        ]);
        $subscriber = Subscriber::query()->findOrFail($data['subscriber_id']);

        if ($subscriber->status !== 'valide') {
            return redirect('/abonnes')->with('status', 'L’abonné n’est pas validé. Aucune alerte n’est préparée.');
        }

        $notice = Notice::query()->findOrFail($data['notice_id']);
        $body = $notice->object.($notice->deadline_on ? '. Date limite : '.$notice->deadline_on->format('d/m/Y').'.' : '. Date limite : non écrite.');

        SubscriberAlert::query()->firstOrCreate(
            ['subscriber_id' => $subscriber->id, 'notice_id' => $notice->id],
            ['status' => 'en_attente', 'body' => $body],
        );

        return redirect('/abonnes')->with('status', 'L’alerte est en attente du Directeur de l’information. Elle ne contient que l’objet et la date limite.');
    }

    public function releaseSubscriberAlert(SubscriberAlert $alert): RedirectResponse
    {
        $alert->forceFill(['status' => 'validee_non_envoyee'])->save();

        return redirect('/abonnes')->with('status', 'L’alerte est validée. L’envoi reste en attente : aucun canal abonné n’est configuré.');
    }
}
