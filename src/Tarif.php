<?php
declare(strict_types=1);

namespace Bungalows;

class Tarif
{
    public static function coefficientSaison(string $nuit): int
    {
        $mj = substr($nuit, 5, 5);
        if (($mj >= '07-15' && $mj <= '09-15') || $mj >= '12-15' || $mj <= '01-05') {
            return 150;
        }
        if (($mj >= '05-01' && $mj <= '07-14') || ($mj >= '09-16' && $mj <= '11-30')) {
            return 120;
        }
        return 100;
    }

    public static function coefficientWeekEnd(string $nuit): int
    {
        $jour = (int) Dates::lire($nuit)->format('N');
        return ($jour === 5 || $jour === 6) ? 120 : 100;
    }

    public static function prixNuit(int $base, string $nuit): int
    {
        return intdiv($base * self::coefficientSaison($nuit) * self::coefficientWeekEnd($nuit) + 5000, 10000);
    }

    public static function sejourMinimale(string $arrivee, string $depart): int
    {
        $mjArrivee = substr($arrivee, 5, 5);
        $mjDepart = substr($depart, 5, 5);
        if ($mjArrivee >= '07-15' && $mjDepart <= '09-15') {
            return 7;
        }
        return 2;
    }

}
