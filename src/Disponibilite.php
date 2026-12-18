<?php
declare(strict_types=1);

namespace Bungalows;

use Flight;

class Disponibilite
{

    public static function estLibre($db, $bungalowId, $arrivee, $depart): bool
    {
        $sql = "SELECT COUNT(*)
                    FROM (
                        SELECT r.id
                        FROM reservation r
                        WHERE r.id_bungalow = ?
                        AND r.statut = 'CONFIRMEE'
                        AND r.arrivee < ?
                        AND r.depart > ?

                        UNION ALL

                        SELECT f.id
                        FROM fermeture f
                        WHERE f.id_bungalow = ?
                        AND f.debut < ?
                        AND f.fin > ?
                    ) AS conflits";


        // if ($ignorerId !== null) {
        //     $sql .= ' AND id <> :ignorerId';
        //     $params[':ignorerId'] = $ignorerId;
        // }

        $stmt = $db->prepare($sql);
        $stmt->execute([
            $bungalowId,
            $depart,
            $arrivee,
            $bungalowId,
            $depart,
            $arrivee
        ]);

        return (int) $stmt->fetchColumn() === 0;
    }

    public static function prochaineArrivee(\PDO $db, int $bungalowId, int $nbNuits, string $debut): ?string
    {
        $limite = Dates::ajouter($debut, 365);
        for ($arrivee = $debut; $arrivee < $limite; $arrivee = Dates::ajouter($arrivee, 1)) {
            if (self::estLibre($db, $bungalowId, $arrivee, Dates::ajouter($arrivee, $nbNuits))) {
                return $arrivee;
            }
        }
        return null;
    }
}
