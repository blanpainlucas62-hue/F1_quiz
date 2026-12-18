<?php
require_once 'includes/auth.php';
$st = db()->prepare('SELECT * FROM circuit WHERE id = ?');
$st->execute([$_GET['id'] ?? '']);
$p = $st->fetch();
if (!$p) { http_response_code(404); $titre = 'Introuvable'; require 'includes/header.php'; echo '<h1>Circuit introuvable</h1>'; require 'includes/footer.php'; exit; }

// Numéro porté (dernier connu) : issu de la saison pilote la plus récente
$st = db()->prepare('SELECT DISTINCT race_id FROM race_data WHERE race_id = ? AND type = ? ORDER BY race_id DESC LIMIT 1');
$st->execute([$p['id'], 'RACE_RESULT']);
$numero = $st->fetchColumn();


$titre = $p['full_name'] ; require 'includes/header.php';
?>
<h1><?= e($p['full_name']) ?></h1>
<div class="card">
<dl class="fiche">
  <dt>Type</dt><dd><?= e($p['type']) ?></dd>
  <dt>Lieu</dt><dd><?= e($p['place_name']) ?></dd>
  <dt>Pays</dt><dd><?= e($p['country_id']) ?></dd>
  <dt>Longeur</dt><dd><?= e($p['length']) ?></dd>
  <dt>Nombre de virages</dt><dd><?= e($p['turn']) ?></dd>
  <dt>Nombre d'occurences</dt><dd><?= e($p['total_races_held']) ?></dd>
</dl>
<?php require 'includes/footer.php'; ?>
