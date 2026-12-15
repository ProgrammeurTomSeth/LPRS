<?php

require_once 'SessionUtilisateur_ahmed.php';
require_once '../bdd/bdd.php';
require_once '../modele/Utilisateur_Malik.php';
require_once '../modele/evenement_anais.php';
require_once '../repository/UtilisateurRepository_malik.php';
require_once '../repository/EvenementRepository_ahmed.php';

// Il faut être connecté
if (!estConnecte()) {
    header('Location: ../../public/connexion/connexion.php');
    exit;
}

$idConnecte = $_SESSION['id_utilisateur'];
$roleConnecte = $_SESSION['role'];

$utilisateurRepository = new UtilisateurRepository_malik();

// Appel JavaScript (fetch) : renvoie en JSON les organisateurs trouvés
if (isset($_GET['recherche'])) {
    $utilisateurs = $utilisateurRepository->rechercherOrganisateurs($_GET['recherche'], $idConnecte);
    echo json_encode($utilisateurs);
    exit;
}

// Lecture des champs du formulaire
$typeEvenement = lireChamp('type_evenement');
$titre = lireChamp('titre');
$description = lireChamp('description');
$lieu = lireChamp('lieu');
$elementsRequis = lireChamp('elements_requis');
$nbPlaces = lireChamp('nb_places');
$dateEvenement = lireChamp('date_evenement');

// La date arrive du champ datetime-local au format "2026-12-05T18:00"
$dateValide = ($dateEvenement != null && strtotime($dateEvenement) != false);

// Vérification des champs
$erreur = "";
if (empty($typeEvenement) || empty($titre) || empty($description) || empty($lieu) || empty($dateEvenement)) {
    $erreur = "Veuillez remplir tous les champs obligatoires.";
} elseif (!$dateValide || strtotime($dateEvenement) <= time()) {
    $erreur = "La date de l'événement doit être dans le futur.";
} elseif ($nbPlaces != null && (int) $nbPlaces <= 0) {
    $erreur = "Le nombre de places doit être un nombre entier positif.";
} elseif (mb_strlen($typeEvenement) > 100 || mb_strlen($titre) > 200 || mb_strlen($lieu) > 255 || mb_strlen((string) $elementsRequis) > 255) {
    $erreur = "Un des champs est trop long.";
}

// En cas d'erreur : retour au formulaire avec le message
if ($erreur != "") {
    $_SESSION['evenement_erreur'] = $erreur;
    header('Location: ../../public/evenement/creation_evenement_Tom.php');
    exit;
}

// Liste des organisateurs (id => rôle), en commençant par le créateur
$organisateurs = array();
$organisateurs[$idConnecte] = $roleConnecte;

// Ajoute les co-organisateurs valides (pas de gestionnaire, compte validé)
if (isset($_POST['coorganisateurs'])) {
    foreach ($_POST['coorganisateurs'] as $idCoorganisateur) {
        $coorganisateur = $utilisateurRepository->getUtilisateurParId((int) $idCoorganisateur);
        if ($coorganisateur != null && $coorganisateur->getRole() != 'gestionnaire' && $coorganisateur->getStatutValidation() == 'valide') {
            $organisateurs[$coorganisateur->getIdUtilisateur()] = $coorganisateur->getRole();
        }
    }
}

// Y a-t-il un professeur parmi les organisateurs ?
$professeurPresent = false;
foreach ($organisateurs as $id => $role) {
    if ($role == 'professeur') {
        $professeurPresent = true;
    }
}

// Cahier des charges : un professeur n'est obligatoire que si l'auteur est un étudiant
if ($roleConnecte == 'etudiant' && $professeurPresent == false) {
    $_SESSION['evenement_erreur'] = "Vous devez ajouter au moins un professeur parmi les organisateurs.";
    header('Location: ../../public/evenement/creation_evenement_Tom.php');
    exit;
}

// Un événement créé par le gestionnaire est publié tout de suite (c'est lui qui valide),
// les autres attendent la validation
if ($roleConnecte == 'gestionnaire') {
    $statut = 'publie';
} else {
    $statut = 'en_attente';
}

// Construction puis enregistrement de l'événement
$evenement = new evenement_anais();
$evenement->setTypeEvenement($typeEvenement);
$evenement->setTitre($titre);
$evenement->setDescription($description);
$evenement->setLieu($lieu);
$evenement->setElementsRequis($elementsRequis);
$evenement->setNbPlaces($nbPlaces);
$evenement->setDateEvenement(date('Y-m-d H:i:s', strtotime($dateEvenement)));
$evenement->setStatut($statut);

$evenementRepository = new EvenementRepository_ahmed();
$idEvenement = $evenementRepository->ajouterEvenement($evenement);

// Si c'est un étudiant qui crée l'événement, les professeurs ajoutés doivent d'abord accepter :
// leur participation est mise "en_attente". Les autres organisateurs sont acceptés directement.
foreach ($organisateurs as $id => $role) {
    if ($roleConnecte == 'etudiant' && $role == 'professeur' && $id != $idConnecte) {
        $evenementRepository->ajouterOrganisateur($idEvenement, $id, 'en_attente');
    } else {
        $evenementRepository->ajouterOrganisateur($idEvenement, $id, 'acceptee');
    }
}

// Le gestionnaire revient sur la page d'administration des événements
if ($roleConnecte == 'gestionnaire') {
    $_SESSION['admin_message'] = "L'événement a été créé et publié.";
    header('Location: ../../public/Page_Admin/page_admin_Evenement.php');
    exit;
}

// Message affiché sur le profil selon le rôle
if ($roleConnecte == 'etudiant') {
    $_SESSION['message_profil'] = "L'événement a été créé. Le professeur doit d'abord accepter d'y participer, puis un gestionnaire le validera.";
} else {
    $_SESSION['message_profil'] = "L'événement a été créé. Il sera publié après validation par un gestionnaire.";
}

header('Location: ../../public/profil/profil_utilisateur.php');
exit;
