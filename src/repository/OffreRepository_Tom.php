<?php

require_once __DIR__ . '/../bdd/bdd.php';
require_once __DIR__ . '/../modele/Offre_Tom.php';

// Repository : requêtes SQL sur les tables offre et candidature
class OffreRepository_Tom
{
    private $connexionBdd;

    // Récupère la connexion à la base
    public function __construct()
    {
        $bdd = new Bdd();
        $this->connexionBdd = $bdd->getConnexionBdd();
    }

    // Renvoie une offre (objet) ou null si elle n'existe pas
    public function getOffre($id_offre)
    {
        $req = $this->connexionBdd->prepare("SELECT * FROM offre WHERE id_offre = :id");
        $req->execute(array('id' => $id_offre));
        $ligne = $req->fetch();

        if ($ligne) {
            $offre = new Offre_Tom();
            $offre->setIdOffre($ligne['id_offre']);
            $offre->setTitre($ligne['titre']);
            $offre->setDescription($ligne['description']);
            $offre->setMissions($ligne['missions']);
            $offre->setSalaire($ligne['salaire']);
            $offre->setType($ligne['type']);
            $offre->setStatut($ligne['statut']);
            $offre->setProfilCible($ligne['profil_cible']);
            $offre->setDatePublication($ligne['date_publication']);
            $offre->setRefEntreprise($ligne['ref_entreprise']);
            $offre->setIdUtilisateurAuteur($ligne['id_utilisateur_auteur']);
            return $offre;
        }
        return null;
    }

    // Liste des offres ouvertes avec le nom de l'entreprise, date et salaire formatés
    public function getOffresOuvertes()
    {
        $req = $this->connexionBdd->prepare(
            "SELECT offre.*,
            entreprise.nom_entreprise,
            utilisateur.poste AS poste,
            DATE_FORMAT(offre.date_publication, '%d/%m/%Y') AS date_fr,
            FORMAT(offre.salaire, 2, 'fr_FR') AS salaire_fr
        FROM offre
        LEFT JOIN entreprise
            ON entreprise.id_entreprise = offre.ref_entreprise
        LEFT JOIN utilisateur
            ON utilisateur.id_utilisateur = offre.id_utilisateur_auteur
        WHERE offre.statut = 'ouverte'
        ORDER BY offre.date_publication DESC"
        );

        $req->execute();
        return $req->fetchAll();
    }

    // Vérifie si l'utilisateur a déjà postulé à cette offre
    public function aDejaPostule($id_offre, $id_utilisateur)
    {
        $req = $this->connexionBdd->prepare("SELECT COUNT(*) AS nb FROM candidature WHERE id_offre = :id_offre AND id_utilisateur = :id_utilisateur");
        $req->execute(array(
            'id_offre' => $id_offre,
            'id_utilisateur' => $id_utilisateur
        ));
        $ligne = $req->fetch();
        return $ligne['nb'] > 0;
    }

    // Enregistre une candidature
    public function ajouterCandidature($id_offre, $id_utilisateur, $motivation)
    {
        $req = $this->connexionBdd->prepare("INSERT INTO candidature (id_utilisateur, id_offre, motivation) VALUES (:id_utilisateur, :id_offre, :motivation)");

        $req->execute(array(
            'id_utilisateur' => $id_utilisateur,
            'id_offre' => $id_offre,
            'motivation' => $motivation
        ));
    }

    // Ajoute une offre (statut "ouverte") et renvoie son identifiant
    public function ajouterOffre($offre)
    {
        if (!$offre instanceof Offre_Tom) {
            throw new InvalidArgumentException("L'objet transmis doit être une instance de Offre_Tom.");
        }

        if (empty($offre->getTitre()) || empty($offre->getDescription()) || empty($offre->getMissions()) || empty($offre->getType()) || empty($offre->getProfilCible()) || empty($offre->getRefEntreprise()) || empty($offre->getIdUtilisateurAuteur())) {
            throw new InvalidArgumentException("Certains champs obligatoires de l'offre sont manquants.");
        }

        $requete = $this->connexionBdd->prepare("INSERT INTO offre(titre, description, missions, salaire, type, statut, profil_cible, date_publication, ref_entreprise,id_utilisateur_auteur) VALUES(:titre, :description, :missions, :salaire, :type, :statut, :profil_cible, NOW(), :ref_entreprise, :id_utilisateur_auteur)");
        $requete->execute(array(
            'titre' => $offre->getTitre(),
            'description' => $offre->getDescription(),
            'missions' => $offre->getMissions(),
            'salaire' => $offre->getSalaire(),
            'type' => $offre->getType(),
            'statut' => 'ouverte',
            'profil_cible' => $offre->getProfilCible(),
            'ref_entreprise' => $offre->getRefEntreprise(),
            'id_utilisateur_auteur' => $offre->getIdUtilisateurAuteur()
        ));
        return $this->connexionBdd->lastInsertId();
    }

    // Liste des offres publiées par une entreprise
    public function getMesOffresEntreprise($idEntreprise)
    {
        $requete = $this->connexionBdd->prepare(
            "SELECT offre.*,
            entreprise.nom_entreprise,
            utilisateur.nom_utilisateur,
            utilisateur.prenom_utilisateur,
            DATE_FORMAT(offre.date_publication, '%d/%m/%Y') AS date_fr,
            FORMAT(offre.salaire, 2, 'fr_FR') AS salaire_fr
        FROM offre
        LEFT JOIN entreprise
            ON entreprise.id_entreprise = offre.ref_entreprise
        LEFT JOIN utilisateur
            ON utilisateur.id_utilisateur = offre.id_utilisateur_auteur
        WHERE offre.ref_entreprise = :id_entreprise
        ORDER BY offre.date_publication DESC"
        );

        $requete->execute(array(
            'id_entreprise' => $idEntreprise
        ));

        return $requete->fetchAll();
    }

    // Ouvre ou clôture une offre (seulement si elle appartient à l'entreprise)
    public function modifierStatutOffreEntreprise($idOffre, $idEntreprise, $statut)
    {
        if (!in_array($statut, array('ouverte', 'cloturee'), true)) {
            return false;
        }

        $requete = $this->connexionBdd->prepare("UPDATE offre SET statut = :statut WHERE id_offre = :id_offre AND ref_entreprise = :id_entreprise");
        $requete->execute(array(
            'statut' => $statut,
            'id_offre' => $idOffre,
            'id_entreprise' => $idEntreprise
        ));
        return $requete->rowCount() > 0;
    }

    // Renvoie une offre seulement si elle appartient à l'entreprise
    public function getOffreEntreprise($idOffre, $idEntreprise)
    {
        $requete = $this->connexionBdd->prepare("SELECT * FROM offre WHERE id_offre = :id_offre AND ref_entreprise = :id_entreprise");
        $requete->execute(array(
            'id_offre' => $idOffre,
            'id_entreprise' => $idEntreprise
        ));
        return $requete->fetch();
    }

    // Modifie une offre de l'entreprise, renvoie true si une ligne a changé
    public function modifierOffre($idOffre, $idEntreprise, $titre, $description, $missions, $salaire, $type, $profilCible)
    {
        $requete = $this->connexionBdd->prepare(
            "UPDATE offre SET
                titre = :titre,
                description = :description,
                missions = :missions,
                salaire = :salaire,
                type = :type,
                profil_cible = :profil_cible
            WHERE id_offre = :id_offre
            AND ref_entreprise = :id_entreprise"
        );
        $requete->execute(array(
            'titre' => $titre,
            'description' => $description,
            'missions' => $missions,
            'salaire' => $salaire,
            'type' => $type,
            'profil_cible' => $profilCible,
            'id_offre' => $idOffre,
            'id_entreprise' => $idEntreprise
        ));
        return $requete->rowCount() > 0;

        //rattacher le créateur
        $entreprise = $entrepriseRepository->getEntrepriseParSiteWeb($siteWeb);

        if ($entreprise != null) {
            $idEntreprise = $entreprise->getIdEntreprise();

            $utilisateurRepository->modifierEntrepriseUtilisateur(
                $_SESSION['id_utilisateur'],
                $idEntreprise,
                $poste
            );
        }
    }
}
