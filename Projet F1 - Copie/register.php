<?php
require_once 'includes/auth.php';
$erreurs = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) { $erreurs[] = 'Session expirée, réessayez.'; }
    $pseudo = trim($_POST['pseudo'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $mdp    = $_POST['mot_de_passe'] ?? '';
    $mdp2   = $_POST['mot_de_passe2'] ?? '';

    if (!preg_match('/^[A-Za-z0-9_\-]{3,30}$/', $pseudo)) $erreurs[] = 'Pseudo : 3 à 30 caractères (lettres, chiffres, _ ou -).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $erreurs[] = 'Adresse e-mail invalide.';
    if (strlen($mdp) < 8) $erreurs[] = 'Le mot de passe doit contenir au moins 8 caractères.';
    if ($mdp !== $mdp2) $erreurs[] = 'Les mots de passe ne correspondent pas.';

    if (!$erreurs) {
        $st = db()->prepare('SELECT 1 FROM utilisateur WHERE pseudo = ? OR email = ?');
        $st->execute([$pseudo, $email]);
        if ($st->fetch()) {
            $erreurs[] = 'Pseudo ou e-mail déjà utilisé.';
        } else {
            $st = db()->prepare('INSERT INTO utilisateur (pseudo, email, mot_de_passe) VALUES (?, ?, ?)');
            $st->execute([$pseudo, $email, password_hash($mdp, PASSWORD_DEFAULT)]);
            header('Location: login.php?inscrit=1');
            exit;
        }
    }
}
$titre = 'Inscription'; require 'includes/header.php';
?>
<h1>Inscription</h1>
<?php foreach ($erreurs as $er): ?><p class="erreur"><?= e($er) ?></p><?php endforeach; ?>
<form class="form" method="post">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <input name="pseudo" placeholder="Pseudo" required value="<?= e($_POST['pseudo'] ?? '') ?>">
  <input type="email" name="email" placeholder="E-mail" required value="<?= e($_POST['email'] ?? '') ?>">
  <input type="password" name="mot_de_passe" placeholder="Mot de passe (8 caractères min.)" required>
  <input type="password" name="mot_de_passe2" placeholder="Confirmer le mot de passe" required>
  <button type="submit">Créer mon compte</button>
</form>
<?php require 'includes/footer.php'; ?>
