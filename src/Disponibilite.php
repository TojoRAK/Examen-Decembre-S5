<?php
declare(strict_types=1);

namespace Bungalows;

use Flight;

class Disponibilite
{

    public static function estLibre($bungalowId, $arrivee, $depart, $ignorerId = null): bool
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

        $db = Base::ouvrir();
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


}