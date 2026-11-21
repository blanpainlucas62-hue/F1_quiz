<?php
require_once 'includes/auth.php';
$par_page = 60;
$page = max(1, (int)($_GET['page'] ?? 1));
$lettre = strtoupper(substr($_GET['lettre'] ?? '', 0, 1));
$where = ''; $params = [];
if (preg_match('/^[A-Z]$/', $lettre)) { $where = 'WHERE last_name LIKE ?'; $params[] = $lettre . '%'; }

$st = db()->prepare("SELECT COUNT(*) FROM driver $where");
$st->execute($params);
$total = (int)$st->fetchColumn();
$pages = max(1, (int)ceil($total / $par_page));
$page = min($page, $pages);

// LIMIT/OFFSET sont des entiers castés : sûrs à injecter (PDO ne les accepte pas toujours en paramètre).
$limit = (int)$par_page; $offset = (int)(($page - 1) * $par_page);
$st = db()->prepare("SELECT id, first_name, last_name FROM driver $where ORDER BY last_name, first_name LIMIT $limit OFFSET $offset");
$st->execute($params);
$pilotes = $st->fetchAll();

$titre = 'Pilotes'; require 'includes/header.php';
?>
<h1>Pilotes (<?= $total ?>)</h1>
<p>
  <?php foreach (range('A', 'Z') as $l): ?>
    <a href="?lettre=<?= $l ?>"><?= $l ?></a>
  <?php endforeach; ?>
  · <a href="pilotes.php">Tous</a>
</p>
<ul class="liste-pilotes">
  <?php foreach ($pilotes as $p): ?>
    <li><a href="pilote.php?id=<?= e(urlencode($p['id'])) ?>"><?= e($p['first_name'] . ' ' . $p['last_name']) ?></a></li>
  <?php endforeach; ?>
</ul>
<div class="pagination">
  <?php if ($page > 1): ?><a class="btn" href="?lettre=<?= e($lettre) ?>&page=<?= $page - 1 ?>">← Précédent</a><?php endif; ?>
  <span>Page <?= $page ?> / <?= $pages ?></span>
  <?php if ($page < $pages): ?><a class="btn" href="?lettre=<?= e($lettre) ?>&page=<?= $page + 1 ?>">Suivant →</a><?php endif; ?>
</div>
<?php require 'includes/footer.php'; ?>
