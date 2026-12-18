<?php
declare(strict_types=1);

namespace Bungalows;

class Devis
{

    public static function getDevis(
        array $reservation,
        array $bungalow,
        string $dateSimulation
    ): array {
        $nuits = Dates::nuits($reservation['arrivee'], $reservation['depart']);

        $detail = [];
        $sousTotal = 0;

        foreach ($nuits as $nuit) {
            $prix = Tarif::prixNuit((int) $bungalow['prix_base'], $nuit);
            $detail[] = [$nuit, $prix];
            $sousTotal += $prix;
        }

        $donneesRemise = array_merge($reservation, [
            'debut' => $reservation['arrivee'],
            'fin' => $reservation['depart'],
            'date_simulation' => $dateSimulation,
        ]);

        $pourcentageRemise = Remise::getRemiseFinale($donneesRemise);
        $montantRemise = intdiv($sousTotal * $pourcentageRemise + 50, 100);
        $net = $sousTotal - $montantRemise;
        $taxe = self::getTaxe((int) $reservation['adultes'], count($nuits));
        $total = $net + $taxe;

        $remiseType = 'aucune';
        if ($pourcentageRemise > 0) {
            $remiseLongue = Remise::remiseLongueDuree(count($nuits));
            $remiseType = $pourcentageRemise === $remiseLongue
                ? 'longue durée'
                : 'fidélité';
        }

        return [
            'nb_nuits' => count($nuits),
            'sous_total' => $sousTotal,
            'remise_type' => $remiseType,
            'remise_pourcentage' => $pourcentageRemise,
            'remise' => $montantRemise,
            'net' => $net,
            'taxe' => $taxe,
            'total' => $total,
            'acompte' => self::getAcompte(
                $net,
                $reservation['arrivee'],
                $dateSimulation
            ),
            'detail' => $detail,
        ];
    }

    public static function getTaxe($nb_adulte, $nb_nuits)
    {
        return 2000 * $nb_adulte * min($nb_nuits, 7);
    }

    public static function getAcompte(int $net, string $arrivee, string $dateSimulation): int
    {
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
