<?php
require 'db.php';

if (isset($_SESSION['user'])) {
    header("Location: app.php");
    exit;
}

$message = "";

if (isset($_POST['connexion'])) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username=? AND password=?");
    $stmt->execute([
        $_POST['username'],
        sha1($_POST['password'])
    ]);

    $user = $stmt->fetch();

    if ($user) {
        $_SESSION['user'] = $user;
        header("Location: app.php");
        exit;
    } else {
        $message = "Identifiants incorrects";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Connexion</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body {
    background: #f6f0ff;
}
.bg-purple {
    background: linear-gradient(45deg, #6f42c1, #9b59b6);
}
.card {
    border-radius: 15px;
}
</style>
</head>

<body>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-5">

            <div class="card shadow">
                <div class="card-header bg-purple text-white text-center">
                    Connexion
                </div>
                <div class="card-body">

                    <?php if ($message): ?>
                        <div class="alert alert-danger text-center">
                            <?= $message ?>
                        </div>
                    <?php endif; ?>

                    <form method="post">
                        <div class="mb-3">
                            <label class="form-label">Nom d'utilisateur</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Mot de passe</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>

                        <button class="btn bg-purple text-white w-100" name="connexion">
                            Se connecter
                        </button>
                    </form>

                </div>
            </div>

        </div>
    </div>
</div>

</body>
</html>
