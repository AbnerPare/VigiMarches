<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Models\AiCall;
use App\Models\Company;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Single door to the language models: it checks the key, the monthly ceiling and the daily limit,
 * then logs the tokens and the cost the provider reports.
 */
class AiGateway
{
    /**
     * Sends public text only. The vault, the CVs and the prices have no place in this call.
     */
    public function ask(Company $company, string $task, string $instruction, string $publicText): AiReply
    {
        $lane = HybridBudget::lane($task);
        $key = config('vigimarches.ai.'.$lane.'.key');

        if (! is_string($key) || trim($key) === '') {
            return new AiReply($lane, false, __('intelligence.reason_no_key'));
        }

        $refusal = $this->refusal($lane);

        if ($refusal !== null) {
            return new AiReply($lane, false, $refusal);
        }

        $model = (string) config('vigimarches.ai.'.$lane.'.model');

        try {
            $response = $lane === 'haiku'
                ? $this->haiku($model, $instruction, $publicText, $key)
                : $this->flash($model, $instruction, $publicText, $key);
        } catch (ConnectionException) {
            return $this->failure($company, $task, $lane, $model, 'Connexion impossible');
        }

        if ($response->failed()) {
            return $this->failure($company, $task, $lane, $model, 'HTTP '.$response->status());
        }

        [$text, $input, $output] = $lane === 'haiku'
            ? [$response->json('content.0.text'), $response->json('usage.input_tokens'), $response->json('usage.output_tokens')]
            : [$response->json('candidates.0.content.parts.0.text'), $response->json('usageMetadata.promptTokenCount'), $response->json('usageMetadata.candidatesTokenCount')];

        $call = $this->log($company, $task, $lane, $model, (int) $input, (int) $output, is_string($text) ? null : 'Réponse vide');

        return new AiReply(
            $lane,
            true,
            is_string($text) ? __('intelligence.reason_to_validate') : __('intelligence.reason_empty'),
            is_string($text) ? $text : null,
            $call,
        );
    }

    /**
     * Money spent this month on every company, in millionths of a dollar. The key and the ceiling are shared.
     */
    public function monthSpent(?Carbon $now = null): int
    {
        $now ??= now();

        return (int) AiCall::acrossCompanies()
            ->whereBetween('created_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])
            ->sum('cost_millionths');
    }

    public function callsToday(string $lane, ?Carbon $now = null): int
    {
        $now ??= now();

        return AiCall::acrossCompanies()
            ->where('lane', $lane)
            ->whereBetween('created_at', [$now->copy()->startOfDay(), $now->copy()->endOfDay()])
            ->count();
    }

    public function ceilingMillionths(): int
    {
        return max(0, (int) config('vigimarches.ai.monthly_usd')) * 1_000_000;
    }

    public function dailyLimit(string $lane): int
    {
        return max(0, (int) config('vigimarches.ai.'.$lane.'.daily_calls'));
    }

    private function refusal(string $lane): ?string
    {
        $estimate = HybridBudget::millionths(
            $lane,
            (int) config('vigimarches.ai.haiku.assumed_input_tokens', 1500),
            (int) config('vigimarches.ai.haiku.assumed_output_tokens', 400),
        );

        $spent = $this->monthSpent();

        if ($spent >= $this->ceilingMillionths() || $spent + $estimate > $this->ceilingMillionths()) {
            return __('intelligence.reason_ceiling');
        }

        if ($this->callsToday($lane) >= $this->dailyLimit($lane)) {
            return __('intelligence.reason_daily');
        }

        return null;
    }

    private function failure(Company $company, string $task, string $lane, string $model, string $error): AiReply
    {
        Log::warning('Appel IA en échec.', ['company_id' => $company->id, 'task' => $task, 'lane' => $lane, 'error' => $error]);

        return new AiReply($lane, true, __('intelligence.reason_failed'), null, $this->log($company, $task, $lane, $model, 0, 0, $error));
    }

    private function log(Company $company, string $task, string $lane, string $model, int $input, int $output, ?string $error): AiCall
    {
        return AiCall::query()->create([
            'company_id' => $company->id,
            'task' => $task,
            'lane' => $lane,
            'model' => $model,
            'input_tokens' => max(0, $input),
            'output_tokens' => max(0, $output),
            'cost_millionths' => HybridBudget::millionths($lane, max(0, $input), max(0, $output)),
            'outcome' => $error === null ? AiCall::SUCCEEDED : AiCall::FAILED,
            'error' => $error,
        ]);
    }

    private function flash(string $model, string $instruction, string $publicText, string $key): Response
    {
        return Http::timeout(30)
            ->withHeaders(['x-goog-api-key' => $key])
            ->post('https://generativelanguage.googleapis.com/v1beta/models/'.rawurlencode($model).':generateContent', [
                'systemInstruction' => ['parts' => [['text' => $instruction]]],
                'contents' => [['role' => 'user', 'parts' => [['text' => $publicText]]]],
                'generationConfig' => [
                    'temperature' => 0,
                    'responseMimeType' => 'application/json',
                ],
            ]);
    }

    private function haiku(string $model, string $instruction, string $publicText, string $key): Response
    {
        return Http::timeout(30)
            ->withHeaders([
                'x-api-key' => $key,
                'anthropic-version' => '2023-06-01',
            ])
            ->post('https://api.anthropic.com/v1/messages', [
                'model' => $model,
                'max_tokens' => (int) config('vigimarches.ai.haiku.assumed_output_tokens'),
                'temperature' => 0,
                'system' => $instruction,
                'messages' => [['role' => 'user', 'content' => $publicText]],
            ]);
    }
}
