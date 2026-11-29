<?php

namespace App\Service;

use App\Entity\Outing;
use App\Model\OutingCriteria;

class OutingFilter
{
    /**
     * Options des selects, à partir de toutes les sorties de la discipline.
     *
     * @return array{levels: array, locations: array, durations: array}
     */
    public function options(array $outings, string $locale): array
    {
        $levels = [];
        $locations = [];
        $durations = [];
        foreach ($outings as $o) {
            if ($o->getLevel()) {
                $levels[$o->getLevel()->value] = $o->getLevel();  // clé = valeur → un doublon écrase le précédent
            }
            if($o->getLocation()){
                $loc = $o->getLocationFor($locale);
                if ($loc) $locations[$loc] = $loc;
            }
            if ($o->getDuration()){
                $dur = $o->getDurationFor($locale);
                if ($dur) $durations[$dur] = $dur;
            }
        }

        return [
              'levels' => $levels,
              'locations' => $locations,
              'durations' => $durations,
          ];
    }

    /**
     * Nombre de filtres actifs respectés par la sortie.
     */
    public function score(Outing $o, OutingCriteria $criteria, string $locale): int
    {
        $total = 0;

        if ($criteria->level !== null && $o->getLevel() === $criteria->level) {
            $total++;
        }

        if ($criteria->location !== '' && $o->getLocationFor($locale) === $criteria->location) {
            $total++;
        }

        if ($criteria->duration !== '' && $o->getDurationFor($locale) === $criteria->duration) {
            $total++;
        }

        return $total;
    }

    /**
     * Sorties qui respectent tous les filtres actifs.
     */
    public function filter(array $outings, OutingCriteria $criteria, string $locale): array
    {
        $active = $criteria->activeCount();

        return array_values(array_filter(
            $outings,
            fn (Outing $o) => $this->score($o, $criteria, $locale) === $active,
        ));
    }

    // closest() //todo
}
