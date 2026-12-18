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

    $client = trim($_POST['client'] ?? '');
    $menu = $_POST['menu'] ?? '';
    $couverts = $_POST['couverts'] ?? '';
    $dateDebut = trim($_POST['date_debut'] ?? '');
    $dateFin = trim($_POST['date_fin'] ?? '');
    $dateJour = trim($_POST['date_jour'] ?? '2026-03-02');

    Flight::render('accueil', [

        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => null,        // texte affiché en haut de page
        'type' => 'succes',       // 'succes' ou 'erreur'
        'saisie' => [
            'client' => $client,
            'menu' => $menu,
            'couverts' => $couverts,
            'date_debut' => $dateDebut,
            'date_fin' => $dateFin,
        ],

        'dateJour' => $dateJour,
    ]);
});

// Vos routes sont à ajouter ici, avant Flight::start() (voir ENONCE.md).
// Récupération des champs


function longueurTexte(string $texte): int
{
    return preg_match_all('/./us', $texte);
}

function ecartJours(string $dateA, string $dateB): int
{
    [$a1, $m1, $j1] = array_map('intval', explode('-', $dateA));
    [$a2, $m2, $j2] = array_map('intval', explode('-', $dateB));

    return gregoriantojd($m2, $j2, $a2) - gregoriantojd($m1, $j1, $a1);
}

function couvertsDejaReserves(PDO $pdo, string $jour): int
{
    $requete = $pdo->prepare(
        "SELECT COALESCE(SUM(couverts), 0)
         FROM reservations
         WHERE statut = 'confirmee'
           AND date_debut <= :jour
           AND date_fin >= :jour"
    );
    $requete->execute(['jour' => $jour]);

    return (int) $requete->fetchColumn();
}

Flight::route('POST /reserver', function () {

    $pdo = Database::connexion();



    // 1. Lecture des champs du formulaire
    $client = trim($_POST['client'] ?? '');
    $menu = $_POST['menu'] ?? '';
    $couverts = $_POST['couverts'] ?? '';
    $dateJour = trim($_POST['date_jour'] ?? '2026-03-02');
    $dateDebut = trim($_POST['date_debut'] ?? '');
    $dateFin = trim($_POST['date_fin'] ?? '');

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

    // R3 : Delai de preparation (au moins 2 jours après date_jour)
    if ($message === null && ecartJours($dateJour, $dateDebut) < 2) {
        $message = "R3 : Le premier jour doit être au moins 2 jours après la date du jour.";
    }

    // R4 : Disponibilite (max 120 couverts par jour)
    if ($message === null) {
        $nbCouverts = (int) $couverts;
        $jdDebut = gregoriantojd(
            (int) substr($dateDebut, 5, 2),
            (int) substr($dateDebut, 8, 2),
            (int) substr($dateDebut, 0, 4)
        );
        $jdFin = gregoriantojd(
            (int) substr($dateFin, 5, 2),
            (int) substr($dateFin, 8, 2),
            (int) substr($dateFin, 0, 4)
        );

        for ($jd = $jdDebut; $jd <= $jdFin; $jd++) {
            [$mois, $jour, $annee] = explode('/', jdtogregorian($jd));
            $jourIso = sprintf('%04d-%02d-%02d', (int) $annee, (int) $mois, (int) $jour);

            $deja = couvertsDejaReserves($pdo, $jourIso);
            if ($deja + $nbCouverts > 120) {
                $restants = 120 - $deja;
                $message = "R4 : Capacité dépassée le {$jourIso} (places restantes : {$restants}).";
                break;
            }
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
            'couverts' => $couverts,
            'date_debut' => $dateDebut,
            'date_fin' => $dateFin
        ],

        'dateJour' => $_POST['date_jour'] ?? '2026-03-02'

    ]);
});

Flight::start();
