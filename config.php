

<?php
class Connection {
    private $host = 'localhost';
    private $dbname = 'todolist_db';
    private $user = 'root';
    private $password = '';
    private $con;

    public function __construct() {
        try {
            $this->con = new PDO(
                "mysql:host=$this->host;dbname=$this->dbname;charset=utf8",
                $this->user, $this->password,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                 PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ]
            );
        } catch (PDOException $e) {
            die("Connexion échouée : " . $e->getMessage());
        }
    }

    // Lecture (SELECT) — true = un seul, false = tous
    public function reponse($sql, $once = true, $data = null) {
        $stmt = $this->con->prepare($sql);
        $stmt->execute($data);
        if ($once) return $stmt->fetch();
        return $stmt->fetchAll();
    }

    // Écriture (INSERT, UPDATE, DELETE)
    public function request($sql, $once = null, $data = null) {
        $stmt = $this->con->prepare($sql);
        $stmt->execute($data);
        return $this->con->lastInsertId();
    }
}
