<?php

namespace App;

use DateTime;

class Regle2
{
    public static function calculerMontant(
        int $prixCouvert,
        int $couverts,
        string $dateDebut,
        string $dateFin,
        string $dateJour
    ): int {
        $jours = (new DateTime($dateDebut))->diff(new DateTime($dateFin))->days + 1;
        $ecart = (int) (new DateTime($dateJour))->diff(new DateTime($dateDebut))->format('%r%a');
        $repas = $couverts * $jours;

        $montant = $repas * $prixCouvert;
        if ($ecart >= 2 && $ecart <= 4) {
            $montant += intdiv($montant * 10, 100);
        }

        if ($repas >= 100) {
            $montant -= intdiv($montant * 10, 100);
        }

        return intdiv($montant + 99, 100) * 100;
    }
}