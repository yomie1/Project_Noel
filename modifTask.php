<?php
require 'db.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$utilisateur = $_SESSION['user'];

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: app.php");
    exit;
}

$stmt = $pdo->prepare("
    SELECT tasks.*, users.username
    FROM tasks
    JOIN users ON users.id = tasks.user_id
    WHERE tasks.id=?
");
$stmt->execute([$id]);
$tache = $stmt->fetch();

if (!$tache) {
    die("Tâche introuvable");
}

if ($utilisateur['role'] != 'admin' && $tache['user_id'] != $utilisateur['id']) {
    die("Accès refusé");
}

if (isset($_POST['mettre_a_jour'])) {
    $pdo->prepare("
        UPDATE tasks
        SET titre=?, description=?, statut=?
        WHERE id=?
    ")->execute([
        $_POST['titre'],
        $_POST['description'],
        $_POST['statut'],
        $id
    ]);

    header("Location: app.php?page=taches");
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Modifier la tâche</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body { background: #f6f0ff; }
.bg-purple { background: linear-gradient(45deg, #6f42c1, #9b59b6); }
.btn-purple { background-color: #6f42c1; color: white; }
.btn-purple:hover { background-color: #59339d; color: white; }
.card { border-radius: 15px; }
</style>
</head>

<body>

<div class="container mt-5">
<div class="card shadow">
<div class="card-header bg-purple text-white">
Modifier la tâche
</div>
<div class="card-body">

<form method="post">
    <div class="mb-3">
        <label class="form-label">Titre</label>
        <input class="form-control" name="titre" value="<?= $tache['titre'] ?>" required>
    </div>

    <div class="mb-3">
        <label class="form-label">Description</label>
        <textarea class="form-control" name="description" required><?= $tache['description'] ?></textarea>
    </div>

    <div class="mb-3">
        <label class="form-label">Statut</label>
        <select name="statut" class="form-select">
            <option value="encours" <?= $tache['statut']=='encours'?'selected':'' ?>>En cours</option>
            <option value="terminee" <?= $tache['statut']=='terminee'?'selected':'' ?>>Terminée</option>
        </select>
    </div>

    <button class="btn btn-purple" name="mettre_a_jour">Mettre à jour</button>
    <a href="app.php?page=taches" class="btn btn-secondary">Annuler</a>
</form>

</div>
</div>
</div>

</body>
</html>
