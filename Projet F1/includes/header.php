<?php
require_once __DIR__ . '/auth.php';
$u = current_user();
$pp_nav = 'default.jpg';

// affiche la PP
if ($u) {
    $st = db()->prepare('SELECT nom_fichier_image FROM pp_utilisateur WHERE id_utilisateur = ?');
    $st->execute([$u['id']]);
    $row_pp = $st->fetch();
    if ($row_pp && !empty($row_pp['nom_fichier_image'])) {
        $pp_nav = $row_pp['nom_fichier_image'];
    }
}

// Les pages peuvent définir $classe_main = '' avant le require (ex. accueil en pleine largeur)
$classe_main = $classe_main ?? 'container';
// '' pour les pages à la racine ; '../' pour les pages situées dans un sous-dossier (pages de quiz)
$base = $base ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titre ?? 'F1 Quiz') ?></title>
  <link rel="stylesheet" href="<?= e($base) ?>F1%20style.css">
</head>
<body>
<nav>
  <div class="navigation"><a href="<?= e($base) ?>index.php">F1 Quiz</a></div>
  <ul>
    <li><a href="<?= e($base) ?>quiz.php">Jouer</a></li>
    <li><a href="<?= e($base) ?>pilotes.php">Pilotes</a></li>
    <li><a href="<?= e($base) ?>classement.php">Classement</a></li>
    <?php if ($u): ?>
      <li>
        <a class="nav-profil" href="<?= e($base) ?>profil.php">
          <img class="nav-pp" src="<?= e($base) ?>pp/<?= e($pp_nav) ?>" alt="Photo de profil">
          <?= e($u['pseudo']) ?>
        </a>
      </li>
      <li><a href="<?= e($base) ?>logout.php">Déconnexion</a></li>
    <?php else: ?>
      <li><a href="<?= e($base) ?>login.php">Connexion</a></li>
      <li><a href="<?= e($base) ?>register.php">Inscription</a></li>
    <?php endif; ?>
  </ul>
</nav>
<main<?= $classe_main !== '' ? ' class="' . e($classe_main) . '"' : '' ?>>