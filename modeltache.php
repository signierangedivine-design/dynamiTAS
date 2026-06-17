
<?php
require_once 'config.php';


class Modeltache {
    public $id;
    public $titre;
    public $projet;
    public $date_echeance;
    public $priorite;
    public $statut;
    public $utilisateur_id;

    private $con;

    public function __construct() {
        $this->con = new Connection();
    }

    // Setters
    public function setId($id) { $this->id = $id; }
    public function setTitre($v) { $this->titre = $v; }
    public function setProjet($v) { $this->projet = $v; }
    public function setDateEcheance($v) { $this->date_echeance = $v; }
    public function setPriorite($v) { $this->priorite = $v; }
    public function setStatut($v) { $this->statut = $v; }
    public function setUtilisateurId($v) { $this->utilisateur_id = $v; }

    public function findAll() {
        $sql = "SELECT t.*, u.nom as en_charge,
                (SELECT COUNT(*) FROM etapes WHERE tache_id = t.id) as total_etapes,
                (SELECT COUNT(*) FROM etapes WHERE tache_id = t.id AND est_terminee = 1) as etapes_faites
                FROM taches t
                LEFT JOIN utilisateurs u ON t.utilisateur_id = u.id
                ORDER BY t.id DESC";
        return $this->con->reponse($sql, false, null);
    }

    public function findEtapes($id_tache) {
        $sql = "SELECT * FROM etapes WHERE tache_id = ?";
        $data = [$id_tache];
        return $this->con->reponse($sql, false, $data);
    }

    public function create() {
        $sql = "INSERT INTO taches (titre, projet, date_echeance, priorite, statut, utilisateur_id, created_at, updated_at)
                VALUES (?, ?, ?, ?, 'pending', ?, NOW(), NOW())";
        $data = [$this->titre, $this->projet, $this->date_echeance, $this->priorite, $this->utilisateur_id];
        return $this->con->request($sql, null, $data);
    }

    public function changerStatut() {
        $sql = "UPDATE taches SET statut = ?, updated_at = NOW() WHERE id = ?";
        $data = [$this->statut, $this->id];
        $this->con->request($sql, null, $data);
    }

    public function syncStatut($id_tache) {
        $sql = "SELECT COUNT(*) as total FROM etapes WHERE tache_id = ?";
        $total = $this->con->reponse($sql, true, [$id_tache])->total;

        $sql2 = "SELECT COUNT(*) as faites FROM etapes WHERE tache_id = ? AND est_terminee = 1";
        $faites = $this->con->reponse($sql2, true, [$id_tache])->faites;

        if ($total > 0) {
            if ($faites == 0) $statut = 'pending';
            elseif ($faites == $total) $statut = 'completed';
            else $statut = 'progress';

            $this->con->request(
                "UPDATE taches SET statut = ?, updated_at = NOW() WHERE id = ?",
                null, [$statut, $id_tache]
            );
        }
    }

    public function delete() {
        $sql = "DELETE FROM taches WHERE id = ?";
        $this->con->request($sql, null, [$this->id]);
    }
}

?>