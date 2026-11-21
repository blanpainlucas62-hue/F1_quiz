<?php
header('Content-Type: application/json; charset=utf-8');

$host = '127.0.0.1';
$dbname = 'f1';
$user = 'root';
$pass = ''; // Mets ton mot de passe si tu en as un

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    // 1. Récupérer 5 questions au hasard depuis la table 'question'
    $stmtQ = $pdo->query("SELECT id, first_name, last_name FROM `question_driver_nationality` ORDER BY RAND() LIMIT 5");
    $rowsQ = $stmtQ->fetchAll();

    $quiz = [];

    // Préparation de la requête pour récupérer les réponses liées
    $stmtR = $pdo->prepare("SELECT `reponse`, `est_correcte` FROM `reponse_driver_nationality` WHERE `question_id` = ? ORDER BY RAND()");

    foreach ($rowsQ as $q) {
        $stmtR->execute([$q['id']]);
        $rowsR = $stmtR->fetchAll();

        // On ignore la question si elle n'a pas au moins 2 réponses en base
        if (count($rowsR) < 2) continue;

        $answers = [];
        $correctIndex = 0;

        foreach ($rowsR as $index => $r) {
            $answers[] = $r['reponse'];
            if ((int)$r['est_correcte'] === 1) {
                $correctIndex = $index;
            }
        }

        // Intitulé de la question construit à partir de first_name et last_name
        $intitule = trim($q['first_name'] . ' ' . $q['last_name']);
        $intitule = "Quelle est la nationalité de " . $intitule . " ?";
        // Si ce sont des noms de pilotes (ex: questions sur leur nationalité, écurie, etc.), tu peux préfixer ici si besoin :
        // $intitule = "Question sur " . $intitule . " :";

        $quiz[] = [
            'q' => $intitule,
            'a' => $answers,
            'c' => $correctIndex
        ];
    }

    echo json_encode($quiz);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}