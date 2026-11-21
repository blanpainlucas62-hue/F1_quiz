
<?php
require_once __DIR__ . '/auth.php';
$u = current_user();
// Les pages peuvent définir $classe_main = '' avant le require (ex. accueil en pleine largeur)
$classe_main = $classe_main ?? 'container';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titre ?? 'F1 Quiz') ?></title>
  <link rel="stylesheet" href="..\Projet F1 - Copie\F1 style.css">
</head>
<body>
<nav>
  <div class="navigation"><a href="..\Projet F1 - Copie\index.php">F1 Quiz</a></div>
  <ul>
    <li><a href="#categories">Catégories</a></li>
    <li><a href="login.php">Connexion</a></li>
    <li><a href="register.php">Inscription</a></li>
    <li><a href="..\Projet F1 - Copie\F1_nationality\quizz F1.html">Jouer</a></li>
    <li><a href="#classement">Classement</a></li>
  </ul>
</nav>
<main<?= $classe_main !== '' ? ' class="' . e($classe_main) . '"' : '' ?>>
 
