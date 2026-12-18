    public function annuler(string $id): void {
        $dateJour = trim((string) (Flight::request()->data->date_jour ?? self::DATE_PAR_DEFAUT));
        $numero = ctype_digit($id) ? (int) $id : 0; 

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