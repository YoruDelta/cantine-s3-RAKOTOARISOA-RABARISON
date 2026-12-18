<?php
declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');



require __DIR__ . '/../vendor/autoload.php';

use App\controllers\ReservationController;
use App\Database;
use App\middlewares\RegleMiddleware;
use App\Regle;

Flight::set('flight.views.path', __DIR__ . '/../views');
Flight::set('flight.handle_errors', false);

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', [ReservationController::class, 'accueil']);

// Vos routes sont à ajouter ici, avant Flight::start() (voir ENONCE.md).
Flight::route('POST /reserver', [ReservationController::class, 'save'])->addMiddleware(new RegleMiddleware());
Flight::route('POST /annuler/@id', [ReservationController::class, 'annuler']);
Flight::start();
