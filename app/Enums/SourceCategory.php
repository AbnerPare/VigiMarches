<?php

namespace App\Enums;

enum SourceCategory: string
{
    case Etat = 'etat';
    case Regulateur = 'regulateur';
    case Presse = 'presse';
    case Agregateur = 'agregateur';
    case Bailleur = 'bailleur';
    case Organisation = 'organisation';
    case Entreprise = 'entreprise';

    public function label(): string
    {
        return match ($this) {
            self::Etat => 'État',
            self::Regulateur => 'Régulateur',
            self::Presse => 'Presse',
            self::Agregateur => 'Agrégateur',
            self::Bailleur => 'Bailleur',
            self::Organisation => 'Organisation',
            self::Entreprise => 'Entreprise',
        };
    }
}
