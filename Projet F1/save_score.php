<?php
// Enregistre le résultat d'une partie pour le joueur connecté.
// Appelé par F1.js en fin de quiz (fetch JSON). Le score est recalculé ICI, jamais pris tel quel du navigateur.
ini_set('display_errors', '0');
require_once 'includes/quiz.php';
header('Content-Type: application/json; charset=utf-8');

function reponse(int $code, array $data): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Un formulaire venant d'un autre site ne peut pas envoyer du JSON : cette vérification sert de protection CSRF.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) {
    reponse(400, ['error' => 'Requête invalide.']);
}
$u = current_user();
if (!$u) reponse(401, ['error' => 'non_connecte']);

$d = json_decode(file_get_contents('php://input'), true);
if (!is_array($d)) reponse(400, ['error' => 'Données illisibles.']);

$cat    = is_string($d['categorie'] ?? null) ? $d['categorie'] : '';
$slug   = isset(QUIZ_NOMS[$cat]) ? $cat : (QUIZ_DOSSIERS[$cat] ?? null);
$bonnes = filter_var($d['bonnes'] ?? null, FILTER_VALIDATE_INT);
$total  = filter_var($d['total']  ?? null, FILTER_VALIDATE_INT);
$bonus  = filter_var($d['bonus']  ?? null, FILTER_VALIDATE_INT);
$duree  = filter_var($d['duree']  ?? null, FILTER_VALIDATE_INT);

if ($slug === null || $bonnes === false || $total === false || $bonus === false || $duree === false
    || $total < 1 || $total > 20 || $bonnes < 0 || $bonnes > $total || $bonus < 0 || $duree < 0) {
    reponse(400, ['error' => 'Résultat invalide.']);
}

try {
    // Une partie dure au moins quelques secondes : on limite à un enregistrement toutes les 5 secondes par session.
    if (time() - ($_SESSION['dernier_score'] ?? 0) < 5) reponse(429, ['error' => 'Trop rapide, réessaie dans un instant.']);
    $_SESSION['dernier_score'] = time();

    // Bonus rapidité plafonné (aucun bonus sans bonne réponse) ; durée plafonnée à 1 h
    $bonus  = $bonnes === 0 ? 0 : min($bonus, $bonnes * 120);
    $duree  = min($duree, 3600);
    $points = $bonnes * 100 + $bonus;

    $st = db()->prepare('INSERT INTO resultat_quiz (id_utilisateur, categorie, difficulte, bonnes_reponses, total_questions, score, temps_secondes)
                         VALUES (?, ?, ?, ?, ?, ?, ?)');
    $st->execute([$u['id'], $slug, 'moyen', $bonnes, $total, $points, $duree]);

    $moi = ligne_joueur(classement(), $u['id']);
    reponse(200, [
        'ok'           => true,
        'score'        => $points,
        'rang'         => (int)$moi['rang'],
        'total_points' => (int)$moi['points'],
    ]);
} catch (Throwable $e) {
    error_log('save_score: ' . $e->getMessage());
    reponse(500, ['error' => "Erreur du serveur lors de l'enregistrement (voir diagnostic.php)."]);
}