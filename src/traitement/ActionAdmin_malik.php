<?php

// Traitement des boutons Ajouter / Enregistrer / Activer / Désactiver / Supprimer / Valider ou supprimer un événement de public/Page_Admin/page_admin.php et page_admin_Evenement.php

require_once 'SessionUtilisateur_ahmed.php';
require_once '../bdd/bdd.php';
require_once '../modele/Utilisateur_Malik.php';
require_once '../modele/evenement_anais.php';
require_once '../repository/UtilisateurRepository_malik.php';
require_once '../repository/EvenementRepository_ahmed.php';
require_once '../mail/Mailer_ahmed.php';

// Réservé aux gestionnaires
if (!estConnecte() || $_SESSION['role'] != 'gestionnaire') {
    header('Location: ../../public/connexion/connexion.php');
    exit;
}

// Lecture des champs du formulaire
$repository = new UtilisateurRepository_malik();
$action = lireChamp('action');
$id = (int) lireChamp('id_utilisateur');
$nom = lireChamp('nom');
$prenom = lireChamp('prenom');
$mail = lireChamp('mail');
$telephone = lireChamp('telephone');
$role = lireChamp('role');

// Rôles et statuts acceptés par la base (enum de la table utilisateur)
$rolesValides = array('etudiant', 'alumni', 'partenaire', 'professeur', 'gestionnaire');
$roleValide = in_array($role, $rolesValides);

if ($action == 'ajouter') {
    $mdp = lireChamp('mdp');
    // Ajout seulement si les champs sont remplis et le mail pas déjà utilisé
    if (empty($nom) || empty($prenom) || empty($mail) || filter_var($mail, FILTER_VALIDATE_EMAIL) == false || !$roleValide) {
        $_SESSION['admin_erreur'] = "Ajout impossible : vérifiez le nom, le prénom, l'email et le rôle.";
    } elseif (empty($mdp) || strlen($mdp) < 8) {
        $_SESSION['admin_erreur'] = "Ajout impossible : le mot de passe doit contenir au moins 8 caractères.";
    } elseif ($repository->getUtilisateurParMail($mail) != null) {
        $_SESSION['admin_erreur'] = "Ajout impossible : cet email est déjà utilisé.";
    } else {
        $utilisateur = new Utilisateur_Malik();
        $utilisateur->setNom($nom);
        $utilisateur->setPrenom($prenom);
        $utilisateur->setEmail($mail);
        $utilisateur->setMdp(password_hash($mdp, PASSWORD_DEFAULT));
        $utilisateur->setTelephone($telephone);
        $utilisateur->setRole($role);
        $utilisateur->setStatutValidation('valide'); // créé par un gestionnaire : déjà validé
        $utilisateur->setIdGestionnaireCreateur($_SESSION['id_utilisateur']);
        $repository->ajouterUtilisateur($utilisateur);
    }
} elseif ($action == 'modifier') {
    $statut = lireChamp('statut');
    $autre = $repository->getUtilisateurParMail($mail);
    // Le mail ne doit pas appartenir à un autre utilisateur
    $mailLibre = ($autre == null || $autre->getIdUtilisateur() == $id);
    $statutValide = ($statut == 'valide' || $statut == 'refuse' || $statut == 'en_attente');
    // Utilisateur avant la modification : sert à savoir si son statut change
    $ancien = $repository->getUtilisateurParId($id);

    if ($id == $_SESSION['id_utilisateur'] && ($role != 'gestionnaire' || $statut != 'valide')) {
        // Il se retirerait lui-même l'accès à l'administration
        $_SESSION['admin_erreur'] = "Vous ne pouvez pas changer votre propre rôle ni désactiver votre compte.";
    } elseif (empty($nom) || empty($prenom) || empty($mail) || filter_var($mail, FILTER_VALIDATE_EMAIL) == false || !$roleValide || !$statutValide) {
        $_SESSION['admin_erreur'] = "Modification impossible : vérifiez les champs saisis.";
    } elseif (!$mailLibre) {
        $_SESSION['admin_erreur'] = "Modification impossible : cet email appartient à un autre utilisateur.";
    } else {
        $utilisateur = new Utilisateur_Malik();
        $utilisateur->setIdUtilisateur($id);
        $utilisateur->setNom($nom);
        $utilisateur->setPrenom($prenom);
        $utilisateur->setEmail($mail);
        $utilisateur->setTelephone($telephone);
        $utilisateur->setRole($role);
        $utilisateur->setStatutValidation($statut);
        $repository->modifierUtilisateur($utilisateur);

        // Email seulement si le statut a changé (validé ou refusé)
        if ($ancien != null && $ancien->getStatutValidation() != $statut) {
            $mailer = new Mailer_ahmed();
            if ($statut == 'valide') {
                $mailer->envoyerCompteValide($utilisateur);
            } elseif ($statut == 'refuse') {
                $mailer->envoyerCompteRefuse($utilisateur);
            }
        }
    }
} elseif ($action == 'activer' || $action == 'desactiver') {
    // Un gestionnaire ne peut pas désactiver son propre compte (il se bloquerait l'accès)
    if ($action == 'desactiver' && $id == $_SESSION['id_utilisateur']) {
        $_SESSION['admin_erreur'] = "Vous ne pouvez pas désactiver votre propre compte.";
    } else {
        $utilisateur = $repository->getUtilisateurParId($id);
        if ($utilisateur != null) {
            $ancienStatut = $utilisateur->getStatutValidation();
            if ($action == 'activer') {
                $utilisateur->setStatutValidation('valide');
            } else {
                $utilisateur->setStatutValidation('refuse');
            }
            $repository->modifierUtilisateur($utilisateur);

            // Email à l'utilisateur, seulement si son statut a vraiment changé
            if ($ancienStatut != $utilisateur->getStatutValidation()) {
                $mailer = new Mailer_ahmed();
                if ($action == 'activer') {
                    $mailer->envoyerCompteValide($utilisateur);
                } else {
                    $mailer->envoyerCompteRefuse($utilisateur);
                }
            }
        }
    }
} elseif ($action == 'supprimer') {
    if ($id == $_SESSION['id_utilisateur']) {
        // Sinon le site pourrait se retrouver sans aucun gestionnaire
        $_SESSION['admin_erreur'] = "Vous ne pouvez pas supprimer votre propre compte.";
    } else {
        // La suppression échoue si l'utilisateur est l'auteur d'une offre ou d'un message du forum
        try {
            $repository->supprimerUtilisateur($id);
        } catch (PDOException $e) {
            $_SESSION['admin_erreur'] = "Impossible de supprimer cet utilisateur : il est l'auteur d'offres ou de messages.";
        }
    }
} elseif ($action == 'valider_evenement') {
    // On publie l'événement choisi, puis on retourne sur la page de gestion des événements
    $evenementRepository = new EvenementRepository_ahmed();
    $evenementRepository->publierEvenement((int) lireChamp('id_evenement'));

    header('Location: ../../public/Page_Admin/page_admin_Evenement.php');
    exit;
} elseif ($action == 'refuser_evenement') {
    // On refuse l'événement choisi, puis on retourne sur la page de gestion des événements
    $evenementRepository = new EvenementRepository_ahmed();
    $evenementRepository->refuserEvenement((int) lireChamp('id_evenement'));

    header('Location: ../../public/Page_Admin/page_admin_Evenement.php');
    exit;
} elseif ($action == 'supprimer_evenement') {
    // On supprime définitivement l'événement choisi, puis on retourne sur la page de gestion des événements
    $evenementRepository = new EvenementRepository_ahmed();
    $evenementRepository->supprimerEvenement((int) lireChamp('id_evenement'));
    $_SESSION['admin_message'] = "L'événement a été supprimé.";

    header('Location: ../../public/Page_Admin/page_admin_Evenement.php');
    exit;
}

header('Location: ../../public/Page_Admin/page_admin.php');
exit;