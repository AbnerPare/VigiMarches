<?php

declare(strict_types=1);

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sends a text message through the company's own SMS gateway, described entirely in configuration.
 */
class SmsSender
{
    public function configured(): bool
    {
        return filled(config('vigimarches.sms.url'));
    }

    /**
     * Sends the message; false when no gateway is set or the gateway refuses it.
     * The message itself is never logged: it may carry a login code.
     */
    public function send(string $phone, string $message): bool
    {
        if (! $this->configured()) {
            return false;
        }

        $config = (array) config('vigimarches.sms');
        $payload = array_filter([
            (string) $config['to_field'] => $phone,
            (string) $config['message_field'] => $message,
            (string) $config['sender_field'] => $config['sender'] ?? null,
        ], static fn ($value, $key): bool => $key !== '' && filled($value), ARRAY_FILTER_USE_BOTH);

        try {
            $request = Http::timeout(max(1, (int) $config['timeout']))
                ->acceptJson()
                ->withHeaders($this->headers((string) ($config['headers'] ?? ''), (string) ($config['token'] ?? '')));

            if (($config['format'] ?? 'json') === 'form') {
                $request = $request->asForm();
            }

            $response = strtoupper((string) ($config['method'] ?? 'POST')) === 'GET'
                ? $request->get((string) $config['url'], $payload)
                : $request->post((string) $config['url'], $payload);
        } catch (Throwable $exception) {
            Log::warning('SMS non envoyé : la passerelle ne répond pas.', ['error' => $exception->getMessage()]);

            return false;
        }

        if (! $response->successful()) {
            Log::warning('SMS refusé par la passerelle.', ['status' => $response->status()]);

            return false;
        }

        return true;
    }

    /**
     * Headers written "Name: value" and separated by "|" or new lines; :token is replaced by the gateway token.
     *
     * @return array<string, string>
     */
    private function headers(string $definition, string $token): array
    {
        $headers = [];

        foreach (preg_split('/[|\n]/', $definition) ?: [] as $line) {
            [$name, $value] = array_pad(explode(':', $line, 2), 2, '');
            $name = trim($name);
            $value = trim(str_replace(':token', $token, $value));

            if ($name === '' || $value === '' || (str_contains($line, ':token') && $token === '')) {
                continue;
            }

            $headers[$name] = $value;
        }

        return $headers;
    }
}
