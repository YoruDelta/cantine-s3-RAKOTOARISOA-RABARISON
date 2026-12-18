# NOTES du binôme

## Le binôme

|            | Nom et prénom                                | Numéro d'étudiant | Identifiant GitHub ou GitLab |
| ---------- | -------------------------------------------- | ----------------- | ---------------------------- |
| Étudiant A | RAKOTOARISOA Finoana Michel Antonio Frederic | ETU004788         | Antonio RAKOTOARISOA         |
| Étudiant B | RABARISON Iary-Ntsu Cristah                  | ETU005011         | Cristah Rabarison            |

Adresse du dépôt public : https://github.com/YoruDelta/cantine-s3-RAKOTOARISOA-RABARISON

---

## Aide-mémoire

### Flight : lire un formulaire et réafficher la page

```php
Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();   // tableau : nom du champ => valeur
    $client = $donnees['client'] ?? '';              // '' si le champ est absent

    // ... contrôles, enregistrement ...

    Flight::render('accueil', [
        // mêmes clés que dans la route GET / : reservations, menus, message, type, saisie, dateJour
    ]);
});

Flight::route('POST /annuler/@id', function (string $id) {
    // $id vient de l'adresse : /annuler/6 donne '6'
});
```

### PDO : requête préparée

```php
$pdo = Database::connexion();

$stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
$stmt->execute([':code' => $menu]);
$prix = $stmt->fetchColumn();        // false si aucune ligne

$stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
$stmt->execute([':id' => $id]);
$ligne = $stmt->fetch();             // tableau, ou false si aucune ligne
```

- `INSERT` et `UPDATE` : même principe, avec `execute([...])`. `$pdo->lastInsertId()` donne le numéro créé.
- `SUM(colonne)` additionne, `COALESCE(SUM(colonne), 0)` donne 0 quand il n'y a aucune ligne.
- Les dates `AAAA-MM-JJ` se comparent comme du texte : `'2026-03-10' <= '2026-03-12'` est vrai, en PHP comme en SQL.

### Dates en PHP

```php
// Écart en jours entre deux dates (négatif si la seconde est avant la première)
$a = new DateTime('2026-03-02');
$b = new DateTime('2026-03-10');
$ecart = (int) $a->diff($b)->format('%r%a');      // 8

// Vérifier qu'une date existe vraiment
$d = DateTime::createFromFormat('!Y-m-d', $texte);
$valide = $d !== false && $d->format('Y-m-d') === $texte;   // 2026-02-30 : faux

// Passer au jour suivant
$jour = new DateTime('2026-03-10');
$jour->modify('+1 day');                           // 2026-03-11
```

### Argent : entiers seulement

```php
$dixPourCent = intdiv($montant * 10, 100);   // division entière : pas de virgule
```

Pour l'arrondi à la centaine supérieure, les résultats à obtenir sont : 4 950 → 5 000, 5 000 → 5 000, 5 001 → 5 100.
Cherchez une méthode avec `intdiv` ou avec `%` (le reste de la division), puis vérifiez-la sur ces trois valeurs.

---

## Nos décisions

(Écrivez ici les choix du binôme : où se trouve chaque règle, pourquoi, les difficultés.)

---

## Réponses aux questions de réflexion

### Niveau 1

1. Parce que les contrôles du navigateur peuvent être contournés. Le serveur doit donc vérifier les données.
2. Pour ne compter que les réservations confirmées. Les réservations annulées ne bloquent plus les places.
3. Pour vérifier les règles dans un ordre précis. Dès qu'une règle échoue, on affiche son erreur et on arrête les vérifications.

### Niveau 2

1. Les nombres à virgule sont stockés en binaire de façon approchée (`0.1 + 0.2 == 0.3` donne `false` en PHP), alors que les entiers en Ariary donnent des calculs exacts.
2. On garde le montant d'origine, la date d'annulation et le remboursement, que la suppression de la ligne ferait perdre.
3. Le résultat ne dépend plus du jour d'exécution, et on peut tester n'importe quelle situationsans attendre.