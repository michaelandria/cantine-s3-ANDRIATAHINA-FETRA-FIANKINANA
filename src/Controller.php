<?php

declare(strict_types=1);

//fonction verifier la regle R4

function parseDateIso(string $date): ?DateTimeImmutable
{
    $date = trim($date);
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $date, new DateTimeZone('UTC'));
    $errors = DateTimeImmutable::getLastErrors();

    if ($dt === false) {
        return null;
    }

    if ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) {
        return null;
    }

    return $dt;
}


function calculerEcartJours(string $dateAujourdHui, string $dateCible): ?int
{
    $d0 = parseDateIso($dateAujourdHui);
    $d1 = parseDateIso($dateCible);

    if ($d0 === null || $d1 === null) {
        return null;
    }

    // %r inclut le signe '-' si $d1 est avant $d0, et %a donne le nombre total de jours.
    return (int) $d0->diff($d1)->format('%r%a');
}


function verifierRegleR3(string $dateAujourdHui, string $dateDebut): ?string
{
    $ecart = calculerEcartJours($dateAujourdHui, $dateDebut);

    if ($ecart === null || $ecart < 2) {
        return "R3 : le premier jour doit tomber au moins 2 jours apres du jour.";
    }

    return null;
}

// fonction verifie la regle numero R4

function verifierDisponibilite(PDO $pdo,int $couverts,string $dateDebut,string $dateFin): ?string 
    {

    // Parcourir chaque jour de la période
    $debut = new DateTimeImmutable($dateDebut);
    $fin = new DateTimeImmutable($dateFin);

    while ($debut <= $fin) {

        $jour = $debut->format('Y-m-d');

        // Calculer les couverts déjà réservés ce jour
        $sql = "
            SELECT COALESCE(SUM(couverts), 0)
            FROM reservations
            WHERE statut = 'confirmee'
            AND date_debut <= :jour
            AND date_fin >= :jour
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['jour' => $jour]);

        $couvertsReserves = (int) $stmt->fetchColumn();

        // Vérifier la limite de 120 couverts
        if ($couvertsReserves + $couverts > 120) {
            return "R4 : plus assez de place de $jour ($couvertsReserves deja reserve,120 maximum)";
        }

        // Passer au jour suivant
        $debut = $debut->modify('+1 day');
    }

    return true;
}

