<?php

namespace App\controllers;

use Flight;
use App\models\ReservationModel;

class ReservationController {

    private ReservationModel $model;

    public function __construct() {
        $this->model = new ReservationModel();
    }

    public function accueil(): void {
        $this->afficher(null, 'succes', [], '2026-03-02');
    }

    public function save(): void {
        $r = Flight::get('reservation');
        if ($r === null) {
            Flight::halt(400, 'Données de réservation absentes : middleware non exécuté.');
        }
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
}