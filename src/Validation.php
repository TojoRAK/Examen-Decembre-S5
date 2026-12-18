<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

class Validation
{
    public static function verifierDates(string $arrivee, string $depart, string $jour): array
    {
        if (Dates::lire($arrivee) === null || Dates::lire($depart) === null) {
            return ['Date invalide : utilisez une vraie date au format AAAA-MM-JJ.'];
        }
        $refus = [];
        if ($depart <= $arrivee) {
            $refus[] = "Le départ doit être strictement après l'arrivée.";
        }
        if ($arrivee < $jour) {
            $refus[] = "L'arrivée ne peut pas être dans le passé.";
        }
        return $refus;
    }
    public static function verifierSejour(int $capacite, int $nbNuits, int $adultes, int $enfants): array
    {
        $refus = [];
        if ($nbNuits > 30) {
            $refus[] = "Un séjour dure 30 nuits au plus ($nbNuits demandées).";
        }
        if ($adultes < 1) {
            $refus[] = 'Il faut au moins un adulte.';
        }
        if ($enfants < 0) {
            $refus[] = "Le nombre d'enfants ne peut pas être négatif.";
        }
        $places = $adultes + intdiv(max(0, $enfants) + 1, 2);
        if ($places > $capacite) {
            $refus[] = "Capacité dépassée : $places places demandées pour $capacite.";
        }
        return $refus;
    }

    public static function verifierDemande(PDO $db, ?array $bungalow, array $demande, string $jour): array
    {
        if ($bungalow === null) {
            return ['Bungalow inconnu.'];
        }
        $refus = self::verifierDates($demande['arrivee'], $demande['depart'], $jour);
        if (!Disponibilite::estLibre(
            $db,
            (int) $bungalow['id'],
            $demande['arrivee'],
            $demande['depart']
        )) {
            $refus[] = "Bungalow occupé";
        }
        if ($refus) {
            return $refus;
        }
        $nbNuits = Dates::ecartJours($demande['arrivee'], $demande['depart']);
        return self::verifierSejour((int) $bungalow['capacite'], $nbNuits, $demande['adultes'], $demande['enfants']);
    }
}
