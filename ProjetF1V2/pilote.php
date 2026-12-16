<?php
require_once 'includes/auth.php';
$st = db()->prepare('SELECT * FROM driver WHERE id = ?');
$st->execute([$_GET['id'] ?? '']);
$p = $st->fetch();
if (!$p) { http_response_code(404); $titre = 'Introuvable'; require 'includes/header.php'; echo '<h1>Pilote introuvable</h1>'; require 'includes/footer.php'; exit; }

// Numéro porté (dernier connu) : issu de la saison pilote la plus récente
$st = db()->prepare('SELECT driver_number FROM race_data WHERE driver_id = ? AND type = ? AND driver_number IS NOT NULL ORDER BY race_id DESC LIMIT 1');
$st->execute([$p['id'], 'RACE_RESULT']);
$numero = $st->fetchColumn();

// Parcours : une ligne par saison avec le(s) constructeur(s)
$st = db()->prepare('
  SELECT sd.year, sd.position_number, sd.total_race_starts, sd.total_race_wins, sd.total_podiums, sd.total_points,
         GROUP_CONCAT(DISTINCT c.name ORDER BY c.name SEPARATOR ", ") AS equipes
  FROM season_driver sd
  LEFT JOIN season_entrant_driver sed ON sed.year = sd.year AND sed.driver_id = sd.driver_id
  LEFT JOIN constructor c ON c.id = sed.constructor_id
  WHERE sd.driver_id = ?
  GROUP BY sd.year, sd.position_number, sd.total_race_starts, sd.total_race_wins, sd.total_podiums, sd.total_points
  ORDER BY sd.year DESC');
$st->execute([$p['id']]);
$saisons = $st->fetchAll();

$titre = $p['first_name'] . ' ' . $p['last_name']; require 'includes/header.php';
?>
<h1><?= e($p['first_name'] . ' ' . $p['last_name']) ?></h1>
<div class="card">
<dl class="fiche">
  <dt>Numéro</dt><dd><?= e($numero ?: '—') ?></dd>
  <dt>Genre</dt><dd><?= $p['gender'] === 'FEMALE' ? 'Femme' : 'Homme' ?></dd>
  <dt>Naissance</dt><dd><?= e($p['date_of_birth']) ?> (<?= e(pays($p['country_of_birth_country_id'])) ?>)</dd>
  <?php if ($p['date_of_death']): ?><dt>Décès</dt><dd><?= e($p['date_of_death']) ?></dd><?php endif; ?>
  <dt>Nationalité</dt><dd><?= e(pays($p['nationality_country_id'])) ?></dd>
  <dt>Meilleure place en championnat</dt><dd><?= e($p['best_championship_position'] ?? '—') ?></dd>
  <dt>Titres</dt><dd><?= e($p['total_championship_wins'] ?? 0) ?></dd>
  <dt>Courses disputées</dt><dd><?= e($p['total_race_starts'] ?? 0) ?></dd>
  <dt>Victoires</dt><dd><?= e($p['total_race_wins'] ?? 0) ?></dd>
  <dt>Podiums</dt><dd><?= e($p['total_podiums'] ?? 0) ?></dd>
  <dt>Points</dt><dd><?= e($p['total_points'] ?? 0) ?></dd>
  <dt>Pole positions</dt><dd><?= e($p['total_pole_positions'] ?? 0) ?></dd>
  <dt>Grands chelems</dt><dd><?= e($p['total_grand_slams'] ?? 0) ?></dd>
</dl>
</div>
<h2>Parcours par saison</h2>
<div class="table-wrap"><table>
  <tr><th>Saison</th><th>Équipe(s)</th><th>Classement</th><th>Courses</th><th>Victoires</th><th>Podiums</th><th>Points</th></tr>
  <?php foreach ($saisons as $s): ?>
  <tr>
    <td><?= e($s['year']) ?></td><td><?= e($s['equipes'] ?: '—') ?></td><td><?= e($s['position_number'] ?? '—') ?></td>
    <td><?= e($s['total_race_starts']) ?></td><td><?= e($s['total_race_wins']) ?></td><td><?= e($s['total_podiums']) ?></td><td><?= e($s['total_points']) ?></td>
  </tr>
  <?php endforeach; ?>
</table></div>
<?php require 'includes/footer.php'; ?>
