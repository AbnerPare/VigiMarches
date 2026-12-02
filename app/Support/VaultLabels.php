<?php

declare(strict_types=1);

namespace App\Support;

final class VaultLabels
{
    /**
     * @return array{0: string, 1: string}
     */
    public static function kind(?string $kind): array
    {
        return match ($kind) {
            'piece' => ['Pièce administrative', 'info'],
            'reference' => ['Référence', 'success'],
            'attestation' => ['Attestation de bonne fin', 'success'],
            'cv' => ['CV', 'gray'],
            'moyen' => ['Moyen', 'gray'],
            'tarif' => ['Ligne tarifaire', 'warning'],
            'texte' => ['Texte type', 'gray'],
            default => ['Non écrit', 'gray'],
        };
    }

    public static function reminder(string $status): string
    {
        return $status;
    }
}
