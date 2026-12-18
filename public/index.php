<?php

declare(strict_types=1);

require __DIR__ . '/../src/Controller.php';
require __DIR__ . '/../vendor/autoload.php';

use App\Database;

Flight::set('flight.views.path', __DIR__ . '/../views');

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => null,        // texte affiché en haut de page
        'type' => 'succes',       // 'succes' ou 'erreur'
        'saisie' => [],           // valeurs à remettre dans le formulaire
        'dateJour' => '2026-03-02',
    ]);
});

Flight::route('POST /reserver', function () {
    $pdo = Database::connexion();

    $donnees = Flight::request()->data->getData();

    $client = $donnees['client'] ?? '';
    $couverts = (int) ($donnees['couverts'] ?? 0);
    $codeMenu = $donnees['menu'] ?? '';

    $stmt = $pdo->prepare('SELECT * FROM menus WHERE code = :code');
    $stmt->execute([':code' => $codeMenu]);
    $ligne = $stmt->fetch();

    $messageErreur = '';

    // Vérification du nom du client
    if (strlen($client) < 1 || strlen($client) > 40) {
        $messageErreur = 'Le nom du client doit contenir entre 1 et 40 caractères.';
    }

    // Vérification du nombre de couverts
    elseif ($couverts < 1 || $couverts > 50) {
        $messageErreur = 'Le nombre de couverts doit être compris entre 1 et 50.';
    }

    // Vérification de l'existence du menu
    elseif (!$ligne) {
        $messageErreur = 'Le menu sélectionné n\'existe pas.';
    }

    // Verification du format de date, si la date debut est avant la date fin et si l ecart des 2 dates est inferieur ou egal a 5

    $dateDebut = $donnees['date_debut'] ?? '';
    $dateFin = $donnees['date_fin'] ?? '';

    $d1 = DateTime::createFromFormat('!Y-m-d', $dateDebut);
    $d2 = DateTime::createFromFormat('!Y-m-d', $dateFin);

    $valideDebut = $d1 !== false && $d1->format('Y-m-d') === $dateDebut;
    $valideFin = $d2 !== false && $d2->format('Y-m-d') === $dateFin;

    if (!$valideDebut || !$valideFin) {
        $messageErreur = 'Les dates doivent être au format AAAA-MM-JJ et être valides.';
    }

    elseif ($d1 > $d2) {
        $messageErreur = 'La date de début doit être avant la date de fin.';
    }

    elseif ((int) $d1->diff($d2)->format('%a') + 1 > 5) {
        $messageErreur = 'R2 : La durée ne doit pas dépasser 5 jours.';
    }  

    if ($messageErreur !== '') {
        Flight::render('accueil', [
            'reservations' => [],
            'menus' => [],
            'message' => $messageErreur,
            'type' => 'erreur',
            'saisie' => $donnees,
            'dateJour' => date('Y-m-d')
        ]);


    } else {

    $stmt = $pdo->prepare("
        INSERT INTO reservations (
            client, menu, couverts, statut,
            date_debut, date_fin, montant,
            date_reservation, date_annulation, remboursement
        )
        VALUES (
            :client, :menu, :couverts, :status,
            :date_debut, :date_fin, :montant,
            :date_reservation, :date_annulation, :remboursement
        )
    ");

    $stmt->execute([
        ':client' => $client,
        ':menu' => $codeMenu,
        ':couverts' => $couverts,
        ':status' => 'confirmee',
        ':date_debut' => $dateDebut,
        ':date_fin' => $dateFin,
        ':montant' => 0,
        ':date_reservation' => $dateJour,
        ':date_annulation' => null,
        ':remboursement' => 0
    ]);

    $idReservation = $pdo->lastInsertId();

    Flight::redirect('/');
    }
});


// Vos routes sont à ajouter ici, avant Flight::start() (voir ENONCE.md).

Flight::start();
