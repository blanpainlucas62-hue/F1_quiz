<?php
require_once 'includes/auth.php';
$q = trim($_GET['q'] ?? '');
$res = ['pilotes' => [], 'constructeurs' => [], 'circuits' => []];
if (strlen($q) >= 2) {
    // Échappe les jokers LIKE saisis par l'utilisateur
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $st = db()->prepare("SELECT id, CONCAT(first_name,' ',last_name) AS nom FROM driver WHERE CONCAT(first_name,' ',last_name) LIKE ? ORDER BY last_name LIMIT 20");
    $st->execute([$like]); $res['pilotes'] = $st->fetchAll();
    $st = db()->prepare('SELECT id, name AS nom FROM constructor WHERE name LIKE ? ORDER BY name LIMIT 20');
    $st->execute([$like]); $res['constructeurs'] = $st->fetchAll();
    $st = db()->prepare('SELECT id, full_name AS nom FROM circuit WHERE full_name LIKE ? ORDER BY full_name LIMIT 20');
    $st->execute([$like]); $res['circuits'] = $st->fetchAll();
}
$titre = 'Recherche'; require 'includes/header.php';
?>
<h1>Recherche : « <?= e($q) ?> »</h1>
<?php if (strlen($q) < 2): ?><p>Saisissez au moins 2 caractères.</p><?php endif; ?>
<?php foreach (['pilotes' => 'pilote', 'constructeurs' => 'constructeur', 'circuits' => 'circuit'] as $cle => $page): if ($res[$cle]): ?>
  <h2><?= ucfirst($cle) ?></h2>
  <ul class="liste-pilotes">
    <?php foreach ($res[$cle] as $r): ?>
      <li><a href="<?= $page ?>.php?id=<?= e(urlencode($r['id'])) ?>"><?= e($r['nom']) ?></a></li>
    <?php endforeach; ?>
  </ul>
<?php endif; endforeach; ?>
<?php require 'includes/footer.php'; ?>
