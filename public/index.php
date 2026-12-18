<?php
declare(strict_types=1);
// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Controleur;

Flight::set('flight.handle_errors', true);
Flight::set('flight.log_errors', true);

Flight::map('error', function (Throwable $error) {
    echo '<pre>';
    echo $error->getMessage() . "\n\n";
    echo $error->getTraceAsString();
    echo '</pre>';
});


Flight::set('flight.views.path', __DIR__ . '/../app/views');

Flight::route('GET /', [Controleur::class, 'accueil']);
Flight::route('POST /devis', [Controleur::class, 'devis']);
Flight::route('POST /annuler/@id', [Controleur::class, 'annuler']);
Flight::route('POST /reserver', [Controleur::class, 'reserver']);


// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /reserver       enregistre la réservation

Flight::start();
