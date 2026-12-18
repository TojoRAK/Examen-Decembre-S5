<?php
namespace Bungalows;

class Validation
{
    public static function verifierSejour(int $capacite, int $nbNuits, int $adultes, int $enfants): array
    {
        $refus = [];
        if ($adultes + $enfants > $capacite) {
            $refus[] = 'capacité';
        }
        if ($nbNuits < 1) {
            $refus[] = 'durée';
        }
        if ($adultes < 1) {
            $refus[] = 'adulte';
        }
        return $refus;
    }

    public static function verifierDates(string $arrivee, string $depart, string $ajd): array
    {
        $refus = [];
        if ($arrivee >= $depart) {
            $refus[] = 'ordre';
        }
        if ($arrivee < $ajd) {
            $refus[] = 'passé';
        }
        return $refus;
    }
}