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

    public static function prochaineLibre(): void
    {
        $d = Flight::request()->data;
        $recherche = [
            'id_bungalow' => (int) $d->id_bungalow,
            'nuits' => (int) $d->nuits,
            'debut' => (string) $d->debut,
        ];
        $db = Base::ouvrir();
        $bungalow = Bungalow::trouver($db, $recherche['id_bungalow']);

        if ($bungalow === null || $recherche['nuits'] < 1 || $recherche['nuits'] > 30 || Dates::lire($recherche['debut']) === null) {
            self::page([
                'recherche' => $recherche,
                'message' => ['type' => 'erreur', 'texte' => 'Recherche impossible : bungalow, nombre de nuits (1 à 30) et date de début valides requis.'],
            ]);
            return;
        }

        $arrivee = Disponibilite::prochaineArrivee($db, $recherche['id_bungalow'], $recherche['nuits'], $recherche['debut']);
        self::page([
            'recherche' => $recherche,
            'libre' => [
                'bungalow' => $bungalow['nom'],
                'arrivee' => $arrivee,
                'depart' => $arrivee !== null ? Dates::ajouter($arrivee, $recherche['nuits']) : null,
            ],
        ]);
    }

    /**
     * Affiche la page. Variables transmises à la vue (toutes facultatives) :
     *   saisie    : tableau des champs du formulaire, pour les réafficher
     *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
     *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
     *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
     *   recherche : champs du formulaire « prochaine arrivée libre » (bonus A)
     *   libre     : ['bungalow' => nom, 'arrivee' => date|null, 'depart' => date|null]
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
            'recherche' => [],
            'libre' => null,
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
