<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Controller.php';

use App\Database;

Flight::set('flight.views.path', __DIR__ . '/../views');

// Affiche la page d'accueil avec la liste à jour et un message éventuel.
function rendreAccueil(PDO $pdo, ?string $message, string $type, array $saisie, string $dateJour): void
{
    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $message,    // texte affiché en haut de page
        'type' => $type,          // 'succes' ou 'erreur'
        'saisie' => $saisie,      // valeurs à remettre dans le formulaire
        'dateJour' => $dateJour,
    ]);
}

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    rendreAccueil(Database::connexion(), null, 'succes', [], '2026-03-02');
});

// T1 + T2 + T3 : lecture du formulaire, règles R1 à R4, enregistrement.
Flight::route('POST /reserver', function () {
    $pdo = Database::connexion();
    $donnees = Flight::request()->data->getData();

    $client = trim((string) ($donnees['client'] ?? ''));
    $couvertsTexte = trim((string) ($donnees['couverts'] ?? ''));
    $codeMenu = (string) ($donnees['menu'] ?? '');
    $dateDebut = (string) ($donnees['date_debut'] ?? '');
    $dateFin = (string) ($donnees['date_fin'] ?? '');
    $dateJour = (string) ($donnees['date_jour'] ?? '');

    // Un refus n'enregistre rien : il réaffiche la page avec le message d'erreur.
    $refuser = static function (string $message) use ($pdo, $donnees, $dateJour): void {
        rendreAccueil($pdo, $message, 'erreur', $donnees, $dateJour);
    };

    // ---- R1 : saisies correctes ----
    $longueur = mb_strlen($client, 'UTF-8');
    if ($longueur < 1 || $longueur > 40) {
        $refuser('R1 : le nom du client doit compter de 1 à 40 caractères.');
        return;
    }

    // Entier de 1 à 50 : refuse 0, 51, abc, 12,5
    if (preg_match('/^[0-9]{1,3}$/', $couvertsTexte) !== 1
        || (int) $couvertsTexte < 1
        || (int) $couvertsTexte > 50) {
        $refuser('R1 : le nombre de couverts par jour doit être un entier de 1 à 50.');
        return;
    }
    $couverts = (int) $couvertsTexte;

    $stmt = $pdo->prepare('SELECT code FROM menus WHERE code = :code');
    $stmt->execute([':code' => $codeMenu]);
    if ($stmt->fetch() === false) {
        $refuser("R1 : le menu choisi n'existe pas.");
        return;
    }

    // ---- R2 : dates correctes ----
    $jour = parseDateStricte($dateJour);
    $debut = parseDateStricte($dateDebut);
    $fin = parseDateStricte($dateFin);

    if ($jour === null) {
        $refuser('R2 : la date du jour doit être au format AAAA-MM-JJ et exister.');
        return;
    }
    if ($debut === null || $fin === null) {
        $refuser('R2 : les dates doivent être au format AAAA-MM-JJ et exister.');
        return;
    }
    if ($fin < $debut) {
        $refuser('R2 : la date de fin ne peut pas être avant la date de début.');
        return;
    }
    if ((int) $debut->diff($fin)->format('%a') + 1 > 5) {
        $refuser('R2 : la durée ne peut pas dépasser 5 jours (premier et dernier jour compris).');
        return;
    }

    // ---- R3 puis R4 (T3) ----
    $erreur = verifierRegleR3($dateJour, $dateDebut)
        ?? verifierDisponibilite($pdo, $couverts, $dateDebut, $dateFin);

    if ($erreur !== null) {
        $refuser($erreur);
        return;
    }

    // ---- Enregistrement (montant = 0 jusqu'au niveau 2) ----
    $stmt = $pdo->prepare("
        INSERT INTO reservations
            (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation, date_annulation, remboursement)
        VALUES
            (:client, :menu, :couverts, :date_debut, :date_fin, 0, 'confirmee', :date_reservation, NULL, 0)
    ");
    $stmt->execute([
        ':client' => $client,
        ':menu' => $codeMenu,
        ':couverts' => $couverts,
        ':date_debut' => $dateDebut,
        ':date_fin' => $dateFin,
        ':date_reservation' => $dateJour,
    ]);

    $numero = $pdo->lastInsertId();
    rendreAccueil($pdo, "Réservation n° $numero enregistrée pour $client.", 'succes', [], $dateJour);
});

// Les routes du niveau 2 (annulation) viendront ici, avant Flight::start().

Flight::start();
