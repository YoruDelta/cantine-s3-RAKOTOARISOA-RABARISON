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

Flight::group('', function () {
    Flight::route('POST /reserver', [ReservationController::class, 'save']);
}, [new RegleMiddleware()]);

Flight::route('POST /reserver', function () {
    $pdo = Database::connexion();
    $donnees = Flight::request()->data->getData();

    $client    = $donnees['client'] ?? '';
    $menu      = $donnees['menu'] ?? '';
    $couverts  = (int) ($donnees['couverts'] ?? 0);
    $dateDebut = $donnees['date_debut'] ?? '';
    $dateFin   = $donnees['date_fin'] ?? '';
    $dateJour  = $donnees['date_jour'] ?? '';

    // R1 et R2 viendront ici
    $erreur = Regle::delaiPreparation($dateDebut, $dateJour);   // R3
    if ($erreur === null) {
        $erreur = Regle::disponibilite($pdo, $dateDebut, $dateFin, $couverts);   // R4
    }

    if ($erreur !== null) {
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => $erreur,
            'type' => 'erreur',
            'saisie' => $donnees,
            'dateJour' => $dateJour,
        ]);
        return;
    }

    // enregistrement ici, après R1 à R4
});
Flight::start();
