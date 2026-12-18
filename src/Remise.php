<?php
declare(strict_types=1);

namespace Bungalows;

class Remise
{
    public static function remiseLongueDuree($totalNuits): int
    {
        if ($totalNuits >= 14) {
            return 15;
        }
        if ($totalNuits >= 7) {
            return 10;
        }
        return 0;
    }

    public static function estHauteSaison(string $date): bool
    {
        $dateObj = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        if ($dateObj === false) {
            throw new \InvalidArgumentException('Date invalide');
        }

        $moisJour = $dateObj->format('md');

        return (
            ($moisJour >= '0715' && $moisJour <= '0915')
            ||
            ($moisJour >= '1215' || $moisJour <= '0105')
        );
    }
    public static function contientHauteSaison(
        string $arrivee,
        string $depart
    ): bool {
        $nuit = new \DateTimeImmutable($arrivee);
        $fin = new \DateTimeImmutable($depart);

        while ($nuit < $fin) {
            if (self::estHauteSaison($nuit->format('Y-m-d'))) {
                return true;
            }

            $nuit = $nuit->modify('+1 day');
        }

        return false;
    }
    public static function remiseFidelite($email, $debut, $fin, $date_simulation)
    {
        $sql = "SELECT COUNT(*) FROM reservation WHERE LOWER(TRIM(email)) = LOWER(TRIM(:email)) AND depart <= :date_simulation AND statut = 'CONFIRMEE'";
        $db = Base::ouvrir();
        $stmt = $db->prepare($sql);
        $stmt->bindValue(':email', $email);
        $stmt->bindValue(':date_simulation', $date_simulation);
        $stmt->execute();

        $nb_sejours = (int) $stmt->fetchColumn();
        if (self::contientHauteSaison($debut, $fin)) {
            return 0;
        }
        if ($nb_sejours >= 5) {
            return 8;
        }
        if ($nb_sejours >= 2) {
            return 5;
        }
        return 0;
    }

    public static function getRemiseFinale($reservation): int
    {
        $debut = new \DateTimeImmutable($reservation['debut']);
        $fin = new \DateTimeImmutable($reservation['fin']);

        $nbNuits = $debut->diff($fin)->days;

        $remiseLongueDuree = self::remiseLongueDuree($nbNuits);

        $remiseFidelite = self::remiseFidelite(
            $reservation['email'],
            $reservation['debut'],
            $reservation['fin'],
            $reservation['date_simulation']
        );

        return max($remiseLongueDuree, $remiseFidelite);
    }

}