<?php

namespace App\models;

use App\Database;
use PDO;

class ReservationModel
{

    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::connexion();
    }

    public function toutes(): array
    {
        return $this->pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll();
    }

    public function menus(): array
    {
        return $this->pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll();
    }

    public function inserer(array $r, int $montant): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO reservations
            (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
        VALUES  
            (:client, :menu, :couverts, :date_debut, :date_fin, :montant, 'confirmee', :date_reservation)"
        );
        $stmt->execute([
            ':client'           => $r['client'],
            ':menu'             => $r['menu'],
            ':couverts'         => $r['couverts'],
            ':date_debut'       => $r['date_debut'],
            ':date_fin'         => $r['date_fin'],
            ':montant'          => $montant,
            ':date_reservation' => $r['date_jour'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function trouver(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM reservations WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->fetch() ?: null;
    }

    public function annuler(int $id, string $dateJour, int $remboursement): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE reservations
             SET statut = 'annulee', date_annulation = :date_jour, remboursement = :remboursement
             WHERE id = :id"
        );
        $stmt->execute([
            ':date_jour' => $dateJour,
            ':remboursement' => $remboursement,
            ':id' => $id,
        ]);
    }
    public function prixMenu(string $code): int
    {
        $stmt = $this->pdo->prepare('SELECT prix FROM menus WHERE code = :code');
        $stmt->execute([':code' => $code]);
        return (int) $stmt->fetchColumn();
    }
}
