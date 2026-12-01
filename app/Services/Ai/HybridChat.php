<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Http;

class HybridChat
{
    /**
     * Propose à partir du texte public déjà lu. Sans clé, aucun envoi.
     * Le coffre n'a pas de place dans cet appel.
     *
     * @return array{lane: string, called: bool, reason: string, text: ?string}
     */
    public function propose(string $task, string $publicText): array
    {
        $lane = HybridBudget::lane($task);
        $key = config('vigimarches.ai.'.$lane.'.key');

        if (! is_string($key) || trim($key) === '') {
            return [
                'lane' => $lane,
                'called' => false,
                'reason' => 'Clé absente. Aucun texte n’est envoyé.',
                'text' => null,
            ];
        }

        $instruction = 'Tu proposes seulement. Tu recopies ce qui est écrit dans le texte public. '
            .'Si un montant, un téléphone, un délai ou une pièce n’y figure pas, réponds null. '
            .'Tu n’ajoutes aucune expérience, aucun prix, aucun CV.';

        $text = $lane === 'haiku'
            ? $this->haiku($instruction, $publicText, $key)
            : $this->flash($instruction, $publicText, $key);

        return [
            'lane' => $lane,
            'called' => true,
            'reason' => 'Proposition à faire valider par une personne.',
            'text' => $text,
        ];
    }

    private function flash(string $instruction, string $publicText, string $key): ?string
    {
        $model = (string) config('vigimarches.ai.flash.model');
        $response = Http::timeout(20)
            ->post('https://generativelanguage.googleapis.com/v1beta/models/'.$model.':generateContent?key='.$key, [
                'contents' => [[
                    'parts' => [['text' => $instruction."\n\n".$publicText]],
                ]],
                'generationConfig' => [
                    'temperature' => 0,
                ],
            ]);

        return $response->json('candidates.0.content.parts.0.text');
    }

    private function haiku(string $instruction, string $publicText, string $key): ?string
    {
        $response = Http::timeout(20)
            ->withHeaders([
                'x-api-key' => $key,
                'anthropic-version' => '2023-06-01',
            ])
            ->post('https://api.anthropic.com/v1/messages', [
                'model' => (string) config('vigimarches.ai.haiku.model'),
                'max_tokens' => (int) config('vigimarches.ai.haiku.assumed_output_tokens'),
                'temperature' => 0,
                'system' => $instruction,
                'messages' => [[
                    'role' => 'user',
                    'content' => $publicText,
                ]],
            ]);

        return $response->json('content.0.text');
    }
}
