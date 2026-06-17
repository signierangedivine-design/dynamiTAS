

<?php
// controller.php
require_once 'model.php';

class TaskController {
    private $model;

    public function __construct($pdo) {
        $this->model = new TaskModel($pdo);
    }

    public function handleRequest() {
        if (session_status() == PHP_SESSION_NONE) session_start();
        $action = $_GET['action'] ?? '';

        // Action : Créer un utilisateur
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'creer_utilisateur') {
            $nom   = $_POST['nom'] ?? '';
            $email = $_POST['email'] ?? '';
            $role  = $_POST['role'] ?? 'Membre';

            if (!empty($nom) && !empty($email)) {
                $this->model->createUser($nom, $email, $role);
                header('Location: index.php?page=add-task'); 
                exit();
            }
        }

        // Action : Créer une tâche + Étapes
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'creer') {
            $titre          = $_POST['title'] ?? '';
            $projet         = $_POST['project'] ?? '';
            $date_echeance  = $_POST['dueDate'] ?? null;
            $priorite       = $_POST['priority'] ?? 'Normale';
            $statut         = $_POST['status'] ?? 'pending';
            $utilisateur_id = $_POST['utilisateur_id'] ?? null;
            $etapes         = $_POST['etapes'] ?? []; 

            if (!empty($titre)) {
                $this->model->createTask($titre, $projet, $date_echeance, $priorite, $statut, $utilisateur_id, $etapes);
                header('Location: index.php?page=tasks');
                exit();
            }
        }

        // Action : Évolution d'une sous-étape via Checkbox
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'evoluer_etape') {
            $etape_id = $_POST['etape_id'] ?? null;
            $valeur   = isset($_POST['est_terminee']) ? 1 : 0;

            if ($etape_id) {
                $this->model->updateEtapeStatus($etape_id, $valeur);
                header('Location: index.php?page=tasks');
                exit();
            }
        }

        // Action : Changer le statut général directement
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'evoluer') {
            $id = $_POST['id'] ?? null;
            $nouveau_statut = $_POST['status'] ?? null;
            if ($id && $nouveau_statut) {
                $this->model->updateTaskStatus($id, $nouveau_statut);
                header('Location: index.php?page=tasks');
                exit();
            }
        }

        // Action : Supprimer
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'supprimer') {
            $id = $_POST['id'] ?? null;
            if ($id) $this->model->deleteTask($id);
            header('Location: index.php?page=tasks');
            exit();
        }

        // Chargement des données pour la vue
        $taches = $this->model->getAllTasks();
        $membres = $this->model->getAllUsers();

        // Calcul dynamique des compteurs pour le Dashboard
        $stats = ['pending' => 0, 'progress' => 0, 'urgent' => 0, 'completed' => 0];
        foreach ($taches as $t) {
            if ($t['statut'] === 'pending')   $stats['pending']++;
            if ($t['statut'] === 'progress')  $stats['progress']++;
            if ($t['statut'] === 'completed') $stats['completed']++;
            if ($t['priorite'] === 'Urgente' && $t['statut'] !== 'completed') $stats['urgent']++;
        }

        include 'index.php';
    }
}



