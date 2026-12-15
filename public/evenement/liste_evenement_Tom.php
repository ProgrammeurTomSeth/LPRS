<?php

require_once '../../src/traitement/SessionUtilisateur_ahmed.php';
require_once '../../src/bdd/bdd.php';
require_once '../../src/repository/EvenementRepository_ahmed.php';

// Raccourci de htmlspecialchars (accepte aussi null)
function h($valeur){
    return htmlspecialchars((string) ($valeur ?? ''), ENT_QUOTES, 'UTF-8');
}

// Message affiché selon le code ?resultat= renvoyé par le traitement
$messages = array(
        'succes' => 'Votre inscription a bien été enregistrée.',
        'connexion' => 'Vous devez être connecté pour vous inscrire.',
        'deja_inscrit' => 'Vous êtes déjà inscrit à cet événement.',
        'complet' => 'Cet événement est complet.',
        'indisponible' => 'Cet événement est indisponible.',
        'gestionnaire' => 'Les gestionnaires ne peuvent pas s\'inscrire à un événement.',
        'erreur' => 'Une erreur est survenue. Veuillez réessayer.'
);

$message = '';
$resultat = '';

if (isset($_GET['resultat']) && isset($messages[$_GET['resultat']])) {
    $resultat = $_GET['resultat'];
    $message = $messages[$resultat];
}

// Événements publiés à afficher
$evenementRepository = new EvenementRepository_ahmed();
$evenements = $evenementRepository->getEvenementsPublies();

// Lien du menu à mettre en avant
$pageActive = 'evenements';

?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Liste des événements — Lycée Robert Schuman</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../style.css?v=<?php echo filemtime(__DIR__ . '/../style.css'); ?>">
    <link rel="stylesheet" href="liste_evenement_Tom.css">
</head>

<body>
<a class="skip-link" href="#main">Aller au contenu principal</a>
<?php require_once '../commun/entete.php'; ?>

<main id="main" class="evenements-page">

    <section class="page-hero">
        <div class="hero-overlay"></div>
        <div class="container hero-content">
            <p class="breadcrumb">
                <a href="../page_acceuille/page_accueil.php">Accueil</a> / Événements
            </p>
            <h1>Les événements</h1>
            <p>
                Découvrez les événements proposés par le lycée et inscrivez-vous
                aux activités qui vous intéressent.
            </p>
        </div>
    </section>

    <section class="section evenements-section">
        <div class="container">
            <h2 class="evenements-titre-section">
                Événements disponibles
            </h2>
            <p class="evenements-description">
                Retrouvez les événements publiés et consultez leurs informations pratiques.
            </p>
            <!-- Résultat de l'inscription -->
            <?php if ($message !== ''): ?>
                <div class="form-status <?= $resultat === 'succes' ? '' : 'form-status--error' ?>" role="<?= $resultat === 'succes' ? 'status' : 'alert' ?>">
                    <?= h($message) ?>
                </div>
            <?php endif; ?>
            <?php if (empty($evenements)): ?>
                <div class="evenements-vide">
                    <h3>Aucun événement disponible</h3>
                    <p>
                        Il n'y a actuellement aucun événement publié.
                        Revenez consulter cette page ultérieurement.
                    </p>
                </div>
            <?php else: ?>
                <div class="evenements-grille">
                    <?php foreach ($evenements as $evenement): ?>
                        <?php
                        // Calcul des places restantes, de l'état (terminé, complet) et de l'inscription de l'utilisateur
                        $nombreInscrits = (int) ($evenement['nombre_inscrits'] ?? 0);
                        $nombrePlaces = (isset($evenement['nb_places']) && $evenement['nb_places'] !== '') ? (int) $evenement['nb_places'] : null;
                        $placesRestantes = $nombrePlaces !== null
                                ? max(0, $nombrePlaces - $nombreInscrits)
                                : null;
                        $complet = $placesRestantes !== null && $placesRestantes <= 0;
                        $timestamp = !empty($evenement['date_evenement'])
                                ? strtotime($evenement['date_evenement'])
                                : false;
                        $termine = $timestamp !== false && $timestamp < time();
                        $dejaInscrit = false;
                        if (estConnecte()) {
                            $dejaInscrit = $evenementRepository->estInscrit($evenement['id_evenement'], $_SESSION['id_utilisateur']);
                        }
                        ?>

                        <article class="evenement-carte">
                            <span class="evenement-carte__type">
                                <?= h($evenement['type_evenement']) ?>
                            </span>
                            <h3>
                                <?= h($evenement['titre']) ?>
                            </h3>
                            <p class="evenement-carte__description">
                                <?= nl2br(h($evenement['description'])) ?>
                            </p>
                            <dl class="evenement-infos">
                                <div class="evenement-info">
                                    <dt>Lieu</dt>
                                    <dd>
                                        <?= h(!empty($evenement['lieu']) ? $evenement['lieu'] : 'Non renseigné') ?>
                                    </dd>
                                </div>

                                <div class="evenement-info">
                                    <dt>Date</dt>
                                    <dd>
                                        <?php if ($timestamp !== false): ?>
                                            <?= h(date('d/m/Y à H\hi', $timestamp)) ?>
                                        <?php else: ?>
                                            Non renseignée
                                        <?php endif; ?>
                                    </dd>
                                </div>

                                <?php if (!empty($evenement['elements_requis'])): ?>
                                    <div class="evenement-info">
                                        <dt>Éléments requis</dt>
                                        <dd>
                                            <?= nl2br(h($evenement['elements_requis'])) ?>
                                        </dd>
                                    </div>
                                <?php endif; ?>
                            </dl>

                            <div class="evenement-places">
                                <span class="evenement-places__libelle">
                                    Places disponibles
                                </span>
                                <span class="evenement-places__nombre <?= $complet ? 'evenement-places__nombre--complet' : '' ?>">
                                    <?php if ($nombrePlaces === null): ?>
                                        Non limitées
                                    <?php else: ?>
                                        <?= h($placesRestantes) ?> / <?= h($nombrePlaces) ?>
                                    <?php endif; ?>
                                </span>
                            </div>

                            <!-- Bouton d'inscription, ou la raison pour laquelle on ne peut pas s'inscrire -->
                            <div class="evenement-actions">
                                <?php if ($termine): ?>
                                    <span class="btn btn-outline" aria-disabled="true">
                                        Événement terminé
                                    </span>
                                <?php elseif ($dejaInscrit): ?>
                                    <span class="btn btn-outline" aria-disabled="true">
                                        Déjà inscrit
                                    </span>
                                <?php elseif ($complet): ?>
                                    <span class="btn btn-outline" aria-disabled="true">
                                        Événement complet
                                    </span>
                                <?php elseif (estConnecte() && $_SESSION['role'] === 'gestionnaire'): ?>
                                    <span class="btn btn-outline" aria-disabled="true">
                                        Inscription réservée aux participants
                                    </span>
                                <?php else: ?>
                                    <form method="POST" action="../../src/traitement/InscriptionEvenementTraitement_Tom.php">
                                        <input type="hidden" name="id_evenement" value="<?= h($evenement['id_evenement']) ?>">

                                        <button type="submit" class="btn btn-primary">
                                            S'inscrire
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
<script src="liste_evenement_Tom.js"></script>
</body>
</html>
