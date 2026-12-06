<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\SourceCategory;

final class CollectionLabels
{
    /**
     * @return array{0: string, 1: string}
     */
    public static function kind(string $kind): array
    {
        return match ($kind) {
            'rectificatif' => [__('Rectificatif'), 'warning'],
            'annulation' => [__('Annulation'), 'danger'],
            'report' => [__('Report'), 'warning'],
            'texte' => [__('Texte'), 'info'],
            'resultat' => [__('Résultat'), 'success'],
            'plan' => [__('Plan'), 'info'],
            default => [__('Avis'), 'gray'],
        };
    }

    /**
     * @return array{0: string, 1: string}
     */
    public static function textStatus(?string $status): array
    {
        return match ($status) {
            'lu' => [__('Lu'), 'success'],
            'illisible' => [__('Illisible'), 'danger'],
            default => [__('Non lu'), 'gray'],
        };
    }

    public static function category(SourceCategory $category): string
    {
        return match ($category) {
            SourceCategory::Etat => __('État'),
            SourceCategory::Regulateur => __('Régulateur'),
            SourceCategory::Presse => __('Presse'),
            SourceCategory::Agregateur => __('Agrégateur'),
            SourceCategory::Bailleur => __('Bailleur'),
            SourceCategory::Organisation => __('Organisation'),
            SourceCategory::Entreprise => __('Entreprise'),
        };
    }

    public static function requirement(string $kind): string
    {
        return match ($kind) {
            'retirer' => __('À retirer'),
            default => __('À remettre'),
        };
    }

    public static function discrepancy(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (in_array($value, [
            'Le texte de cette source diffère de la fiche retenue.',
            'This source differs from the retained record.',
        ], true)) {
            return __('Cette source diffère de la fiche retenue.');
        }

        return $value;
    }

    public static function sourceError(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (in_array($value, ['Le site n’a pas répondu.', 'The site did not respond.'], true)) {
            return __('Le site n’a pas répondu.');
        }

        if (preg_match('/^(?:Le site a répondu|The site responded) (\d+)\.$/u', $value, $match) === 1) {
            return __('Le site a répondu :status.', ['status' => $match[1]]);
        }

        return $value;
    }

    public static function textNote(?string $value): ?string
    {
        return match ($value) {
            null, '' => null,
            'Le PDF n’a pas pu être lu.', 'The PDF could not be read.' => __('Le PDF n’a pas pu être lu.'),
            'Le PDF n’a pas livré de texte.', 'The PDF did not yield text.' => __('Le PDF n’a pas livré de texte.'),
            'Le texte a été lu. Aucun avis n’y a été découpé.', 'The text was read. No notice was split out of it.' => __('Le texte a été lu. Aucun avis n’y a été découpé.'),
            'The file is not a PDF.' => __('Le fichier n’est pas un PDF.'),
            'The PDF has no text layer, and OCR is not installed.' => __('Le PDF n’a pas de couche de texte, et l’OCR n’est pas installé.'),
            'OCR did not yield text.' => __('L’OCR n’a pas livré de texte.'),
            default => $value,
        };
    }
}
