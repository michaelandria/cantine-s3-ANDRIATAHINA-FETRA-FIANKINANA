# NOTES du binôme

## Le binôme

| | Nom et prénom | Numéro d'étudiant | Identifiant GitHub ou GitLab |
|---|---|---|---|
| Étudiant A |ANDRIATAHINA Yotifahasoavana Ilo Fitia Michael | ETU005052 |michaelandria |
| Étudiant B |FETRA FIANKINANA Ericka | ETU004986 |Fetra Fiankinana |

Adresse du dépôt public : https://github.com/michaelandria/cantine-s3-ANDRIATAHINA-FETRA-FIANKINANA.git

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


---

## Réponses aux questions de réflexion

### Niveau 1

1. Parce que les controles du navigateur peuvent etre contournes. Il faut donc verifier les donnees cote serveur avec PHP.
2. Grace a la condition SQL WHERE statut = 'confirmee'. Sans elle, les reservations annulees seraient comptees et pourraient bloquer inutilement de nouvelles reservations.
3.Pour afficher une seule erreur claire et faciliter les tests. Exemple : si le nom est vide (R1) et la date incorrecte (R2), seul le message R1 s'affiche, car elle est verifiee en premier. 

### Niveau 2

1. Parce que les nombres a virgule peuvent donner des erreurs de calcul. Par exemple, en PHP, 0.1 + 0.2 == 0.3 retourne false. En utilisant des entiers, les calculs d'argent sont plus precis.
2. Pour garder l'historique des reservations. Si on supprime la ligne, on perd le nom du client et les informations sur le montant et le remboursement.
3. Pour pouvoir tester avec une date precise sans dependre de la date reelle du serveur. Cela permet aussi de refaire les memes tests et d'obtenir toujours les memes resultats.



