<?php

declare(strict_types=1);

namespace App\Support;

final class ReviewLabels
{
    /**
     * @return array{0: string, 1: string}
     */
    public static function status(?string $status): array
    {
        return match ($status) {
            'validee' => ['Validée', 'success'],
            'proposee' => ['Proposée', 'warning'],
            default => ['À préparer', 'gray'],
        };
    }

    /**
     * @return array{0: string, 1: string}
     */
    public static function decision(string $status): array
    {
        return match ($status) {
            'retenu' => ['Retenu', 'success'],
            'ecarte' => ['Écarté', 'gray'],
            default => ['Proposé', 'warning'],
        };
    }

    public static function channel(string $channel): string
    {
        return match ($channel) {
            'courriel' => 'Courriel',
            'whatsapp' => 'WhatsApp',
            'sms' => 'SMS',
            default => $channel,
        };
    }

    public static function reminder(string $status): string
    {
        return $status;
    }
}
