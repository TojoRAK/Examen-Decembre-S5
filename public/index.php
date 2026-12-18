<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Controleur;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

Flight::route('GET /', [Controleur::class, 'accueil']);
Flight::route('POST /devis', [Controleur::class, 'devis']);
Flight::route('POST /annuler/@id', [Controleur::class, 'annuler']);

// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /reserver       enregistre la réservation

Flight::start();
