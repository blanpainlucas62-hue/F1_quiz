<?php
// Quiz « Quel pilote a remporté tel Grand Prix en telle année ? »
// Questions générées à la volée depuis f1db (tables race, grand_prix, race_data, driver).
header('Content-Type: application/json; charset=utf-8');

$host = '127.0.0.1';
$dbname = 'f1';
$user = 'root';
$pass = ''; // Mets ton mot de passe si tu en as un

const NB_QUESTIONS = 5;

// Complète la liste des mauvaises réponses avec des noms uniques, différents de la bonne réponse.
function completer(array &$mauvaises, array $noms, string $bonne): void {
    foreach ($noms as $nom) {
        if (count($mauvaises) >= 3) return;
        if ($nom !== $bonne && !in_array($nom, $mauvaises, true)) $mauvaises[] = $nom;
    }
}

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    // 1. Des courses tirées au hasard avec leur vainqueur (on en prend plus que nécessaire pour éviter les doublons)
    $courses = $pdo->query("
        SELECT r.id AS race_id, r.`year` AS annee, gp.full_name AS gp,
               rd.driver_id, CONCAT(d.first_name, ' ', d.last_name) AS gagnant
        FROM race r
        JOIN grand_prix gp ON gp.id = r.grand_prix_id
        JOIN race_data rd ON rd.race_id = r.id AND rd.type = 'RACE_RESULT' AND rd.position_number = 1
        JOIN driver d ON d.id = rd.driver_id
        WHERE gp.id <> 'indianapolis' -- Indy 500 (1950-60) : vainqueurs trop obscurs pour un quiz F1
        ORDER BY RAND() LIMIT 20
    ")->fetchAll();

    // Fausses réponses : d'abord les autres pilotes de la course, puis de la saison, puis au hasard
    $stmtCourse = $pdo->prepare("
        SELECT CONCAT(d.first_name, ' ', d.last_name) AS nom
        FROM race_data rd JOIN driver d ON d.id = rd.driver_id
        WHERE rd.race_id = ? AND rd.type = 'RACE_RESULT' AND rd.driver_id <> ?
        ORDER BY RAND() LIMIT 8");
    $stmtSaison = $pdo->prepare("
        SELECT CONCAT(d.first_name, ' ', d.last_name) AS nom
        FROM season_driver sd JOIN driver d ON d.id = sd.driver_id
        WHERE sd.`year` = ? AND sd.driver_id <> ?
        ORDER BY RAND() LIMIT 8");
    $stmtHasard = $pdo->prepare("
        SELECT CONCAT(first_name, ' ', last_name) AS nom
        FROM driver WHERE id <> ? ORDER BY RAND() LIMIT 8");

    $quiz = [];
    $dejaVu = [];

    foreach ($courses as $c) {
        if (count($quiz) >= NB_QUESTIONS) break;
        if (isset($dejaVu[$c['race_id']])) continue; // même course déjà posée (voiture partagée)
        $dejaVu[$c['race_id']] = true;

        $bonne = $c['gagnant'];
        $mauvaises = [];

        $stmtCourse->execute([$c['race_id'], $c['driver_id']]);
        completer($mauvaises, $stmtCourse->fetchAll(PDO::FETCH_COLUMN), $bonne);
        if (count($mauvaises) < 3) {
            $stmtSaison->execute([$c['annee'], $c['driver_id']]);
            completer($mauvaises, $stmtSaison->fetchAll(PDO::FETCH_COLUMN), $bonne);
        }
        if (count($mauvaises) < 3) {
            $stmtHasard->execute([$c['driver_id']]);
            completer($mauvaises, $stmtHasard->fetchAll(PDO::FETCH_COLUMN), $bonne);
        }

        $answers = array_merge([$bonne], $mauvaises);
        shuffle($answers);

        $quiz[] = [
            'q' => "Quel pilote a remporté le " . $c['gp'] . " en " . $c['annee'] . " ?",
            'a' => $answers,
            'c' => array_search($bonne, $answers, true)
        ];
    }

    echo json_encode($quiz, JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}