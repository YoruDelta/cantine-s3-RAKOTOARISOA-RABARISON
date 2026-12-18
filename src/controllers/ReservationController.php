<?php

namespace App\controllers;

use Flight;
use App\models\ReservationModel;
use App\Regle2;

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
        Flight::clear('reservation');

        $montant = Regle2::calculerMontant(
            $this->model->prixMenu($r['menu']),
            $r['couverts'],
            $r['date_debut'],
            $r['date_fin'],
            $r['date_jour']
        );

        $id = $this->model->inserer($r, $montant);
        $texte = number_format($montant, 0, ',', ' ');
        $this->afficher("Réservation n°$id enregistrée pour {$r['client']} : $texte Ar à payer.", 'succes', [], $r['date_jour']);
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