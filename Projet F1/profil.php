<?php
require_once 'includes/quiz.php';
require_login();
$u = current_user();

$erreur_pp = '';
$succes_pp = '';

// Récupérer la photo actuelle de l'utilisateur
$st = db()->prepare('SELECT nom_fichier_image FROM pp_utilisateur WHERE id_utilisateur = ?');
$st->execute([$u['id']]);
$pp = $st->fetch();
$ancienne_pp = $pp['nom_fichier_image'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['changer_pp'])) {
    if (!csrf_check()) {
        $erreur_pp = 'Session expirée, réessayez.';
    } elseif (!isset($_FILES['nouvelle_pp']) || $_FILES['nouvelle_pp']['error'] === UPLOAD_ERR_NO_FILE) {
        $erreur_pp = 'Veuillez sélectionner une image.';
    } elseif ($_FILES['nouvelle_pp']['error'] !== UPLOAD_ERR_OK) {
        $erreur_pp = 'Erreur lors du téléversement de l’image.';
    } elseif ($_FILES['nouvelle_pp']['size'] > 2 * 1024 * 1024) {
        $erreur_pp = 'L’image ne doit pas dépasser 2 Mo.';
    } else {
        $typesAutorises = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($_FILES['nouvelle_pp']['tmp_name']);

        if (!isset($typesAutorises[$mime])) {
            $erreur_pp = 'Format non autorisé (JPG, PNG ou WEBP uniquement).';
        } else {
            $ext = $typesAutorises[$mime];
            $nouveau_nom = 'pp_' . uniqid('', true) . '.' . $ext;
            $dossier_pp = __DIR__ . '/pp';

            if (!is_dir($dossier_pp)) {
                mkdir($dossier_pp, 0755, true);
            }

            if (move_uploaded_file($_FILES['nouvelle_pp']['tmp_name'], $dossier_pp . '/' . $nouveau_nom)) {
                // Mise à jour ou insertion en base de données
                if ($ancienne_pp !== null) {
                    $st = db()->prepare('UPDATE pp_utilisateur SET nom_fichier_image = ? WHERE id_utilisateur = ?');
                    $st->execute([$nouveau_nom, $u['id']]);
                } else {
                    $st = db()->prepare('INSERT INTO pp_utilisateur (id_utilisateur, nom_fichier_image) VALUES (?, ?)');
                    $st->execute([$u['id'], $nouveau_nom]);
                }

                // Suppression de l'ancienne image sur le serveur (hors image par défaut)
                if ($ancienne_pp && $ancienne_pp !== 'default.jpg') {
                    $chemin_ancien = $dossier_pp . '/' . basename($ancienne_pp);
                    if (is_file($chemin_ancien)) {
                        unlink($chemin_ancien);
                    }
                }

                // Mettre à jour la variable pour l'affichage immédiat
                $pp = ['nom_fichier_image' => $nouveau_nom];
                $succes_pp = 'Photo de profil mise à jour.';
            } else {
                $erreur_pp = 'Impossible d’enregistrer la nouvelle image.';
            }
        }
    }
}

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

$st = db()->prepare('SELECT nom_fichier_image FROM pp_utilisateur WHERE id_utilisateur = ?');
$st->execute([$u['id']]);
$pp = $st->fetch();

$moi = ligne_joueur(classement(), $u['id']);

$titre = 'Mon profil'; require 'includes/header.php';
?>

<div class="profil-header">
  <?php if ($pp && !empty($pp['nom_fichier_image'])): ?>
    <img class="profil-pp" src="pp/<?= e($pp['nom_fichier_image']) ?>" alt="Photo de profil">
  <?php else: ?>
    <img class="profil-pp" src="pp/default.jpg" alt="Photo de profil par défaut">
  <?php endif; ?>
  <h1><?= e($u['pseudo']) ?></h1>
</div> 

<?php if ($erreur_pp): ?>
  <p class="erreur"><?= e($erreur_pp) ?></p>
<?php endif; ?>
<?php if ($succes_pp): ?>
  <p class="succes"><?= e($succes_pp) ?></p>
<?php endif; ?>

<div class="card card-pp">
  <?php if ($erreur_pp): ?>
    <p class="erreur"><?= e($erreur_pp) ?></p>
  <?php endif; ?>
  <?php if ($succes_pp): ?>
    <p class="succes"><?= e($succes_pp) ?></p>
  <?php endif; ?>

  <form class="form form-pp" method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="changer_pp" value="1">

    <label for="nouvelle_pp">Changer ma photo de profil (JPG, PNG, WEBP — 2 Mo max)</label>
    <input type="file" id="nouvelle_pp" name="nouvelle_pp" accept="image/jpeg,image/png,image/webp" required>

    <button class="btn" type="submit">Mettre à jour</button>
  </form>
</div>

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