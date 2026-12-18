<?php
require_once 'includes/auth.php';
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) { $erreurs[] = 'Session expirée, réessayez.'; }
    $pseudo = trim($_POST['pseudo'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $mdp    = $_POST['mot_de_passe'] ?? '';
    $mdp2   = $_POST['mot_de_passe2'] ?? '';

    if (!preg_match('/^[A-Za-z0-9_\-]{3,30}$/', $pseudo)) $erreurs[] = 'Pseudo : 3 à 30 caractères (lettres, chiffres, _ ou -).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $erreurs[] = 'Adresse e-mail invalide.';
    if (strlen($mdp) < 8) $erreurs[] = 'Le mot de passe doit contenir au moins 8 caractères.';
    if ($mdp !== $mdp2) $erreurs[] = 'Les mots de passe ne correspondent pas.';

    // Vérification de la photo de profil (optionnelle)
    $nomFichierPP = null;
    if (isset($_FILES['pp']) && $_FILES['pp']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['pp']['error'] !== UPLOAD_ERR_OK) {
            $erreurs[] = 'Erreur lors du téléversement de l’image.';
        } elseif ($_FILES['pp']['size'] > 2 * 1024 * 1024) {
            $erreurs[] = 'L’image ne doit pas dépasser 2 Mo.';
        } else {
            $typesAutorises = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
            ];
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($_FILES['pp']['tmp_name']);

            if (!isset($typesAutorises[$mime])) {
                $erreurs[] = 'Format d’image non autorisé (JPG, PNG ou WEBP uniquement).';
            } else {
                $ext = $typesAutorises[$mime];
                $nomFichierPP = 'pp_' . uniqid('', true) . '.' . $ext;
            }
        }
    }

    if (!$erreurs) {
        $st = db()->prepare('SELECT 1 FROM utilisateur WHERE pseudo = ? OR email = ?');
        $st->execute([$pseudo, $email]);
        if ($st->fetch()) {
            $erreurs[] = 'Pseudo ou e-mail déjà utilisé.';
        } else {
            // Déplacer le fichier dans le dossier pp/ s'il a été uploadé
            if ($nomFichierPP !== null) {
                $dossierPP = __DIR__ . '/pp';
                if (!is_dir($dossierPP)) {
                    mkdir($dossierPP, 0755, true);
                }
                if (!move_uploaded_file($_FILES['pp']['tmp_name'], $dossierPP . '/' . $nomFichierPP)) {
                    $erreurs[] = 'Impossible d’enregistrer la photo de profil.';
                }
            }

            if (!$erreurs) {
                // Insertion de l'utilisateur
                $st = db()->prepare('INSERT INTO utilisateur (pseudo, email, mot_de_passe) VALUES (?, ?, ?)');
                $st->execute([$pseudo, $email, password_hash($mdp, PASSWORD_DEFAULT)]);
                $nouvelId = (int)db()->lastInsertId();

                // Insertion de la PP si fournie
                if ($nomFichierPP !== null) {
                    $st = db()->prepare('INSERT INTO pp_utilisateur (id_utilisateur, nom_fichier_image) VALUES (?, ?)');
                    $st->execute([$nouvelId, $nomFichierPP]);
                }

                header('Location: login.php?inscrit=1');
                exit;
            }
        }
    }
}
$titre = 'Inscription'; require 'includes/header.php';
?>
<h1>Inscription</h1>
<?php foreach ($erreurs as $er): ?><p class="erreur"><?= e($er) ?></p><?php endforeach; ?>
<form class="form" method="post" enctype="multipart/form-data">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <input name="pseudo" placeholder="Pseudo" required value="<?= e($_POST['pseudo'] ?? '') ?>">
  <input type="email" name="email" placeholder="E-mail" required value="<?= e($_POST['email'] ?? '') ?>">
  <input type="password" name="mot_de_passe" placeholder="Mot de passe (8 caractères min.)" required>
  <input type="password" name="mot_de_passe2" placeholder="Confirmer le mot de passe" required>
  <label for="pp">Photo de profil (optionnel) :</label>
  <input type="file" id="pp" name="pp" accept="image/jpeg,image/png,image/webp">
  <button type="submit">Créer mon compte</button>
</form>
<?php require 'includes/footer.php'; ?>