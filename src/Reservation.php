<?php
declare(strict_types=1);

namespace Bungalows;

class Reservation
{

    public static function creer($demande, $date_simulation, $devis, $db)
    {
        $sql = "INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, net, taxe, verse, cree_le) VALUES
        (:id_bungalow, :nom_client, :email, :arrivee, :depart, :adultes, :enfants, :net, :taxe, :versee, :cree_le)";

        $stmt = $db->prepare($sql);

        $stmt->bindValue(':id_bungalow', $demande['id_bungalow']);
        $stmt->bindValue(':nom_client', $demande['nom_client']);
        $stmt->bindValue(':email', $demande['email']);
        $stmt->bindValue(':arrivee', $demande['arrivee']);
        $stmt->bindValue(':depart', $demande['depart']);
        $stmt->bindValue(':adultes', $demande['adultes']);
        $stmt->bindValue(':enfants', $demande['enfants']);
        $stmt->bindValue(':net', $devis['net']);
        $stmt->bindValue(':taxe', $devis['taxe']);
        $stmt->bindValue(':versee', $devis['acompte']);
        $stmt->bindValue(':cree_le', $date_simulation);

        $stmt->execute();

    }


}
