<?php
// Quiz « Dans quelle écurie courait tel pilote en telle année ? »
// Questions générées à la volée depuis f1db (tables season_entrant_driver, constructor, driver).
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

    // 1. Des couples (pilote, saison) tirés au hasard.
    //    On ne garde que ceux où le pilote n'a eu QU'UNE écurie cette année-là (pas de remplaçants
    //    ni de pilotes d'essai), pour qu'il n'y ait qu'une seule bonne réponse possible, et qui ont
    //    disputé au moins 3 courses (écarte les engagements isolés, notamment l'Indy 500 de 1950-60).
    $lignes = $pdo->query("
        SELECT t.annee, t.constructor_id, c.name AS ecurie,
               CONCAT(d.first_name, ' ', d.last_name) AS pilote
        FROM (
            SELECT sed.`year` AS annee, sed.driver_id, MIN(sed.constructor_id) AS constructor_id
            FROM season_entrant_driver sed
            JOIN season_driver sd ON sd.`year` = sed.`year` AND sd.driver_id = sed.driver_id
                                 AND sd.total_race_starts >= 3
            WHERE sed.test_driver = 0
            GROUP BY sed.`year`, sed.driver_id
            HAVING COUNT(DISTINCT sed.constructor_id) = 1
        ) t
        JOIN driver d ON d.id = t.driver_id
        JOIN constructor c ON c.id = t.constructor_id
        ORDER BY RAND() LIMIT 20
    ")->fetchAll();

    // Fausses réponses : d'abord les écuries engagées la même saison, puis au hasard
    $stmtSaison = $pdo->prepare("
        SELECT c.name
        FROM season_constructor sc JOIN constructor c ON c.id = sc.constructor_id
        WHERE sc.`year` = ? AND sc.constructor_id <> ? AND sc.total_race_starts >= 3
        ORDER BY RAND() LIMIT 8");
    $stmtHasard = $pdo->prepare("SELECT name FROM constructor WHERE id <> ? ORDER BY RAND() LIMIT 8");

    $quiz = [];
    $dejaVu = [];

    foreach ($lignes as $l) {
        if (count($quiz) >= NB_QUESTIONS) break;
        $cle = $l['pilote'] . $l['annee'];
        if (isset($dejaVu[$cle])) continue;
        $dejaVu[$cle] = true;

        $bonne = $l['ecurie'];
        $mauvaises = [];

        $stmtSaison->execute([$l['annee'], $l['constructor_id']]);
        completer($mauvaises, $stmtSaison->fetchAll(PDO::FETCH_COLUMN), $bonne);
        if (count($mauvaises) < 3) {
            $stmtHasard->execute([$l['constructor_id']]);
            completer($mauvaises, $stmtHasard->fetchAll(PDO::FETCH_COLUMN), $bonne);
        }

        $answers = array_merge([$bonne], $mauvaises);
        shuffle($answers);

        $quiz[] = [
            'q' => "Dans quelle écurie courait " . $l['pilote'] . " en " . $l['annee'] . " ?",
            'a' => $answers,
            'c' => array_search($bonne, $answers, true)
        ];
    }

    echo json_encode($quiz, JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}