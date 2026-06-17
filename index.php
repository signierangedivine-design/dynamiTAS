<?php
session_start();
require_once 'package.php';

$action = $_GET['action'] ?? '';

// ===== CREER UTILISATEUR =====
if ($action === 'creer_utilisateur' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $usercontroller->setNom($_POST['nom']);
    $usercontroller->setEmail($_POST['email']);
    $usercontroller->setRole($_POST['role']);
    $usercontroller->create();
    header('Location: index.php?page=tasks');
    exit();
}

// ===== CREER TACHE + ETAPES =====
if ($action === 'creer' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $tachecontroller->setTitre($_POST['title']);
    $tachecontroller->setProjet($_POST['project']);
    $tachecontroller->setDateEcheance($_POST['dueDate']);
    $tachecontroller->setPriorite($_POST['priority']);
    $tachecontroller->setUtilisateurId($_POST['utilisateur_id'] ?: null);
    $id_tache = $tachecontroller->create();

    if (!empty($_POST['etapes'])) {
        foreach ($_POST['etapes'] as $lib) {
            if (trim($lib) !== '') {
                $etapecontroller->setTacheId($id_tache);
                $etapecontroller->setLibelle(trim($lib));
                $etapecontroller->create();
            }
        }
    }
    header('Location: index.php?page=tasks');
    exit();
}

// ===== EVOLUER ETAPE =====
if ($action === 'evoluer_etape' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $etape_id = $_POST['etape_id'];
    $valeur   = isset($_POST['est_terminee']) ? 1 : 0;
    $etapecontroller->setId($etape_id);
    $etapecontroller->setEstTerminee($valeur);
    $etapecontroller->changerStatut();
    $id_tache = $etapecontroller->findTacheId($etape_id);
    if ($id_tache) $tachecontroller->syncStatut($id_tache);
    header('Location: index.php?page=tasks');
    exit();
}

// ===== EVOLUER STATUT TACHE =====
if ($action === 'evoluer' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $tachecontroller->setId($_POST['id']);
    $tachecontroller->setStatut($_POST['status']);
    $tachecontroller->changerStatut();
    header('Location: index.php?page=tasks');
    exit();
}

// ===== SUPPRIMER TACHE =====
if ($action === 'supprimer' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $tachecontroller->setId($_POST['id']);
    $tachecontroller->delete();
    header('Location: index.php?page=tasks');
    exit();
}

// ===== CHARGEMENT DONNEES =====
$taches  = $tachecontroller->findAll();
$membres = $usercontroller->findAll();

// Ajouter les étapes à chaque tâche
foreach ($taches as $t) {
    $t->liste_etapes = $tachecontroller->findEtapes($t->id);
}

// Stats dashboard
$stats = ['pending' => 0, 'progress' => 0, 'urgent' => 0, 'completed' => 0];
foreach ($taches as $t) {
    if ($t->statut === 'pending')   $stats['pending']++;
    if ($t->statut === 'progress')  $stats['progress']++;
    if ($t->statut === 'completed') $stats['completed']++;
    if ($t->priorite === 'Urgente' && $t->statut !== 'completed') $stats['urgent']++;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>TaskFlow</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        /* (garde ton style existant) */
        :root { --primary-color: #4361ee; }
        body { font-family: 'Poppins', sans-serif; background: #f8f9fa; }
        .sidebar { width: 280px; background: #210752; border-right: 1px solid #e9edf7; min-height: calc(100vh - 70px); }
        .menu-link { display: flex; align-items: center; width: 100%; border: none; background: transparent; padding: .85rem 1.2rem; margin-bottom: .5rem; border-radius: 12px; color: #8f9bba; font-weight: 500; text-decoration: none; transition: all .2s; }
        .menu-link:hover { background: #f4f7fe; color: var(--primary-color); }
        .menu-link.active { background: var(--primary-color); color: #fff; }
        .dash-card { border-radius: 20px; padding: 1.8rem; box-shadow: 0 10px 30px rgba(112,144,176,.08); }
        .status-pending  { background: linear-gradient(135deg,#fff3e0,#ffe0b2); color:#f57c00; }
        .status-progress { background: linear-gradient(135deg,#e3f2fd,#bbdefb); color:#1976d2; }
        .status-urgent   { background: linear-gradient(135deg,#ffebee,#ffcdd2); color:#c62828; }
        .status-completed{ background: linear-gradient(135deg,#e8f5e9,#c8e6c9); color:#2e7d32; }
        .page { display: none; } .page.active { display: block; }
        .task-completed { opacity: .6; }
        .progress { height: 8px; border-radius: 4px; }
        .sub-steps-box { background: #fdfdfd; border: 1px dashed #dee2e6; border-radius: 10px; padding: 10px; margin-top: 5px; }
        .navbar { background: #1f0172; box-shadow: 0 2px 15px rgba(0,0,0,.05); }
    </style>
</head>
<body>

<nav class="navbar px-4 py-3">
    <a class="navbar-brand fw-bold fs-4 text-primary" href="index.php">
        <i class="fas fa-check-double me-2"></i>Task<span class="text-dark">Flow</span>
    </a>
    <div class="ms-auto">
        <button class="btn  btn-primary  rounded-pill px-3 me-2" onclick="showPage('page-add-user')">
            <i class="fas fa-user-plus me-2"></i>Ajouter un membre
        </button>
        <button class="btn btn-primary rounded-pill px-4" onclick="showPage('page-add-task')">
            <i class="fas fa-plus me-2"></i>Nouvelle tâche
        </button>
    </div>
</nav>

<div class="d-flex">
<aside class="sidebar p-4">
    <button class="menu-link" id="link-dashboard" onclick="showPage('page-dashboard')"><i class="fas fa-chart-pie me-3"></i>Tableau de bord</button>
    <button class="menu-link" id="link-tasks"     onclick="showPage('page-tasks')"><i class="fas fa-tasks me-3"></i>Toutes les tâches</button>
    <button class="menu-link" id="link-add-task"  onclick="showPage('page-add-task')"><i class="fas fa-plus-circle me-3"></i>Créer une tâche</button>
    <button class="menu-link" id="link-add-user"  onclick="showPage('page-add-user')"><i class="fas fa-user-gear me-3"></i>Ajouter un membre</button>
</aside>

<main class="flex-grow-1 p-4">

    <!-- DASHBOARD -->
    <div id="page-dashboard" class="page">
        <h2 class="fw-bold mb-5">Tableau de bord</h2>
        <div class="row g-4">
            <div class="col-md-3"><div class="dash-card status-pending text-center"><i class="fas fa-hourglass-half fa-3x mb-3"></i><h5>En attente</h5><h2 class="fw-bold"><?= $stats['pending'] ?></h2></div></div>
            <div class="col-md-3"><div class="dash-card status-progress text-center"><i class="fas fa-spinner fa-spin fa-3x mb-3"></i><h5>En cours</h5><h2 class="fw-bold"><?= $stats['progress'] ?></h2></div></div>
            <div class="col-md-3"><div class="dash-card status-urgent text-center"><i class="fas fa-fire fa-3x mb-3"></i><h5>Urgentes</h5><h2 class="fw-bold"><?= $stats['urgent'] ?></h2></div></div>
            <div class="col-md-3"><div class="dash-card status-completed text-center"><i class="fas fa-check-circle fa-3x mb-3"></i><h5>Terminées</h5><h2 class="fw-bold"><?= $stats['completed'] ?></h2></div></div>
        </div>
    </div>

    <!-- TACHES -->
    <div id="page-tasks" class="page">
        <h2 class="fw-bold mb-4">Toutes mes tâches</h2>
        <div class="table-responsive bg-white rounded-4 shadow-sm p-3">
            <table class="table table-hover align-middle">
                <thead><tr>
                    <th>Statut</th><th>Tâche & Étapes</th>
                    <th>Évolution</th><th>Membre</th>
                    <th>Priorité</th><th>Action</th>
                </tr></thead>
                <tbody>
                <?php if (!empty($taches)): foreach ($taches as $task):
                    $pct = ($task->total_etapes > 0)
                         ? round(($task->etapes_faites / $task->total_etapes) * 100) : 0;
                ?>
                    <tr class="<?= $task->statut === 'completed' ? 'task-completed' : '' ?>">
                        <td>
                            <form method="POST" action="index.php?action=evoluer">
                                <input type="hidden" name="id" value="<?= $task->id ?>">
                                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                    <option value="pending"   <?= $task->statut==='pending'   ? 'selected':'' ?>>En attente</option>
                                    <option value="progress"  <?= $task->statut==='progress'  ? 'selected':'' ?>>En cours</option>
                                    <option value="completed" <?= $task->statut==='completed' ? 'selected':'' ?>>Terminée</option>
                                </select>
                            </form>
                        </td>
                        <td>
                            <strong><?= htmlspecialchars($task->titre) ?></strong><br>
                            <small class="text-primary"><?= htmlspecialchars($task->projet ?: 'Général') ?></small>
                            <div class="sub-steps-box">
                            <?php if (!empty($task->liste_etapes)): foreach ($task->liste_etapes as $etape): ?>
                                <form method="POST" action="index.php?action=evoluer_etape" class="d-flex align-items-center mb-1">
                                    <input type="hidden" name="etape_id" value="<?= $etape->id ?>">
                                    <input type="checkbox" name="est_terminee" class="form-check-input me-2"
                                           <?= $etape->est_terminee ? 'checked' : '' ?> onchange="this.form.submit()">
                                    <span style="<?= $etape->est_terminee ? 'text-decoration:line-through;opacity:.5' : '' ?>;font-size:.85rem;">
                                        <?= htmlspecialchars($etape->libelle) ?>
                                    </span>
                                </form>
                            <?php endforeach; else: ?>
                                <span class="text-muted" style="font-size:.8rem;">Aucune sous-étape</span>
                            <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="progress flex-grow-1">
                                    <div class="progress-bar bg-success" style="width:<?= $pct ?>%"></div>
                                </div>
                                <small class="fw-bold"><?= $pct ?>%</small>
                            </div>
                            <small class="text-muted"><?= $task->etapes_faites ?> / <?= $task->total_etapes ?> étapes</small>
                        </td>
                        <td><span class="badge bg-light text-dark border"><i class="fa-solid fa-user me-1 text-primary"></i><?= htmlspecialchars($task->en_charge ?: 'Non assignée') ?></span></td>
                        <td><span class="badge <?= $task->priorite==='Urgente' ? 'bg-danger':'bg-primary' ?>"><?= $task->priorite ?></span></td>
                        <td>
                            <form method="POST" action="index.php?action=supprimer" onsubmit="return confirm('Supprimer ?')">
                                <input type="hidden" name="id" value="<?= $task->id ?>">
                                <button class="btn btn-sm text-danger"><i class="fas fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Aucune tâche. Ajoutez-en une !</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- AJOUTER TACHE -->
    <div id="page-add-task" class="page">
        <h2 class="fw-bold mb-4">Nouvelle tâche</h2>
        <div class="card shadow-sm border-0 p-4" style="max-width:650px;">
            <form method="POST" action="index.php?action=creer">
                <div class="mb-3">
                    <label class="form-label fw-bold">Titre</label>
                    <input type="text" name="title" class="form-control" required placeholder="Ex: Développer l'interface">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Projet</label>
                    <input type="text" name="project" class="form-control" placeholder="Ex: Application Web">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Assigner à</label>
                    <select name="utilisateur_id" class="form-select" required>
                        <option value="">-- Choisir --</option>
                        <?php foreach ($membres as $m): ?>
                            <option value="<?= $m->id ?>"><?= htmlspecialchars($m->nom) ?> (<?= $m->role ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-bold d-flex justify-content-between">
                        <span>Étapes</span>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="ajouterEtape()">
                            <i class="fa fa-plus"></i> Ajouter
                        </button>
                    </label>
                    <div id="container-etapes">
                        <input type="text" name="etapes[]" class="form-control mb-2" placeholder="Étape 1">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">Date d'échéance</label>
                        <input type="date" name="dueDate" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">Priorité</label>
                        <select name="priority" class="form-select">
                            <option>Faible</option>
                            <option selected>Normale</option>
                            <option>Urgente</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary px-5">Créer la tâche</button>
            </form>
        </div>
    </div>

    <!-- AJOUTER MEMBRE -->
    <div id="page-add-user" class="page">
        <h2 class="fw-bold mb-4">Ajouter un membre</h2>
        <div class="card shadow-sm border-0 p-4" style="max-width:500px;">
            <form method="POST" action="index.php?action=creer_utilisateur">
                <div class="mb-3">
                    <label class="form-label fw-bold">Nom complet</label>
                    <input type="text" name="nom" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Email</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Rôle</label>
                    <select name="role" class="form-select">
                        <option>Membre</option>
                        <option>Développeur Front-end</option>
                        <option>Développeur Back-end</option>
                        <option>Chef de projet</option>
                        <option>Designer UI/UX</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-success px-5">Enregistrer</button>
            </form>
        </div>
    </div>

</main>
</div>

<script>
function showPage(pageId) {
    document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
    document.getElementById(pageId).classList.add('active');
    document.querySelectorAll('.menu-link').forEach(l => l.classList.remove('active'));
    const link = document.getElementById('link-' + pageId.replace('page-', ''));
    if (link) link.classList.add('active');
}

function ajouterEtape() {
    const c = document.getElementById('container-etapes');
    const i = document.createElement('input');
    i.type = 'text'; i.name = 'etapes[]';
    i.className = 'form-control mb-2';
    i.placeholder = 'Nouvelle étape...';
    c.appendChild(i);
}

document.addEventListener('DOMContentLoaded', () => {
    const p = new URLSearchParams(window.location.search).get('page');
    showPage(p && document.getElementById('page-' + p) ? 'page-' + p : 'page-dashboard');
});
</script>
</body>
</html>