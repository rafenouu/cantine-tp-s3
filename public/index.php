<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;

Flight::set('flight.views.path', __DIR__ . '/../views');

function dateValide(string $date): bool
{
    $objet = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

    if ($objet === false) {
        return false;
    }

    $erreurs = DateTimeImmutable::getLastErrors();

    return $objet->format('Y-m-d') === $date
        && (
            $erreurs === false
            || (
                $erreurs['warning_count'] === 0
                && $erreurs['error_count'] === 0
            )
        );
}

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

// Vos routes sont à ajouter ici, avant Flight::start() (voir ENONCE.md).
// Récupération des champs


function longueurTexte(string $texte): int
{
    return preg_match_all('/./us', $texte);
}

Flight::route('POST /reserver', function () {

    $pdo = Database::connexion();

    // 1. Lecture des champs du formulaire
    $client = trim($_POST['client'] ?? '');
    $menu = $_POST['menu'] ?? '';
    $couverts = $_POST['couverts'] ?? '';
    $dateDebut = $_POST['date_debut'] ?? '';
$dateFin = $_POST['date_fin'] ?? '';

    $message = null;
    $type = 'erreur';

    // R1 : SAISIES CORRECTES

    // 2. Vérification du nom du client
    if (
        $client === ''
        || longueurTexte($client) > 40
    ) {

        $message = "R1 : Le nom doit contenir entre 1 et 40 caractères.";

    }

    // 3. Vérification du nombre de couverts
    elseif (
        !preg_match('/^[0-9]+$/D', $couverts)
        || (int) $couverts < 1
        || (int) $couverts > 50
    ) {

        $message = "R1 : Le nombre de couverts doit être un entier entre 1 et 50.";

    }

    // 4. Vérification de l'existence du menu
    else {

        $requete = $pdo->prepare(
            'SELECT COUNT(*) FROM menus WHERE code = :menu'
        );

        $requete->execute([
            'menu' => $menu
        ]);

        if ((int) $requete->fetchColumn() === 0) {

            $message = "R1 : Le menu sélectionné n'existe pas.";

        }

    }

    // R2 : DATES CORRECTES

if ($message === null) {

    if (
        !dateValide($dateDebut)
        || !dateValide($dateFin)
    ) {

        $message = "R2 : Les dates doivent être réelles et au format AAAA-MM-JJ.";

    } else {

        $debut = new DateTimeImmutable($dateDebut);
        $fin = new DateTimeImmutable($dateFin);

        if ($fin < $debut) {

            $message = "R2 : La date de fin ne peut pas être avant la date de début.";

        } else {

            $duree = $debut->diff($fin)->days + 1;

            if ($duree > 5) {

                $message = "R2 : La réservation ne peut pas dépasser 5 jours.";

            }

        }
    }
}


// Insertion si R1 et R2 sont correctes
if ($message === null) {

    $requete = $pdo->prepare(
        'INSERT INTO reservations
        (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
        VALUES
        (:client, :menu, :couverts, :date_debut, :date_fin, 0, :statut, :date_reservation)'
    );

    $requete->execute([
        'client' => $client,
        'menu' => $menu,
        'couverts' => (int) $couverts,
        'date_debut' => $dateDebut,
        'date_fin' => $dateFin,
        'statut' => 'confirmee',
        'date_reservation' => $_POST['date_jour'] ?? '2026-03-02'
    ]);

    $message = "Réservation enregistrée avec succès !";
    $type = 'succes';
}

    // 6. Réaffichage de la page
    Flight::render('accueil', [

        'reservations' => $pdo->query(
            'SELECT * FROM reservations ORDER BY date_debut, id'
        )->fetchAll(),

        'menus' => $pdo->query(
            'SELECT code, libelle, prix FROM menus ORDER BY prix'
        )->fetchAll(),

        'message' => $message,
        'type' => $type,

        'saisie' => [
            'client' => $client,
            'menu' => $menu,
            'couverts' => $couverts,
            'date_debut' => $dateDebut,
            'date_fin' => $dateFin
        ],

        'dateJour' => $_POST['date_jour'] ?? '2026-03-02'

    ]);

});



// R8 : ANNULATION AVEC REMBOURSEMENT

Flight::route('POST /annuler/@id', function ($id) {

    $pdo = Database::connexion();

    $dateJour = $_POST['date_jour'] ?? '';

    $message = null;
    $type = 'erreur';

    // 1. Vérifier si la réservation existe
    $requete = $pdo->prepare(
        'SELECT * FROM reservations WHERE id = :id'
    );

    $requete->execute([
        'id' => $id
    ]);

    $reservation = $requete->fetch();

    if (!$reservation) {

        $message = "R8 : Cette réservation n'existe pas.";

    }

    // 2. Vérifier si elle est déjà annulée
    elseif ($reservation['statut'] === 'annulee') {

        $message = "R8 : Cette réservation est déjà annulée.";

    }

    // 3. Vérifier la date du jour
    elseif (!dateValide($dateJour)) {

        $message = "R8 : La date du jour est invalide.";

    }

    else {

        // 4. Calculer l'écart entre les dates
        $dateDebut = new DateTimeImmutable($reservation['date_debut']);
        $dateActuelle = new DateTimeImmutable($dateJour);

        $ecart = (int) $dateActuelle->diff($dateDebut)->format('%r%a');

        if ($ecart < 0) {

            $message = "R8 : Annulation refusée, la réservation a déjà commencé.";

        } else {

            // 5. Déterminer le pourcentage de remboursement
            if ($ecart >= 7) {
                $pourcentage = 100;
            } elseif ($ecart >= 3) {
                $pourcentage = 50;
            } else {
                $pourcentage = 0;
            }

            // 6. Calculer le remboursement
            $remboursement = (int) $reservation['montant'] * $pourcentage / 100;

            // 7. Mettre à jour la réservation
            $requete = $pdo->prepare(
                "UPDATE reservations
                 SET statut = 'annulee',
                     date_annulation = :date_annulation,
                     remboursement = :remboursement
                 WHERE id = :id"
            );

            $requete->execute([
                'date_annulation' => $dateJour,
                'remboursement' => $remboursement,
                'id' => $id
            ]);

            $message = "R8 : Réservation annulée. Remboursement : "
                . number_format($remboursement, 0, '', ' ') . " Ar.";

            $type = 'succes';
        }
    }

    // 8. Réafficher la page
    Flight::render('accueil', [
        'reservations' => $pdo->query(
            'SELECT * FROM reservations ORDER BY date_debut, id'
        )->fetchAll(),

        'menus' => $pdo->query(
            'SELECT code, libelle, prix FROM menus ORDER BY prix'
        )->fetchAll(),

        'message' => $message,
        'type' => $type,
        'saisie' => [],
        'dateJour' => $dateJour
    ]);

});

Flight::start();
