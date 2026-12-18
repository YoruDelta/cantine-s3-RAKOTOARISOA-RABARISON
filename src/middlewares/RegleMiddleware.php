<?php

namespace App\middlewares;

use App\Database;
use App\Regle;
use DateTime;
use Flight;

class RegleMiddleware {

    private const dateParDef = '2026-03-02';
    private const dureemax = 5;

    public function before() {
        $donnees = Flight::request()->data;
        
        $saisie = [
            'client' => trim((string) ($donnees->client ?? '')),
            'menu' => (string) ($donnees->menu ?? ''),
            'couverts'   => trim((string) ($donnees->couverts ?? '')),
            'date_debut' => trim((string) ($donnees->date_debut ?? '')),
            'date_fin'   => trim((string) ($donnees->date_fin ?? '')),
            'date_jour'  => trim((string) ($donnees->date_jour ?? self::dateParDef)),
            ];
            
            $erreur = $this->verifierR1($saisie) ?? $this->verifierR2($saisie);

        if ($erreur === null) {
            $erreur = Regle::delaiPreparation($saisie['date_debut'], $saisie['date_jour']);  
        }

        if ($erreur === null) {
            $erreur = Regle::disponibilite(                                                   
                Database::connexion(),
                $saisie['date_debut'],
                $saisie['date_fin'],
                (int) $saisie['couverts']
            );
        }
            
        if ($erreur !== null) {
            $this->afficherErreur($erreur, $saisie);
            exit;
        }

        Flight::set('reservation', [
            'client'     => $saisie['client'],
            'menu'       => $saisie['menu'],
            'couverts'   => (int) $saisie['couverts'],
            'date_debut' => $saisie['date_debut'],
            'date_fin'   => $saisie['date_fin'],
            'date_jour'  => $saisie['date_jour'],
        ]);
    }

    private function verifierR1(array $saisie): ?string {
        $longueur = strlen($saisie['client']);
        if ($longueur < 1 || $longueur > 40) {
            return 'R1 : Le nom du Client doit etre entre 1 et 40 caractere';
        }

        $couverts = filter_var($saisie['couverts'], FILTER_VALIDATE_INT);
        if ($couverts === false || $couverts < 1 || $couverts > 50) {
            return 'R1 : Le nombre de couverts par jour doit etre un entier de 1 a 50.';
        }

        $stmt = Database::connexion()->prepare('SELECT 1 FROM menus WHERE code = ?');
        $stmt->execute([$saisie['menu']]);
        if ($stmt->fetchColumn() === false) {
            return " R1 : Menu introuvable";
        }

        return null;
    }

    private function verifierR2(array $saisie): ?string {
        $debut = $this->lireDate($saisie['date_debut']);
        $fin = $this->lireDate($saisie['date_fin']);

        if ($debut === null || $fin === null) {
            return 'R2 : Les dates doivent etre au format AAAA-MM-JJ et exister rellement.';
        }

        if ($fin < $debut) {
            return 'R2 : La date de fin ne peut pas etre avant la date de début.';
        }

        $duree = $debut->diff($fin)->days + 1;
        if ($duree > self::dureemax) {
            return 'R2 : La durese maximale est de ' . self::dureemax . ' jours.';
        }

        return null;
    }

    private function lireDate(string $texte): ?DateTime {
        $date = DateTime::createFromFormat('!Y-m-d', $texte);
        if ($date === false || $date->format('Y-m-d') !== $texte) {
            return null; 
        }
        return $date;
    }

    private function afficherErreur(string $message, array $saisie): void {
        $pdo = Database::connexion();

        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus'=> $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => $message,
            'type'     => 'erreur',
            'saisie'   => $saisie,
            'dateJour' => $saisie['date_jour'],
        ]);
        Flight::stop();
    }
}