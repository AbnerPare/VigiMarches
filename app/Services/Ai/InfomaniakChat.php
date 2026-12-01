<?php

namespace App\Services\Ai;

use OpenAI\Contracts\ClientContract;

class InfomaniakChat
{
    public function __construct(private ClientContract $client) {}

    /**
     * Demande un objet JSON. Le modèle ne reçoit que le texte déjà extrait.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function json(string $model, string $instruction, array $payload): array
    {
        $response = $this->client->chat()->create([
            'model' => $model,
            'temperature' => 0,
            'response_format' => ['type' => 'json_object'],
            'messages' => [
                ['role' => 'system', 'content' => $instruction],
                ['role' => 'user', 'content' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)],
            ],
        ]);

        $content = $response->choices[0]->message->content ?? '';
        $decoded = json_decode($content, true);

        return is_array($decoded) ? $decoded : [];
    }
}
