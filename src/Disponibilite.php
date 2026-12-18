<?php
declare(strict_types=1);

namespace Bungalows;

use Flight;

class Disponibilite
{

    public static function estLibre($bungalowId, $arrivee, $depart, $ignorerId = null): bool
    {
        $sql = '
        SELECT COUNT(*)
        FROM reservation
        WHERE id_bungalow = :id
          AND statut = "CONFIRMEE"
          AND arrivee < :depart
          AND depart > :arrivee';

        $params = [
            ':id' => $bungalowId,
            ':arrivee' => $arrivee,
            ':depart' => $depart,
        ];

        if ($ignorerId !== null) {
            $sql .= ' AND id <> :ignorerId';
            $params[':ignorerId'] = $ignorerId;
        }

        $db = Base::ouvrir();
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() === 0;
    }


}