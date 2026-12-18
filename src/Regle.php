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

        /** R8 : refuse l'annulation (numéro inconnu, déjà annulée, déjà commencée) ou renvoie null. */
    public static function annulation(?array $reservation, string $dateJour): ?string
    {
        $jour = DateTime::createFromFormat('!Y-m-d', $dateJour);
        if ($jour === false || $jour->format('Y-m-d') !== $dateJour) {
            return 'R8 : la date du jour doit être au format AAAA-MM-JJ et exister réellement.';
        }
        if ($reservation === null) {
            return 'R8 : réservation inconnue.';
        }
        if ($reservation['statut'] === 'annulee') {
            return 'R8 : cette réservation est déjà annulée.';
        }
        if (self::ecartJours($dateJour, $reservation['date_debut']) < 0) {
            return 'R8 : la réservation a déjà commencé, elle ne peut plus être annulée.';
        }
        return null;
    }

    public static function remboursement(array $reservation, string $dateJour): int
    {
        $ecart = self::ecartJours($dateJour, $reservation['date_debut']);

        $pourcentage = match (true) {
            $ecart >= 7 => 100,
            $ecart >= 3 => 50,
            default     => 0,
        };

        return intdiv((int) $reservation['montant'] * $pourcentage, 100);
    }

    private static function ecartJours(string $dateJour, string $dateDebut): int
    {
        return (int) (new DateTime($dateJour))->diff(new DateTime($dateDebut))->format('%r%a');
    }
}