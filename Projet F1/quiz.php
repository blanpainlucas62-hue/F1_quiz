<?php
$titre = 'Quiz'; $classe_main = ''; require 'includes/header.php';

$quiz = [
    ['dossier' => 'F1_nationality', 'icone' => '🌍', 'nom' => 'Nationalité', 'desc' => 'De quel pays vient ce pilote ?',                     'badge' => 'Pilotes'],
    ['dossier' => 'F1_victoire',    'icone' => '🏁', 'nom' => 'Vainqueur',   'desc' => 'Qui a gagné tel Grand Prix, telle année ?',          'badge' => '1 100+ courses'],
    ['dossier' => 'F1_ecurie',      'icone' => '🔧', 'nom' => 'Écurie',      'desc' => 'Dans quelle écurie courait ce pilote, telle année ?', 'badge' => '1 700+ cas'],
];
// Cherche la page du quiz dans son dossier : index.php en priorité, sinon un fichier .html
foreach ($quiz as &$q) {
    $dir = __DIR__ . '/' . $q['dossier'];
    if (is_file($dir . '/index.php')) {
        $q['lien'] = $q['dossier'] . '/index.php';
    } else {
        $fichiers = glob($dir . '/*.html');
        $q['lien'] = $fichiers ? $q['dossier'] . '/' . rawurlencode(basename($fichiers[0])) : null;
    }
}
unset($q);
?>
<section>
  <h2>Choisis ton quiz</h2>
  <div class="grid">
    <?php foreach ($quiz as $q): ?>
      <?php if ($q['lien']): ?>
        <a class="cat" href="<?= e($q['lien']) ?>">
          <div class="icon"><?= $q['icone'] ?></div>
          <h3><?= e($q['nom']) ?></h3>
          <p><?= e($q['desc']) ?></p>
          <span class="badge"><?= e($q['badge']) ?></span>
        </a>
      <?php else: ?>
        <div class="cat" style="opacity:.45;cursor:not-allowed">
          <div class="icon"><?= $q['icone'] ?></div>
          <h3><?= e($q['nom']) ?></h3>
          <p>Page introuvable : le dossier <code><?= e($q['dossier']) ?></code> doit contenir un fichier index.php.</p>
        </div>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>
</section>
<?php require 'includes/footer.php'; ?>