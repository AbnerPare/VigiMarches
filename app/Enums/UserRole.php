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
}
