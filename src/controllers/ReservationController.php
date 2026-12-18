<?php

namespace App\controllers;

use Flight;
use App\models\ReservationModel;
use App\Regle;

class ReservationController {

    private ReservationModel $model;
    private const DATE_PAR_DEFAUT = '2026-03-02';


    public function __construct() {
        $this->model = new ReservationModel();
    }

    public function accueil(): void {
        $this->afficher(null, 'succes', [], '2026-03-02');
    }

    public function save(): void {
        $r = Flight::get('reservation');
        Flight::clear('reservation');

        $id = $this->model->inserer($r);
        $this->afficher("Réservation n°$id enregistrée pour {$r['client']}.", 'succes', [], $r['date_jour']);
    }

    public function afficher(?string $message, string $type, array $saisie, string $dateJour): void {
        Flight::render('accueil', [
            'reservations' => $this->model->toutes(),
            'menus' => $this->model->menus(),
            'message' => $message,
            'type' => $type,
            'saisie' => $saisie,
            'dateJour' => $dateJour,
        ]);
    }


    public function annuler(string $id): void {
        $dateJour = trim((string) (Flight::request()->data->date_jour ?? self::DATE_PAR_DEFAUT));
        $numero = ctype_digit($id) ? (int) $id : 0;   // "abc" => numéro inconnu

        $reservation = $this->model->trouver($numero);
        $erreur = Regle::annulation($reservation, $dateJour);

        if ($erreur !== null) {
            $this->afficher($erreur, 'erreur', [], $dateJour);
            return;
        }

        $remboursement = Regle::remboursement($reservation, $dateJour);
        $this->model->annuler($numero, $dateJour, $remboursement);

        $this->afficher(
            "Réservation n°$numero annulée. Remboursement : " . number_format($remboursement, 0, '', ' ') . ' Ar.',
            'succes',
            [],
            $dateJour
        );
    }
}