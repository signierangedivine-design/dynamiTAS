

<?php
require_once 'config.php';

class Modeletape {
    public $id;
    public $tache_id;
    public $libelle;
    public $est_terminee;

    private $con;

    public function __construct() {
        $this->con = new Connection();
    }

    public function setId($v) { $this->id = $v; }
    public function setTacheId($v) { $this->tache_id = $v; }
    public function setLibelle($v) { $this->libelle = $v; }
    public function setEstTerminee($v) { $this->est_terminee = $v; }

    public function create() {
        $sql = "INSERT INTO etapes (tache_id, libelle, est_terminee) VALUES (?, ?, 0)";
        $this->con->request($sql, null, [$this->tache_id, $this->libelle]);
    }

    public function changerStatut() {
        $sql = "UPDATE etapes SET est_terminee = ? WHERE id = ?";
        $this->con->request($sql, null, [$this->est_terminee, $this->id]);
    }

    public function findTacheId($etape_id) {
        $sql = "SELECT tache_id FROM etapes WHERE id = ?";
        $result = $this->con->reponse($sql, true, [$etape_id]);
        return $result ? $result->tache_id : null;
    }
}?>