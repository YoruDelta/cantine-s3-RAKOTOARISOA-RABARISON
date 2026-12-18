<?php

namespace App\controllers;

use App\models\ReservationModel;
use App\Regle;
use App\Regle2;
use Flight;

class ReservationController
{

    private const DATE_PAR_DEFAUT = '2026-03-02';

    private ReservationModel $model;

    public function __construct()
    {
        $this->model = new ReservationModel();
    }

    public function accueil(): void
    {
        $this->afficher(null, 'succes', [], self::DATE_PAR_DEFAUT);
    }

    public function save(): void
    {
        $r = Flight::get('reservation');
        Flight::clear('reservation');

        $montantSaisi = trim((string) (Flight::request()->data->montant ?? ''));

        if ($montantSaisi !== '' && ctype_digit($montantSaisi)) {
            $montant = (int) $montantSaisi;
        } else {
            $montant = Regle2::calculerMontant(
                $this->model->prixMenu($r['menu']),
                $r['couverts'],
                $r['date_debut'],
                $r['date_fin'],
                $r['date_jour']
            );
        }

        $id = $this->model->inserer($r, $montant);
        $texte = number_format($montant, 0, '', ' ');
        $this->afficher("Réservation n°$id enregistrée pour {$r['client']} : $texte Ar à payer.", 'succes', [], $r['date_jour']);
    }

    public function annuler(string $id): void
    {
        $dateJour = trim((string) (Flight::request()->data->date_jour ?? self::DATE_PAR_DEFAUT));
        $numero = ctype_digit($id) ? (int) $id : 0; // "abc" => numéro inconnu

        $reservation = $this->model->trouver($numero);
        $erreur = Regle::annulation($reservation, $dateJour);

        if ($erreur !== null) {
            $this->afficher($erreur, 'erreur', [], $dateJour);
            exit;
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

    public function afficher(?string $message, string $type, array $saisie, string $dateJour): void
    {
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
