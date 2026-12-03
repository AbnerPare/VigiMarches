<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Models\AiProposal;
use App\Models\Company;
use App\Models\Notice;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use JsonException;

/**
 * Asks the volume model whether a public notice suits the company profile.
 * The answer must quote the notice word for word; an answer that quotes nothing written is dropped.
 */
class NoticePrequalifier
{
    public const TASK = 'qualification';

    /** Profile fields sent with the notice. Amounts stay in the application. */
    private const PROFILE_FIELDS = [
        'domains' => 'Domaines',
        'keywords' => 'Mots-clés',
        'regions' => 'Régions',
        'approvals' => 'Agréments détenus',
    ];

    private const MIN_QUOTE_LENGTH = 8;

    public function __construct(private AiGateway $gateway) {}

    /**
     * Open notices without a proposal and without a decision for this company.
     *
     * @return Collection<int, Notice>
     */
    public function candidates(Company $company, int $limit): Collection
    {
        return Notice::query()
            ->where(fn (Builder $query) => $query->whereNull('deadline_on')->orWhereDate('deadline_on', '>=', today()))
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('ai_proposals')
                ->whereColumn('ai_proposals.notice_id', 'notices.id')
                ->where('ai_proposals.company_id', $company->id)
                ->where('ai_proposals.task', self::TASK))
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('qualifications')
                ->whereColumn('qualifications.notice_id', 'notices.id')
                ->where('qualifications.company_id', $company->id)
                ->whereIn('qualifications.status', ['retenu', 'ecarte']))
            ->orderByDesc('published_on')
            ->orderByDesc('id')
            ->limit(max(0, $limit))
            ->get();
    }

    /**
     * Runs one batch for a company.
     *
     * @return array{proposed: int, dropped: int, stopped: ?string}
     */
    public function run(Company $company, ?int $limit = null): array
    {
        $result = ['proposed' => 0, 'dropped' => 0, 'stopped' => null];

        if ($this->profileText($company) === '') {
            $result['stopped'] = __('intelligence.reason_empty_profile');

            return $result;
        }

        foreach ($this->candidates($company, $limit ?? (int) config('vigimarches.ai.prequalification_batch', 20)) as $notice) {
            $reply = $this->gateway->ask($company, self::TASK, $this->instruction(), $this->publicText($notice, $company));

            if (! $reply->called) {
                $result['stopped'] = $reply->reason;

                break;
            }

            $proposal = $reply->succeeded() ? $this->store($notice, $company, $reply) : null;
            $result[$proposal === null ? 'dropped' : 'proposed']++;
        }

        return $result;
    }

    public function publicText(Notice $notice, Company $company): string
    {
        $details = is_array($notice->details) ? $notice->details : [];

        return implode("\n\n", [
            "PROFIL DE L’ENTREPRISE\n".$this->profileText($company),
            "AVIS PUBLIC\n".$this->noticeText($notice, $details),
        ]);
    }

    /**
     * @param  array<string, mixed>  $details
     */
    private function noticeText(Notice $notice, array $details): string
    {
        return Embedder::compose([
            Embedder::labelled('Objet', $notice->object),
            Embedder::labelled('Autorité contractante', $notice->authority),
            Embedder::labelled('Procédure', $notice->procedure_type),
            Embedder::labelled('Référence', $notice->reference),
            Embedder::labelled('Date limite', $notice->deadline_on?->format('d/m/Y')),
            Embedder::labelled('Montant prévisionnel', $details['estimated_amount'] ?? null),
            Embedder::labelled('Lots', $this->listed($details['lots'] ?? null)),
            Embedder::labelled('Conditions', $this->listed($details['conditions'] ?? null)),
            Embedder::labelled('Exigences', Embedder::joined($notice->requirements)),
        ]);
    }

    private function listed(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : Embedder::joined($value);
    }

    private function profileText(Company $company): string
    {
        $profile = is_array($company->profile) ? $company->profile : [];
        $lines = [];

        foreach (self::PROFILE_FIELDS as $key => $label) {
            $values = array_filter((array) ($profile[$key] ?? []), fn ($value) => is_string($value) && trim($value) !== '');

            if ($values !== []) {
                $lines[] = $label.' : '.implode(', ', $values);
            }
        }

        return implode("\n", $lines);
    }

    private function instruction(): string
    {
        return 'Tu aides une entreprise à trier les avis de marchés publics. Tu proposes seulement : une personne décide. '
            .'Lis le profil puis l’avis. Réponds en JSON, sans autre texte : '
            .'{"verdict": "retenir" ou "ecarter", "confiance": entier de 0 à 100, '
            .'"motif": une ou deux phrases en français, "citation": une phrase recopiée mot pour mot de l’avis qui justifie le verdict}. '
            .'La citation vient uniquement de la partie AVIS PUBLIC. N’invente aucun fait, aucun montant, aucune expérience.';
    }

    private function store(Notice $notice, Company $company, AiReply $reply): ?AiProposal
    {
        $answer = $this->decode((string) $reply->text);

        if ($answer === null || ! $this->quotes($notice, $answer['quote'])) {
            return null;
        }

        return AiProposal::query()->create([
            'company_id' => $company->id,
            'ai_call_id' => $reply->call?->id,
            'notice_id' => $notice->id,
            'task' => self::TASK,
            'status' => AiProposal::PENDING,
            ...$answer,
        ]);
    }

    /**
     * Keeps an answer only when its verdict is known and its quote is really written in the notice.
     *
     * @return array{verdict: string, confidence: ?int, motive: string, quote: string}|null
     */
    private function decode(string $text): ?array
    {
        $text = trim((string) preg_replace('/^```(?:json)?|```$/m', '', trim($text)));

        try {
            $answer = json_decode($text, true, 8, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        if (! is_array($answer)) {
            return null;
        }

        $verdict = $answer['verdict'] ?? null;
        $motive = is_string($answer['motif'] ?? null) ? trim($answer['motif']) : '';
        $quote = is_string($answer['citation'] ?? null) ? trim($answer['citation'], " \t\n\r\0\x0B\"«»“”…") : '';

        if (! in_array($verdict, [AiProposal::KEEP, AiProposal::DROP], true) || $motive === '' || mb_strlen($quote) < self::MIN_QUOTE_LENGTH) {
            return null;
        }

        $confidence = $answer['confiance'] ?? null;

        return [
            'verdict' => $verdict,
            'confidence' => is_numeric($confidence) ? max(0, min(100, (int) $confidence)) : null,
            'motive' => mb_substr($motive, 0, 1000),
            'quote' => mb_substr($quote, 0, 1000),
        ];
    }

    /**
     * True when the quote is written in the notice part of the text, whatever the spacing and the case.
     */
    public function quotes(Notice $notice, string $quote): bool
    {
        $haystack = $this->flatten($this->noticeText($notice, is_array($notice->details) ? $notice->details : []));

        return $quote !== '' && str_contains($haystack, $this->flatten($quote));
    }

    private function flatten(string $value): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', str_replace(['’', '‘'], "'", $value))));
    }
}
