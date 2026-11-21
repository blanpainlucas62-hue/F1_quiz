<?php
require_once 'includes/auth.php';
$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        $erreur = 'Session expirée, réessayez.';
    } else {
        $st = db()->prepare('SELECT id, pseudo, mot_de_passe, role FROM utilisateur WHERE email = ?');
        $st->execute([trim($_POST['email'] ?? '')]);
        $row = $st->fetch();
        if ($row && password_verify($_POST['mot_de_passe'] ?? '', $row['mot_de_passe'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int)$row['id'], 'pseudo' => $row['pseudo'], 'role' => $row['role']];
            header('Location: index.php');
            exit;
        }
        $erreur = 'E-mail ou mot de passe incorrect.';
    }
}
$titre = 'Connexion'; require 'includes/header.php';
?>
<h1>Connexion</h1>
<?php if (isset($_GET['inscrit'])): ?><p class="succes">Compte créé, vous pouvez vous connecter.</p><?php endif; ?>
<?php if ($erreur): ?><p class="erreur"><?= e($erreur) ?></p><?php endif; ?>
<form class="form" method="post">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <input type="email" name="email" placeholder="E-mail" required>
  <input type="password" name="mot_de_passe" placeholder="Mot de passe" required>
  <button type="submit">Se connecter</button>
</form>
<?php require 'includes/footer.php'; ?>
