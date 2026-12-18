# Journal IA : ETU<numéro>

> Copiez ce fichier dans `journal/` sous le nom `journal-ia-ETU<numéro>.md`.
> L'IA est autorisée **à condition d'être déclarée ici**. Un usage non déclaré est sanctionné par une note négative.
> Aucun usage d'IA ? Écrivez « Aucun usage d'IA » dans la section ci-dessous et gardez le fichier.

- **Nom et prénom** : 
- **Numéro d'étudiant** : ETU

## Usages de l'IA

Une ligne par demande.

| N° | Date | Outil | Demande (résumé) | Réponse : gardée, modifiée ou rejetée (pourquoi) | Vérification faite | Hash du commit |
|---|---|---|---|---|---|---|
| 1 | 18-12-2026 | Gemini | explique moi mon erreur | Modifie(Declaration de variable oublie(undefind il a dit)) | ajout des declarations des variable | Creation R3 et R4 |
| 2 | 18-12-2026 | Gemini | est ce que je peux refactoriser | modifie | tester | Creation R3 et R4 |

## Bilan personnel

- Une réponse de l'IA que j'ai trouvée fausse ou incomplète, et comment je l'ai vu :
    lorsqu'on Envoie un enorme bloc de code, il fini toujours par modifie ce qu'on ne lui a pas dit de modifie 
    J'ai envoyer mes questions petit a petit, et il le fait et explique assez bien

- Une partie de mon code que je sais expliquer sans l'aide de l'IA :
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


