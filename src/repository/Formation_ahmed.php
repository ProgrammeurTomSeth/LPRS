<?php

// Repository : requêtes SQL sur la table formation
class Formation_ahmed{
    private $connexionBdd;
    // Récupère la connexion à la base
    public function __construct(){
        $bdd = new Bdd();
        $this->connexionBdd = $bdd->getConnexionBdd();
    }
    // Renvoie une formation (objet) ou null si elle n'existe pas
    public function getFormation($id_formation){
        $req = $this->connexionBdd->prepare("SELECT * FROM formation WHERE id_formation = :id");
        $req->execute(array('id' => $id_formation));
        $ligne = $req->fetch();
        if ($ligne) {
            $formation = new formation_anais();
            $formation->setIdFormation($ligne['id_formation']);
            $formation->setNomFormation($ligne['nom_formation']);
            $formation->setTypeFormation($ligne['type_formation']);
            $formation->setDescription($ligne['description'] ?? '');
            return $formation;
        }
        return null;
    }
    // Renvoie toutes les formations triées par nom
    public function getAllFormations(){
        $req = $this->connexionBdd->prepare("SELECT * FROM formation ORDER BY nom_formation ASC");
        $req->execute();
        return $req->fetchAll(PDO::FETCH_ASSOC);
    }

    // Vérifie si le nom est déjà pris (en excluant la formation $id_formation)
    public function nomFormationExiste($nom_formation, $id_formation = null){
        $sql = "SELECT COUNT(*) FROM formation WHERE LOWER(nom_formation) = LOWER(:nom)";
        if ($id_formation !== null) {
            $sql .= " AND id_formation != :id";
        }
        $req = $this->connexionBdd->prepare($sql);
        $parametres = array('nom' => trim($nom_formation));
        if ($id_formation !== null) {
            $parametres['id'] = $id_formation;
        }
        $req->execute($parametres);
        return $req->fetchColumn() > 0;
    }

    // Ajoute une formation
    public function ajouterFormation($formation){
        $req = $this->connexionBdd->prepare("INSERT INTO formation (nom_formation, type_formation, description) VALUES (:nom, :type, :description)");
        return $req->execute(array(
            'nom' => trim($formation->getNomFormation()),
            'type' => $formation->getTypeFormation(),
            'description' => $formation->getDescription()
        ));
    }
    // Modifie une formation existante
    public function modifierFormation($formation){
        $req = $this->connexionBdd->prepare("UPDATE formation SET nom_formation = :nom, type_formation = :type, description = :description WHERE id_formation = :id");
        return $req->execute(array(
            'nom' => trim($formation->getNomFormation()),
            'type' => $formation->getTypeFormation(),
            'description' => $formation->getDescription(),
            'id' => $formation->getIdFormation()
        ));
    }
    // Supprime une formation
    public function supprimerFormation($id_formation){
        $req = $this->connexionBdd->prepare("DELETE FROM formation WHERE id_formation = :id");
        return $req->execute(array('id' => $id_formation));
    }
}