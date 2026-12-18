
<?php $titre = 'Accueil'; $classe_main = ''; require 'includes/header.php'; ?>
<header class="hero">
  <h1>Es-tu imbatable<br><span>sur la F1 ?</span></h1>
  <p>Pilotes, circuits, records… Teste tes connaissances et grimpe sur le podium du classement !</p>
  <a href="quiz.php" class="btn">🏁 Lancer le quiz</a>
</header>
<section>
  <h2>Explorer</h2>
  <div class="grid">
    <a class="cat" href="quiz.php">
      <div class="icon">🏁</div>
      <h3>Quiz</h3>
      <p>Répondez aux questions et marquez des points.</p>
      <span class="badge">Jouer</span>
    </a>
    <a class="cat" href="pilotes.php">
      <div class="icon">🏎️</div>
      <h3>Pilotes</h3>
      <p>Les fiches de tous les pilotes de l'histoire.</p>
      <span class="badge">Fiches détaillées</span>
    </a>
    <a class="cat" href="classement.php">
      <div class="icon">🏆</div>
      <h3>Classement</h3>
      <p>Comparez-vous aux autres joueurs.</p>
      <span class="badge">Top joueurs</span>
    </a>
  </div>
</section>
<?php require 'includes/footer.php'; ?>
 