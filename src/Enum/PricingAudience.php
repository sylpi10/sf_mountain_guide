<?php

namespace App\Enum;

/**
 * À qui s'adresse une ligne de tarif : groupe privé (prix pour tout le groupe) ou sortie collective (prix par personne).
 */
enum PricingAudience: string
{
    case PrivateGroup = 'private';
    case Collective = 'collective';

    public function label(): string
    {
        return match ($this) {
            self::PrivateGroup => 'Groupe privé (tarif pour le groupe)',
            self::Collective => 'Sortie collective (tarif par personne)',
        };
    }
}
