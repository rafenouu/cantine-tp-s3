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
| 1 |2026/18/12 |comment creer un route d'insertion | ChatGpt||modifiee | | |R1/R2 |
| 2 |2026/18/12| |ChatGpt | |explication du code et demamde pourquoi il ne marche pas |gardee| | |R8 |

## Bilan personnel

- Une réponse de l'IA que j'ai trouvée fausse ou incomplète, et comment je l'ai vu :


- Une partie de mon code que je sais expliquer sans l'aide de l'IA :



    $client = trim($_POST['client'] ?? '');
    $menu = $_POST['menu'] ?? '';
    $couverts = $_POST['couverts'] ?? '';
    $dateJour = trim($_POST['date_jour'] ?? '2026-03-02');
    $dateDebut = trim($_POST['date_debut'] ?? '');
    $dateFin = trim($_POST['date_fin'] ?? '');

    $message = null;
    $type = 'erreur';

 
    if (
        $client === ''
        || longueurTexte($client) > 40
    ) {

        $message = "R1 : Le nom doit contenir entre 1 et 40 caractères.";
    }

    
    elseif (
        !preg_match('/^[0-9]+$/D', $couverts)
        || (int) $couverts < 1
        || (int) $couverts > 50
    ) {

        $message = "R1 : Le nombre de couverts doit être un entier entre 1 et 50.";
    }