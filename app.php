<?php
require 'db.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$utilisateur = $_SESSION['user'];
$page = $_GET['page'] ?? 'taches';

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit;
}

if (isset($_POST['ajouter_tache'])) {
    $pdo->prepare(
        "INSERT INTO tasks (titre, description, user_id)
         VALUES (?,?,?)"
    )->execute([
        $_POST['titre'],
        $_POST['description'],
        $utilisateur['id']
    ]);
}

if (isset($_GET['supprimer_tache'])) {
    $pdo->prepare("DELETE FROM tasks WHERE id=?")
        ->execute([$_GET['supprimer_tache']]);
}

if (isset($_POST['ajouter_utilisateur']) && $utilisateur['role'] == 'admin') {
    $pdo->prepare(
        "INSERT INTO users (username,password,role)
         VALUES (?,?,?)"
    )->execute([
        $_POST['username'],
        sha1($_POST['password']),
        $_POST['role']
    ]);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Gestion des Tâches</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
    body {
        background: #f6f0ff;
    }
    .bg-purple {
        background: linear-gradient(45deg, #6f42c1, #9b59b6);
    }
    .btn-purple {
        background-color: #6f42c1;
        color: white;
    }
    .btn-purple:hover {
        background-color: #59339d;
        color: white;
    }
    .card {
        border-radius: 15px;
    }
    .table thead {
        background-color: #e8dff9;
    }
</style>
</head>

<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-purple px-4 shadow">
    <a class="navbar-brand fw-bold" href="app.php"> TaskManager</a>

    <ul class="navbar-nav me-auto">
        <li class="nav-item">
            <a class="nav-link <?= $page=='taches'?'active':'' ?>" href="?page=taches">Tâches</a>
        </li>

        <?php if ($utilisateur['role']=='admin'): ?>
        <li class="nav-item">
            <a class="nav-link <?= $page=='dashboard'?'active':'' ?>" href="?page=dashboard">Tableau de bord</a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $page=='utilisateurs'?'active':'' ?>" href="?page=utilisateurs">Utilisateurs</a>
        </li>
        <?php endif; ?>
    </ul>

    <span class="navbar-text text-white me-3">
        <?= $utilisateur['username'] ?> (<?= $utilisateur['role'] ?>)
    </span>

    <a href="?logout=1" class="btn btn-outline-light">Déconnexion</a>
</nav>

<div class="container mt-4">

<?php if ($page=='dashboard' && $utilisateur['role']=='admin'): ?>
<?php
$stats = $pdo->query("
    SELECT statut, COUNT(*) total
    FROM tasks GROUP BY statut
")->fetchAll();
?>
<div class="row">
<?php foreach ($stats as $s): ?>
    <div class="col-md-4">
        <div class="card shadow text-center">
            <div class="card-body">
                <h5><?= ucfirst($s['statut']) ?></h5>
                <h2><?= $s['total'] ?></h2>
            </div>
        </div>
    </div>
<?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ($page=='taches'): ?>

<?php
$recherche = $_GET['recherche'] ?? '';
$statut = $_GET['statut'] ?? '';

$where = "WHERE 1";
$params = [];

if ($utilisateur['role'] != 'admin') {
    $where .= " AND tasks.user_id=?";
    $params[] = $utilisateur['id'];
}
if ($recherche != '') {
    $where .= " AND tasks.titre LIKE ?";
    $params[] = "%$recherche%";
}
if ($statut != '') {
    $where .= " AND tasks.statut=?";
    $params[] = $statut;
}

$stmt = $pdo->prepare("
    SELECT tasks.*, users.username
    FROM tasks
    JOIN users ON users.id = tasks.user_id
    $where
");
$stmt->execute($params);
$taches = $stmt->fetchAll();
?>

<div class="card shadow mb-3">
    <div class="card-header bg-purple text-white"> Ajouter une tâche</div>
    <div class="card-body">
        <form method="post" class="row g-3">
            <div class="col-md-4">
                <input class="form-control" name="titre" placeholder="Titre" required>
            </div>
            <div class="col-md-6">
                <input class="form-control" name="description" placeholder="Description" required>
            </div>
            <div class="col-md-2">
                <button class="btn btn-purple w-100" name="ajouter_tache">Ajouter</button>
            </div>
        </form>
    </div>
</div>

<div class="card shadow mb-3">
    <div class="card-body">
        <form method="get" class="row g-3">
            <input type="hidden" name="page" value="taches">
            <div class="col-md-5">
                <input class="form-control" name="recherche" placeholder="Recherche"
                       value="<?= htmlspecialchars($recherche) ?>">
            </div>
            <div class="col-md-4">
                <select name="statut" class="form-select">
                    <option value="">Tous les statuts</option>
                    <option value="encours">En cours</option>
                    <option value="terminee">Terminée</option>
                </select>
            </div>
            <div class="col-md-3">
                <button class="btn btn-secondary w-100">Filtrer</button>
            </div>
        </form>
    </div>
</div>

<div class="card shadow">
<div class="card-header bg-purple text-white">Liste des tâches</div>
<div class="card-body">

<table class="table table-bordered text-center align-middle">
<thead>
<tr>
    <th>Titre</th>
    <th>Description</th>
    <th>Statut</th>
    <?php if ($utilisateur['role']=='admin'): ?><th>Utilisateur</th><?php endif; ?>
    <th>Actions</th>
</tr>
</thead>
<tbody>

<?php foreach ($taches as $t): ?>
<tr>
    <td><?= htmlspecialchars($t['titre']) ?></td>
    <td><?= htmlspecialchars($t['description']) ?></td>
    <td><?= $t['statut'] ?></td>
    <?php if ($utilisateur['role']=='admin'): ?>
        <td><?= $t['username'] ?></td>
    <?php endif; ?>
    <td>
        <a href="modifTask.php?id=<?= $t['id'] ?>" class="btn btn-warning btn-sm">Modifier</a>
        <a href="?page=taches&supprimer_tache=<?= $t['id'] ?>" class="btn btn-danger btn-sm">Supprimer</a>
    </td>
</tr>
<?php endforeach; ?>

</tbody>
</table>

</div>
</div>
<?php endif; ?>

<?php if ($page=='utilisateurs' && $utilisateur['role']=='admin'): ?>

<div class="card shadow mb-3">
<div class="card-header bg-purple text-white"> Ajouter un utilisateur</div>
<div class="card-body">
<form method="post" class="row g-3">
    <div class="col-md-4">
        <input class="form-control" name="username" placeholder="Nom d'utilisateur" required>
    </div>
    <div class="col-md-4">
        <input type="password" class="form-control" name="password" placeholder="Mot de passe" required>
    </div>
    <div class="col-md-3">
        <select name="role" class="form-select">
            <option value="user">Utilisateur</option>
            <option value="admin">Administrateur</option>
        </select>
    </div>
    <div class="col-md-1">
        <button class="btn btn-purple w-100" name="ajouter_utilisateur">+</button>
    </div>
</form>
</div>
</div>

<div class="card shadow">
<div class="card-header bg-purple text-white"> Liste des utilisateurs</div>
<div class="card-body">
<table class="table table-bordered text-center">
<thead>
<tr><th>Nom</th><th>Rôle</th></tr>
</thead>
<tbody>
<?php
$users = $pdo->query("SELECT * FROM users")->fetchAll();
foreach ($users as $u):
?>
<tr>
    <td><?= $u['username'] ?></td>
    <td><?= $u['role'] ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</div>

<?php endif; ?>

</div>
</body>
</html>
