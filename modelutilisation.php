

<?php
require_once 'config.php';


class Modelutilisateur {
    public $id;
    public $nom;
    public $email;
    public $role;

    private $con;

    public function __construct() {
        $this->con = new Connection();
    }

    public function setNom($v) { $this->nom = $v; }
    public function setEmail($v) { $this->email = $v; }
    public function setRole($v) { $this->role = $v; }

    public function findAll() {
        $sql = "SELECT * FROM utilisateurs ORDER BY nom ASC";
        return $this->con->reponse($sql, false, null);
    }

    public function create() {
        $sql = "INSERT INTO utilisateurs (nom, email, role, created_at) VALUES (?, ?, ?, NOW())";
        $this->con->request($sql, null, [$this->nom, $this->email, $this->role]);
    }
}