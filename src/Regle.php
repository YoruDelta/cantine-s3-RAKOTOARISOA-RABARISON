<?php

namespace App;

use DateTime;
use PDO;

class Regle
{
    public static function delaiPreparation(string $dateDebut, string $dateJour): ?string
    {
        $ecart = (int) (new DateTime($dateJour))->diff(new DateTime($dateDebut))->format('%r%a');

        if ($ecart < 2) {
            return 'R3 : le premier jour doit tomber au moins 2 jours après la date du jour.';
        }
        return null;
    }

    public static function disponibilite(PDO $pdo, string $dateDebut, string $dateFin, int $couverts): ?string
    {
        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(couverts), 0) FROM reservations
             WHERE statut = 'confirmee' AND date_debut <= :jour AND date_fin >= :jour"
        );

        $jour = new DateTime($dateDebut);
        while ($jour->format('Y-m-d') <= $dateFin) {
            $texte = $jour->format('Y-m-d');
            $stmt->execute([':jour' => $texte]);
            $dejaReserves = (int) $stmt->fetchColumn();

            if ($dejaReserves + $couverts > 120) {
                return "R4 : plus assez de places le $texte ($dejaReserves déjà réservés, maximum 120).";
            }
            $jour->modify('+1 day');
        }
        return null;
    }
}