<?php
require_once 'includes/quiz.php';
require_login();
$u = current_user();

$st = db()->prepare('SELECT categorie, COUNT(*) AS parties, SUM(score) AS points, MAX(score) AS meilleur, ROUND(AVG(score)) AS moyen,
                            ROUND(100 * SUM(bonnes_reponses) / SUM(total_questions)) AS taux
                     FROM resultat_quiz WHERE id_utilisateur = ? GROUP BY categorie');
$st->execute([$u['id']]);
$par_quiz = $st->fetchAll();

$st = db()->prepare('SELECT COUNT(*) AS parties, SUM(score) AS points, MAX(score) AS meilleur, ROUND(AVG(score)) AS moyen,
                            ROUND(100 * SUM(bonnes_reponses) / SUM(total_questions)) AS taux
                     FROM resultat_quiz WHERE id_utilisateur = ?');
$st->execute([$u['id']]);
$g = $st->fetch();

$st = db()->prepare('SELECT categorie, bonnes_reponses, total_questions, score, temps_secondes, date_participation
                     FROM resultat_quiz WHERE id_utilisateur = ? ORDER BY date_participation DESC, id DESC LIMIT 10');
$st->execute([$u['id']]);
$dernieres = $st->fetchAll();

$moi = ligne_joueur(classement(), $u['id']);

$titre = 'Mon profil'; require 'includes/header.php';
?>
<h1><?= e($u['pseudo']) ?></h1>
<?php if ((int)$g['parties'] === 0): ?>
  <div class="card"><p>Tu n'as pas encore joué. <a href="quiz.php">Lance ton premier quiz !</a></p></div>
<?php else: ?>
  <div class="card">
    <dl class="fiche">
      <dt>Classement général</dt><dd>n°<?= (int)$moi['rang'] ?></dd>
      <dt>Points cumulés</dt><dd><?= (int)$g['points'] ?></dd>
      <dt>Parties jouées</dt><dd><?= (int)$g['parties'] ?></dd>
      <dt>Meilleur score</dt><dd><?= (int)$g['meilleur'] ?></dd>
      <dt>Score moyen</dt><dd><?= (int)$g['moyen'] ?></dd>
      <dt>Taux de réussite</dt><dd><?= (int)$g['taux'] ?> %</dd>
    </dl>
  </div>

  <h2>Par quiz</h2>
  <div class="table-wrap"><table>
    <tr><th>Quiz</th><th>Parties</th><th>Meilleur</th><th>Moyen</th><th>Réussite</th><th>Points</th></tr>
    <?php foreach ($par_quiz as $r): ?>
    <tr><td><?= e(QUIZ_NOMS[$r['categorie']] ?? $r['categorie']) ?></td><td><?= (int)$r['parties'] ?></td>
        <td><?= (int)$r['meilleur'] ?></td><td><?= (int)$r['moyen'] ?></td><td><?= (int)$r['taux'] ?> %</td><td><?= (int)$r['points'] ?></td></tr>
    <?php endforeach; ?>
  </table></div>

  <h2>Dernières parties</h2>
  <div class="table-wrap"><table>
    <tr><th>Date</th><th>Quiz</th><th>Résultat</th><th>Durée</th><th>Score</th></tr>
    <?php foreach ($dernieres as $r): ?>
    <tr><td><?= e(date('d/m/Y H:i', strtotime($r['date_participation']))) ?></td>
        <td><?= e(QUIZ_NOMS[$r['categorie']] ?? $r['categorie']) ?></td>
        <td><?= (int)$r['bonnes_reponses'] ?>/<?= (int)$r['total_questions'] ?></td>
        <td><?= (int)$r['temps_secondes'] ?> s</td><td><?= (int)$r['score'] ?></td></tr>
    <?php endforeach; ?>
  </table></div>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
