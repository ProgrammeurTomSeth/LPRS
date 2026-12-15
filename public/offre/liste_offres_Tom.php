<?php

require_once '../../src/traitement/SessionUtilisateur_ahmed.php';
require_once '../../src/bdd/bdd.php';
require_once '../../src/modele/Utilisateur_Malik.php';
require_once '../../src/repository/UtilisateurRepository_malik.php';
require_once '../../src/repository/OffreRepository_Tom.php';

// Raccourci de htmlspecialchars (accepte aussi null)
function h($valeur){
    return htmlspecialchars((string) ($valeur ?? ''), ENT_QUOTES, 'UTF-8');
}
// Message affiché selon le code ?resultat= renvoyé par le traitement
$messages = array(
        'succes' => 'Votre candidature a bien été enregistrée.',
        'connexion' => 'Vous devez être connecté pour postuler.',
        'profil' => 'Seuls les étudiants et les alumni peuvent postuler.',
        'profil_offre' => 'Cette offre ne correspond pas à votre profil.',
        'deja_postule' => 'Vous avez déjà postulé à cette offre.',
        'indisponible' => 'Cette offre n’est plus disponible.',
        'motivation' => 'Veuillez saisir votre motivation.',
        'erreur' => 'Une erreur est survenue. Veuillez réessayer.',
        'creation_succes' => 'Votre offre a bien été créée et publiée.'
);

$message = '';
$resultat = '';

if (isset($_GET['resultat']) && isset($messages[$_GET['resultat']])) {
    $resultat = $_GET['resultat'];
    $message = $messages[$resultat];
}

// Erreur laissée en session par la création d'offre
if (!empty($_SESSION['creation_offre_erreur'])) {
    $resultat = 'erreur';
    $message = $_SESSION['creation_offre_erreur'];
    unset($_SESSION['creation_offre_erreur']);
}

// Libellés affichés pour le type de contrat et le profil
$types = array(
        'stage' => 'Stage',
        'alternance' => 'Alternance',
        'cdd' => 'CDD',
        'cdi' => 'CDI'
);

$profils = array(
        'tous' => 'Étudiants et alumni',
        'etudiant' => 'Étudiants',
        'alumni' => 'Alumni'
);

// Rôle de l'utilisateur et droit de publier des offres
$roleUtilisateur = '';
$peutCreerOffre = false;

if (estConnecte()) {
    $utilisateurRepository = new UtilisateurRepository_malik();
    $utilisateur = $utilisateurRepository->getUtilisateurParId($_SESSION['id_utilisateur']);
    if ($utilisateur !== null) {
        $roleUtilisateur = $utilisateur->getRole();
        $peutCreerOffre = (($roleUtilisateur === 'partenaire' || $roleUtilisateur === 'alumni') && $utilisateur->getStatutValidation() === 'valide' && !empty($utilisateur->getIdEntreprise()));
    }
}

// Offres ouvertes à afficher
$offreRepository = new OffreRepository_Tom();
$offres = $offreRepository->getOffresOuvertes();

// Lien du menu à mettre en avant
$pageActive = 'offres';

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Offres d'emploi et de stage — Lycée Robert Schuman</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../style.css?v=<?php echo filemtime(__DIR__ . '/../style.css'); ?>">
    <link rel="stylesheet" href="liste_offres_Tom.css">
</head>
<body>
<a class="skip-link" href="#main">Aller au contenu principal</a>
<?php require_once '../commun/entete.php'; ?>

<main id="main">
    <section class="page-hero">
        <div class="hero-overlay"></div>
        <div class="container hero-content">
            <p class="breadcrumb">
                <a href="../page_acceuille/page_accueil.php">Accueil</a>
                / Offres
            </p>
            <h1>Offres d'emploi et de stage</h1>
            <p>Découvrez les opportunités proposées par les entreprises partenaires et postulez aux offres qui vous intéressent.</p>
        </div>
    </section>

    <section class="section offres-section">
        <div class="container">
            <h2>Les offres disponibles</h2>
            <p class="section-description">Retrouvez ici les offres actuellement ouvertes aux candidatures.</p>

            <!-- Bouton visible seulement pour un partenaire/alumni autorisé -->
            <?php if ($peutCreerOffre): ?>
                <div class="offres-actions">
                    <a href="mes_offres_Tom.php" class="btn btn-primary">
                        Gérer mes offres
                    </a>
                </div>
            <?php endif; ?>
            <!-- Résultat de la candidature ou de la création -->
            <?php if ($message !== ''): ?>
                <div class="message <?= in_array($resultat, ['succes', 'creation_succes'], true) ? 'message-succes' : 'message-erreur' ?>" role="<?= in_array($resultat, ['succes', 'creation_succes'], true) ? 'status' : 'alert' ?>">
                    <?= h($message) ?>
                </div>
            <?php endif; ?>
            <?php if (empty($offres)): ?>
                <div class="offres-vides">
                    <h3>Aucune offre disponible</h3>
                    <p>Il n'y a actuellement aucune offre ouverte. Revenez consulter cette page ultérieurement.</p>
                </div>
            <?php else: ?>
                <div class="offres-grille">
                    <?php foreach ($offres as $offre): ?>
                        <?php
                        // L'utilisateur peut-il postuler à cette offre ?
                        $idOffre = (int) $offre['id_offre'];
                        $bonRole = ($roleUtilisateur === 'etudiant' || $roleUtilisateur === 'alumni');
                        $profilCompatible = ($offre['profil_cible'] === 'tous' || $offre['profil_cible'] === $roleUtilisateur);
                        $peutPostuler = $bonRole && $profilCompatible;
                        $dejaPostule = false;
                        if (estConnecte()) {
                            $dejaPostule = $offreRepository->aDejaPostule($idOffre, $_SESSION['id_utilisateur']);
                        }
                        ?>
                        <article class="offre-carte">
                            <div class="offre-entete">
                                <span class="offre-type">
                                    <?= h($types[$offre['type']] ?? $offre['type']) ?>
                                </span>
                                <span class="offre-statut">
                                    Ouverte
                                </span>
                            </div>
                            <h3>
                                <?= h($offre['titre']) ?>
                            </h3>
                            <p class="offre-entreprise">
                                <?= h($offre['nom_entreprise'] ?? 'Entreprise non renseignée') ?>
                            </p>

                            <p class="offre-poste">
                                <strong>Poste :</strong>
                                <?= h(!empty($offre['poste']) ? $offre['poste'] : 'Non renseigné') ?>
                            </p>

                            <div class="offre-description">
                                <?= nl2br(h($offre['description'])) ?>
                            </div>
                            <?php if (!empty($offre['missions'])): ?>
                                <div class="offre-missions">
                                    <h4>Missions</h4>
                                    <p>
                                        <?= nl2br(h($offre['missions'])) ?>
                                    </p>
                                </div>
                            <?php endif; ?>
                            <div class="offre-informations">
                                <p>
                                    <strong>Profil recherché :</strong>
                                    <?= h($profils[$offre['profil_cible']] ?? $offre['profil_cible']) ?>
                                </p>
                                <p>
                                    <strong>Salaire :</strong>
                                    <?php if ($offre['salaire_fr'] !== null): ?>
                                        <?= h($offre['salaire_fr']) ?> €
                                    <?php else: ?>
                                        Non renseigné
                                    <?php endif; ?>
                                </p>
                                <p>
                                    <strong>Publication :</strong>
                                    <?= h($offre['date_fr']) ?>
                                </p>
                            </div>
                            <!-- Formulaire de candidature, ou la raison pour laquelle on ne peut pas postuler -->
                            <div class="offre-candidature">
                                <?php if ($dejaPostule): ?>
                                    <p class="deja-postule">Vous avez déjà postulé à cette offre.</p>
                                <?php elseif (!estConnecte()): ?>
                                    <p>Connectez-vous avec un compte étudiant ou alumni pour postuler.</p>
                                    <a class="bouton" href="../connexion/connexion.php">
                                        Se connecter
                                    </a>
                                <?php elseif (!$bonRole): ?>
                                    <p>La candidature est réservée aux étudiants et aux alumni.</p>
                                <?php elseif (!$peutPostuler): ?>
                                    <p>Cette offre ne correspond pas à votre profil.</p>
                                <?php else: ?>
                                    <form method="POST" action="../../src/traitement/ListeOffreTraitement_Tom.php" class="form-candidature">
                                        <input type="hidden" name="id_offre" value="<?= $idOffre ?>">
                                        <label for="motivation-<?= $idOffre ?>">
                                            Votre motivation
                                        </label>
                                        <textarea id="motivation-<?= $idOffre ?>" name="motivation" rows="4" maxlength="5000" required placeholder="Expliquez pourquoi cette offre vous intéresse..."></textarea>
                                        <button type="submit" class="bouton">
                                            Postuler
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</main>

<?php require_once '../commun/pied_de_page.php'; ?>

<script src="liste_offres_Tom.js"></script>
</body>
</html>