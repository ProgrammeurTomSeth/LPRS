
<?php

session_start();

require_once '../../src/bdd/bdd.php';
require_once '../../src/modele/Entreprise_Tom.php';
require_once '../../src/repository/EntrepriseRepository_Tom.php';

$message = '';

// Vérifier que l'utilisateur est connecté
if (!isset($_SESSION['id_utilisateur'])) {
    header("Location: ../connexion/connexion.php");
    exit;
}

try {

    // Récupérer la connexion à la BDD
    $bdd = new Bdd();
    $connexion = $bdd->getConnexionBdd();

    // Vérifier le rôle et le statut de validation
    $requete = $connexion->prepare("
        SELECT role, statut_validation
        FROM utilisateur
        WHERE id_utilisateur = :id
    ");

    $requete->execute([
            'id' => $_SESSION['id_utilisateur']
    ]);

    $utilisateur = $requete->fetch(PDO::FETCH_ASSOC);

    // Vérifier que l'utilisateur existe
    if (!$utilisateur) {
        session_destroy();
        header("Location: ../connexion/connexion.php");
        exit;
    }

    // Seuls les alumni et partenaires validés sont autorisés
    if (
            !in_array($utilisateur['role'], ['alumni', 'partenaire', 'gestionnaire'], true)
            || (
                    $utilisateur['role'] !== 'gestionnaire'
                    && $utilisateur['statut_validation'] !== 'valide'
            )
    ) {
        header("Location: ../profil/profil_utilisateur.php");
        exit;
    }

} catch (PDOException $e) {

    error_log($e->getMessage());
    $message = "Une erreur est survenue lors de la vérification de votre compte.";
}


// TRAITEMENT DU FORMULAIRE
if (
        $_SERVER['REQUEST_METHOD'] === 'POST'
        && empty($message)
) {

    $nom = trim($_POST['nom'] ?? '');
    $activite = trim($_POST['activite'] ?? '');
    $adresse = trim($_POST['adresse'] ?? '');
    $siteWeb = trim($_POST['siteWeb'] ?? '');

    // Vérifier les champs
    if (
            empty($nom)
            || empty($activite)
            || empty($adresse)
            || empty($siteWeb)
    ) {

        $message = "Veuillez remplir tous les champs.";

    } elseif (!filter_var($siteWeb, FILTER_VALIDATE_URL)) {

        $message = "Veuillez saisir une adresse de site web valide.";

    } else {

        try {

            $repository = new EntrepriseRepository_Tom();

            $resultat = $repository->ajouterEntreprise(
                    $nom,
                    $activite,
                    $adresse,
                    $siteWeb
            );

            if ($resultat === true) {

                // Redirection après ajout réussi
                header("Location: ../profil/profil_utilisateur.php");
                exit;

            } else {

                $message = "Ce site web est déjà utilisé par une entreprise.";

            }

        } catch (PDOException $e) {

            error_log($e->getMessage());
            $message = "Erreur lors de l'enregistrement de l'entreprise.";

        }
    }
}

?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Ajouter une entreprise — Lycée Robert Schuman</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="ajout_entreprise.css">
</head>

<body>

<?php $pageActive = 'entreprises'; ?>
<?php require_once '../commun/entete.php'; ?>

<main id="main">

    <section class="page-hero">
        <div class="hero-overlay"></div>

        <div class="container hero-content">
            <p class="breadcrumb">
                <a href="../page_acceuille/page_accueil.php">Accueil</a>
                /
                <a href="page_entreprise.php">Entreprises</a>
                / Ajouter une entreprise
            </p>

            <h1>Ajouter une entreprise</h1>

            <p>Renseignez les informations de l'entreprise pour créer sa fiche.</p>
        </div>
    </section>

    <section class="section ajout-entreprise-section">

        <div class="container">

            <div class="ajout-entreprise-introduction">
                <h2>Informations sur l'entreprise</h2>
                <p>
                    Tous les champs sont obligatoires. Le site web sert d'identifiant :
                    une même entreprise ne peut être créée qu'une seule fois.
                </p>
            </div>

            <?php if (!empty($message)): ?>
                <div class="form-status form-status--error" role="alert">
                    <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="formEntreprise" class="ajout-entreprise-card">

                <div class="form-group">
                    <label for="nom">Nom de l'entreprise</label>
                    <input
                            type="text"
                            id="nom"
                            name="nom"
                            required
                            value="<?= htmlspecialchars($_POST['nom'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    >
                </div>

                <div class="form-group">
                    <label for="activite">Activité</label>
                    <input
                            type="text"
                            id="activite"
                            name="activite"
                            required
                            value="<?= htmlspecialchars($_POST['activite'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    >
                </div>

                <div class="form-group">
                    <label for="adresse">Adresse</label>
                    <input
                            type="text"
                            id="adresse"
                            name="adresse"
                            required
                            value="<?= htmlspecialchars($_POST['adresse'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    >
                </div>

                <div class="form-group">
                    <label for="siteWeb">Site web</label>
                    <input
                            type="url"
                            id="siteWeb"
                            name="siteWeb"
                            placeholder="https://www.exemple.fr"
                            required
                            value="<?= htmlspecialchars($_POST['siteWeb'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    >
                </div>

                <div class="form-actions">
                    <a href="page_entreprise.php" class="btn btn-outline">Annuler</a>
                    <button type="submit" class="btn btn-primary">Ajouter l'entreprise</button>
                </div>

            </form>
        </div>
    </section>
</main>

<?php require_once '../commun/pied_de_page.php'; ?>
<script src="creation_entreprise.js"></script>

</body>
</html>
