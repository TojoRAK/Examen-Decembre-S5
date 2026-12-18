<?php
declare(strict_types=1);

namespace Bungalows;

use Flight;

class Controleur
{
    public static function accueil(): void
    {
        $message = null;
        $code = (string) Flight::request()->query->message;

        if ($code === 'reservation-creee') {
            $message = [
                'type' => 'ok',
                'texte' => 'Réservation créée avec succès.',
            ];
        }

        self::page(['message' => $message]);
    }

    public static function devis(): void
    {
        $demande = self::demande();
        $db = Base::ouvrir();

        $bungalow = Bungalow::trouver($db, $demande['id_bungalow']);
        $jour = self::jourDuFormulaire();
        $erreurs = Validation::verifierDemande($db, $bungalow, $demande, $jour);

        $resultat = ['erreurs' => $erreurs];
        if (!$erreurs) {
            $devis = Devis::getDevis($demande, $bungalow, $jour);
            $libelleRemise = $devis['remise_pourcentage'] > 0
                ? 'Remise (' . $devis['remise_type'] . ', '
                . $devis['remise_pourcentage'] . ' %)'
                : 'Remise';

            $resultat = [
                'lignes' => [
                    ['Nombre de nuits', $devis['nb_nuits'] . ' nuit(s)'],
                    ['Sous-total', $devis['sous_total']],
                    [$libelleRemise, $devis['remise']],
                    ['Net', $devis['net']],
                    ['Taxe de séjour', $devis['taxe']],
                    ['Total', $devis['total']],
                    ['Acompte à verser', $devis['acompte']],
                ],
                'detail' => $devis['detail'],
                'reservable' => true,
            ];
        }

        self::page([
            'saisie' => $demande,
            'resultat' => $resultat,
            'message' => $erreurs ? null : ['type' => 'ok', 'texte' => 'Demande acceptable.'],
        ]);
    }

    public static function annuler(string $id): void
    {
        $r = Annulation::annuler(Base::ouvrir(), (int) $id, self::jourDuFormulaire());
        $ar = fn(int $n) => number_format($n, 0, ',', ' ') . ' Ar';

        $message = isset($r['erreurs'])
            ? ['type' => 'erreur', 'texte' => 'Annulation refusée : ' . implode(' ', $r['erreurs'])]
            : [
                'type' => 'ok',
                'texte' => "Réservation n° {$r['id']} annulée ({$r['jours_avant']} jour(s) avant l'arrivée). "
                    . "Pénalité {$r['taux']} % : " . $ar($r['penalite'])
                    . ', remboursement : ' . $ar($r['remboursement'])
                    . ', reste dû : ' . $ar($r['reste_du']) . '.'
            ];

        self::page(['message' => $message]);
    }
    public static function reserver(): void
    {

        $demande = self::demande();
        $db = Base::ouvrir();
        $bungalow = Bungalow::trouver($db, $demande['id_bungalow']);
        $jour = self::jourDuFormulaire();
        $transaction = false;

        try {
            $db->exec('BEGIN IMMEDIATE');
            $transaction = true;

            $erreurs = Validation::verifierDemande(
                $db,
                $bungalow,
                $demande,
                $jour
            );

            if ($erreurs) {
                $db->exec('ROLLBACK');
                $transaction = false;

                self::page([
                    'saisie' => $demande,
                    'resultat' => ['erreurs' => $erreurs],
                ]);
                return;
            }

            $devis = Devis::getDevis($demande, $bungalow, $jour);

            Reservation::creer($demande, $jour, $devis, $db);

            $db->exec('COMMIT');
            $transaction = false;

            Flight::redirect('/?message=reservation-creee');
            return;
        } catch (\Throwable $exception) {
            if ($transaction) {
                $db->exec('ROLLBACK');
            }

            throw $exception;
        }

    }

    /**
     * Affiche la page. Variables transmises à la vue (toutes facultatives) :
     *   saisie    : tableau des champs du formulaire, pour les réafficher
     *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
     *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
     *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
     */
    private static function page(array $extra = []): void
    {
        $db = Base::ouvrir();
        Flight::render('accueil', $extra + [
            'bungalows' => Bungalow::tous($db),
            'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
            'jour' => self::jourDuFormulaire(),
            'saisie' => [],
            'resultat' => null,
            'message' => null,
        ]);
    }

    /** Lit les champs du formulaire de demande de séjour. */
    private static function demande(): array
    {
        $d = Flight::request()->data;
        return [
            'id_bungalow' => (int) $d->id_bungalow,
            'nom_client' => trim((string) $d->nom_client),
            'email' => trim((string) $d->email),
            'arrivee' => (string) $d->arrivee,
            'depart' => (string) $d->depart,
            'adultes' => (int) $d->adultes,
            'enfants' => (int) $d->enfants,
        ];
    }

    /** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
    private static function jourDuFormulaire(): string
    {
        $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
        return $jour !== '' ? $jour : date('Y-m-d');
    }
}
