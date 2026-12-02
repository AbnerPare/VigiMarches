<?php

namespace App\Enums;

enum UserRole: string
{
    case Administrateur = 'administrateur';
    case Responsable = 'responsable';
    case Contributeur = 'contributeur';
    case Lecteur = 'lecteur';
    case Abonne = 'abonne';
    case Relais = 'relais';

    public function label(): string
    {
        return match ($this) {
            self::Administrateur => 'Administrateur',
            self::Responsable => 'Responsable',
            self::Contributeur => 'Contributeur',
            self::Lecteur => 'Lecteur',
            self::Abonne => 'Abonné',
            self::Relais => 'Relais',
        };
    }
}
