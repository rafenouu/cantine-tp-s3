<?php

declare(strict_types=1);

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

    // 5. Si toutes les vérifications sont correctes
    if ($message === null) {

        $message = "R1 : Toutes les saisies sont correctes.";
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
            'couverts' => $couverts
        ],

        'dateJour' => $_POST['date_jour'] ?? '2026-03-02'

    ]);

});

Flight::start();
