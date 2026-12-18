<?php

declare(strict_types=1);

namespace Bungalows;

use PDO;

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


    public static function annuler(PDO $db, int $id, string $dateAnnulation): array
    {
        if (Dates::lire($dateAnnulation) === null) {
            return ['erreurs' => ["Date d'annulation invalide."]];
        }
        $st = $db->prepare('SELECT * FROM reservation WHERE id = ?');
        $st->execute([$id]);
        $r = $st->fetch();
        if (!$r) {
            return ['erreurs' => ["Réservation n° $id inconnue."]];
        }
        if ($r['statut'] === 'ANNULEE') {
            return ['erreurs' => ["La réservation n° $id est déjà annulée."]];
        }
        if ($dateAnnulation >= $r['depart']) {
            return ['erreurs' => ["Séjour terminé : impossible d'annuler le jour du départ ou après."]];
        }

        $calcul = self::calculer((int) $r['net'], (int) $r['verse'], $r['arrivee'], $dateAnnulation);

        $maj = $db->prepare("UPDATE reservation
                                SET statut = 'ANNULEE', penalite = ?, remboursement = ?, annulee_le = ?
                              WHERE id = ? AND statut = 'CONFIRMEE'");
        $maj->execute([$calcul['penalite'], $calcul['remboursement'], $dateAnnulation, $id]);
        if ($maj->rowCount() === 0) {
            return ['erreurs' => ["La réservation n° $id est déjà annulée."]];
        }
        return $calcul + ['id' => $id];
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
