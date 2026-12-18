<?php
require_once __DIR__ . '/auth.php';

// Nom du dossier de la page de quiz -> identifiant enregistré en base (colonne resultat_quiz.categorie)
const QUIZ_DOSSIERS = [
    'F1_nationality' => 'nationalite',
    'F1_victoire'    => 'victoire',
    'F1_ecurie'      => 'ecurie',
];
// Identifiant -> nom affiché
const QUIZ_NOMS = [
    'nationalite' => 'Nationalité',
    'victoire'    => 'Vainqueur',
    'ecurie'      => 'Écurie',
];

/**
 * Classement des joueurs (tous les quiz ou un seul si $slug est fourni).
 * Tri : points cumulés, puis taux de réussite, puis moins de parties jouées.
 * Les joueurs à égalité de points partagent le même rang.
 */
function classement(?string $slug = null): array {
    $sql = 'SELECT u.id, u.pseudo, SUM(r.score) AS points, COUNT(*) AS parties, MAX(r.score) AS meilleur,
                   ROUND(100 * SUM(r.bonnes_reponses) / SUM(r.total_questions)) AS taux
            FROM resultat_quiz r
            JOIN utilisateur u ON u.id = r.id_utilisateur'
         . ($slug ? ' WHERE r.categorie = ?' : '')
         . ' GROUP BY u.id, u.pseudo
             ORDER BY points DESC, taux DESC, parties ASC, u.pseudo ASC';
    $st = db()->prepare($sql);
    $st->execute($slug ? [$slug] : []);
    $rows = $st->fetchAll();

    $rang = 0; $precedent = null;
    foreach ($rows as $i => &$r) {
        if ($precedent === null || (int)$r['points'] !== $precedent) $rang = $i + 1;
        $precedent = (int)$r['points'];
        $r['rang'] = $rang;
    }
    unset($r);
    return $rows;
}

// Ligne de classement d'un joueur donné (ou null s'il n'a encore jamais joué)
function ligne_joueur(array $rows, int $id): ?array {
    foreach ($rows as $r) if ((int)$r['id'] === $id) return $r;
    return null;
}