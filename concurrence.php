<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Disponibilite;
use Bungalows\Reservation;

const BUNGALOW_ID = 1;
const ARRIVEE = '2040-01-10';
const DEPART = '2040-01-14';

function ouvrir(string $fichier): PDO
{
    $db = new PDO('sqlite:' . $fichier);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_TIMEOUT, 0);
    $db->exec('PRAGMA busy_timeout = 0');
    return $db;
}

function nouvelleBase(): string
{
    $source = __DIR__ . '/data/bungalows.sqlite';
    $copie = tempnam(sys_get_temp_dir(), 'bungalows-concurrence-');

    if ($copie === false || !copy($source, $copie)) {
        throw new RuntimeException('Impossible de préparer la base temporaire.');
    }

    return $copie;
}

function demande(string $client): array
{
    return [
        'id_bungalow' => BUNGALOW_ID,
        'nom_client' => $client,
        'email' => strtolower(str_replace(' ', '.', $client)) . '@example.test',
        'arrivee' => ARRIVEE,
        'depart' => DEPART,
        'adultes' => 2,
        'enfants' => 0,
    ];
}

function devisDemo(): array
{
    return [
        'net' => 100000,
        'taxe' => 4000,
        'acompte' => 30000,
    ];
}

function libre(PDO $db): bool
{
    return Disponibilite::estLibre(
        $db,
        BUNGALOW_ID,
        ARRIVEE,
        DEPART
    );
}

function inserer(PDO $db, string $client): void
{
    Reservation::creer(
        demande($client),
        '2040-01-01',
        devisDemo(),
        $db
    );
}

function nombreReservations(PDO $db): int
{
    return (int) $db->query(
        "SELECT COUNT(*) FROM reservation
         WHERE id_bungalow = 1
           AND arrivee = '2040-01-10'
           AND depart = '2040-01-14'"
    )->fetchColumn();
}

function sansVerrou(): void
{
    $fichier = nouvelleBase();
    $a = ouvrir($fichier);
    $b = ouvrir($fichier);

    try {
        $libreA = libre($a);
        $libreB = libre($b);
        echo "(a) Sans verrou : A libre = " . ($libreA ? 'oui' : 'non')
            . ", B libre = " . ($libreB ? 'oui' : 'non') . PHP_EOL;

        if ($libreA) {
            inserer($a, 'Client A');
        }
        if ($libreB) {
            inserer($b, 'Client B');
        }

        echo '    Réservations finalement enregistrées : '
            . nombreReservations($a) . PHP_EOL;
    } finally {
        $a = null;
        $b = null;
        unlink($fichier);
    }
}

function avecVerrou(): void
{
    $fichier = nouvelleBase();
    $a = ouvrir($fichier);
    $b = ouvrir($fichier);

    try {
        $a->exec('BEGIN IMMEDIATE');
        echo '(b) Avec BEGIN IMMEDIATE : A démarre sa transaction.' . PHP_EOL;
        echo '    A libre = ' . (libre($a) ? 'oui' : 'non') . PHP_EOL;

        try {
            $b->exec('BEGIN IMMEDIATE');
            echo "    ERREUR : B a obtenu le verrou." . PHP_EOL;
            $b->exec('ROLLBACK');
        } catch (PDOException $exception) {
            echo '    B refusé tant que A est en cours : '
                . $exception->getMessage() . PHP_EOL;
        }

        inserer($a, 'Client A');
        $a->exec('COMMIT');
        echo '    A valide sa réservation ; réservations enregistrées : '
            . nombreReservations($a) . PHP_EOL;
    } finally {
        $a = null;
        $b = null;
        unlink($fichier);
    }
}

echo "Démonstration de concurrence SQLite" . PHP_EOL;
sansVerrou();
avecVerrou();
