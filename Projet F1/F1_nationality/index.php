<?php
$base = '../'; $classe_main = ''; $titre = 'Quiz : la nationalité des pilotes';
require __DIR__ . '/../includes/header.php';
?>
<section id="quiz" data-quiz="nationalite">
  <h2>Quiz : la nationalité des pilotes</h2>
  <p style="text-align:center;color:#999;margin:-20px 0 30px">Retrouve de quel pays vient chaque pilote.</p>
  <?php if (!$u): ?>
    <p class="erreur" style="max-width:700px;margin:0 auto 20px">⚠ Tu n'es pas connecté : ton score ne sera <strong>pas enregistré</strong> au classement.
      <a href="../login.php">Connexion</a> · <a href="../register.php">Inscription</a></p>
  <?php endif; ?>
  <div class="quiz">
    <div class="quiz-head"><span id="qnum">Question 1/5</span><span class="timer">⏱ <span id="time">15</span>s</span></div>
    <div class="progress"><div id="bar"></div></div>
    <div class="quiz-body" id="quizBody">
      <div class="question" id="question"></div>
      <div class="answers" id="answers"></div>
    </div>
  </div>
</section>
<script src="../F1.js?v=<?= (int)@filemtime(__DIR__ . '/../F1.js') ?>" defer></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>