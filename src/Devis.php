<?php
declare(strict_types=1);

namespace Bungalows;

class Devis
{

    public static function getTaxe($nb_adulte, $nb_nuits)
    {
        return 2000 * $nb_adulte * min($nb_nuits, 7);
    }

    public static function getAcompte(int $net,string $arrivee,string $dateSimulation): int {
        $dateArrivee = new \DateTimeImmutable($arrivee);
        $dateDuJour = new \DateTimeImmutable($dateSimulation);

        $joursAvantArrivee = (int) $dateDuJour
            ->diff($dateArrivee)
            ->format('%r%a');
        if ($joursAvantArrivee < 7) {
            return $net;
        }
        $acompte = (int) ceil(($net * 30) / 100000) * 1000;

        return min($acompte, $net);
    }
}