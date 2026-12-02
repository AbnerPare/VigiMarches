<?php

declare(strict_types=1);

namespace App\Support;

final class DecisionLabels
{
    /**
     * @return array{0: string, 1: string}
     */
    public static function choice(?string $choice): array
    {
        return match ($choice) {
            'repondre' => ['Répondre', 'success'],
            'attendre' => ['Attendre', 'warning'],
            'renoncer' => ['Renoncer', 'gray'],
            'groupement' => ['Groupement', 'info'],
            'sous_traitance' => ['Sous-traitance', 'info'],
            'bloque' => ['Bloqué', 'danger'],
            default => ['Non écrit', 'gray'],
        };
    }

    public static function block(?string $reason): ?string
    {
        if ($reason === null || $reason === '') {
            return null;
        }

        return $reason;
    }
}
