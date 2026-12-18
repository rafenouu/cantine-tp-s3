<?php
declare(strict_types=1);
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);


require __DIR__ . '/../vendor/autoload.php';

use app\Database;

Flight::set('flight.views.path', __DIR__ . '/../views');

// Page d'accueil : formulaire de reservation et liste des reservations.
Flight::route('GET /', function () {

    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => null,
        'type' => 'succes',
        'saisie' => [],
        'dateJour' => '2026-03-02',
    ]);
});

// Vos routes sont à ajouter ici.

// Recuperation des champs
$client = trim($_POST['client'] ?? '');
$menu = $_POST['menu'] ?? '';
$couverts = $_POST['couverts'] ?? '';

$message = null;
$type = 'erreur';

// R1 : Saisies correctes

// Verification du nom
if ($client === '' || mb_strlen($client, 'UTF-8') > 40) {

    $message = "R1 : Le nom doit contenir entre 1 et 40 caractères.";

}

// Verification des couverts
elseif (
    !preg_match('/^[0-9]+$/D', $couverts)
    || (int) $couverts < 1
    || (int) $couverts > 50
) {

    $message = "R1 : Le nombre de couverts doit être entre 1 et 50.";

}

// Verification du menu
else {

    $requete = $pdo->prepare(
        'SELECT COUNT(*) FROM menus WHERE code = :menu'
    );

    $requete->execute(['menu' => $menu]);

    if ((int) $requete->fetchColumn() === 0) {

        $message = "R1 : Le menu selectionne n'existe pas.";

    }

}

Flight::start();
