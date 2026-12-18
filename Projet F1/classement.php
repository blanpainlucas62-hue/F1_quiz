<?php
require_once 'includes/quiz.php';
$slug = $_GET['categorie'] ?? '';
if (!isset(QUIZ_NOMS[$slug])) $slug = '';

$rows = classement($slug ?: null);   // Charger tous les joueurs est largement suffisant
$u = current_user();
$moi = $u ? ligne_joueur($rows, $u['id']) : null;
$top = array_slice($rows, 0, 50);
$moi_dans_top = $moi && in_array($moi['id'], array_column($top, 'id'));

$titre = 'Classement'; require 'includes/header.php';
?>
<style>
  .pills { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 25px; }
  .pill { padding: 8px 18px; border-radius: 20px; background: var(--grey); color: var(--light);
          text-decoration: none; font-weight: 700; font-size: .9rem; }
  .pill:hover { background: #45455a; }
  .pill.actif { background: var(--red); }
  tr.moi td { background: #2a2a3d; }
  .scroll-x { overflow-x: auto; }
  tr.sep td { text-align: center; color: #777; border: 0; }
</style>

<h1>Classement</h1>
<div class="pills">
  <a class="pill <?= $slug === '' ? 'actif' : '' ?>" href="classement.php">Général</a>
  <?php foreach (QUIZ_NOMS as $cle => $nom): ?>
    <a class="pill <?= $slug === $cle ? 'actif' : '' ?>" href="?categorie=<?= e($cle) ?>"><?= e($nom) ?></a>
  <?php endforeach; ?>
</div>

<?php if (!$rows): ?>
  <p>Aucune partie enregistrée pour l'instant. Seuls les joueurs <strong>connectés</strong> apparaissent au classement.
     <a href="quiz.php">Joue un quiz !</a></p>
<?php else: ?>
  <p>Points = 100 par bonne réponse + bonus de rapidité, cumulés sur toutes tes parties.</p>
  <div class="scroll-x">
  <table>
    <thead><tr><th>#</th><th>Joueur</th><th>Parties</th><th>Meilleur</th><th>Réussite</th><th>Points</th></tr></thead>
    <tbody>
    <?php foreach ($top as $r): ?>
      <tr class="<?= $u && (int)$r['id'] === $u['id'] ? 'moi' : '' ?>">
        <td><?= (int)$r['rang'] ?></td><td><?= e($r['pseudo']) ?></td><td><?= (int)$r['parties'] ?></td>
        <td><?= (int)$r['meilleur'] ?></td><td><?= (int)$r['taux'] ?> %</td><td><?= (int)$r['points'] ?> pts</td>
      </tr>
    <?php endforeach; ?>
    <?php if ($moi && !$moi_dans_top): ?>
      <tr class="sep"><td colspan="6">…</td></tr>
      <tr class="moi">
        <td><?= (int)$moi['rang'] ?></td><td><?= e($moi['pseudo']) ?></td><td><?= (int)$moi['parties'] ?></td>
        <td><?= (int)$moi['meilleur'] ?></td><td><?= (int)$moi['taux'] ?> %</td><td><?= (int)$moi['points'] ?> pts</td>
      </tr>
    <?php endif; ?>
    </tbody>
  </table>
  </div>
<?php endif; ?>
<?php if (!$u): ?><p style="margin-top:20px"><a href="login.php">Connecte-toi</a> pour apparaître dans le classement.</p><?php endif; ?>
<?php require 'includes/footer.php'; ?>