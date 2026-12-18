<?php
declare(strict_types=1);

namespace Bungalows;

class Annulation
{
    
    public static function tauxPenalite(int $joursAvant, bool $hauteSaison): int
    {
        $f = $hauteSaison ? 2 : 1;
        if ($joursAvant >= 14 * $f) {
            return 0;
        }
        if ($joursAvant >= 7 * $f) {
            return 30;
        }
        if ($joursAvant >= 2 * $f) {
            return 70;
        }
        return 100;
    }

    public static function calculer(int $net, int $verse, string $arrivee, string $dateAnnulation): array
    {
        $joursAvant = Dates::ecartJours($dateAnnulation, $arrivee);
        $hauteSaison = Tarif::coefficientSaison($arrivee) === 150;
        $taux = self::tauxPenalite($joursAvant, $hauteSaison);
        $penalite = intdiv($net * $taux + 50, 100);

        return [
            'jours_avant' => $joursAvant,
            'taux' => $taux,
            'penalite' => $penalite,
            'remboursement' => max(0, $verse - $penalite),
            'reste_du' => max(0, $penalite - $verse),
        ];
    }
}
