<?php
// Quiz « Quelle est la nationalité de tel pilote ? »
// Questions générées à la volée depuis f1db (table driver) : plus besoin des tables
// question_driver_nationality / reponse_driver_nationality.
header('Content-Type: application/json; charset=utf-8');

$host = '127.0.0.1';
$dbname = 'f1';
$user = 'root';
$pass = ''; // Mets ton mot de passe si tu en as un

const NB_QUESTIONS = 5;
const MIN_DEPARTS = 10; // on ne pose que sur des pilotes ayant disputé au moins 10 courses (pas d'inconnus)

// identifiant f1db => [masculin, féminin]
const NATIONALITES = [
    'united-kingdom' => ['britannique', 'britannique'],
    'united-states-of-america' => ['américain', 'américaine'],
    'italy' => ['italien', 'italienne'],
    'france' => ['français', 'française'],
    'germany' => ['allemand', 'allemande'],
    'brazil' => ['brésilien', 'brésilienne'],
    'switzerland' => ['suisse', 'suisse'],
    'argentina' => ['argentin', 'argentine'],
    'japan' => ['japonais', 'japonaise'],
    'belgium' => ['belge', 'belge'],
    'australia' => ['australien', 'australienne'],
    'south-africa' => ['sud-africain', 'sud-africaine'],
    'spain' => ['espagnol', 'espagnole'],
    'netherlands' => ['néerlandais', 'néerlandaise'],
    'canada' => ['canadien', 'canadienne'],
    'austria' => ['autrichien', 'autrichienne'],
    'sweden' => ['suédois', 'suédoise'],
    'new-zealand' => ['néo-zélandais', 'néo-zélandaise'],
    'finland' => ['finlandais', 'finlandaise'],
    'mexico' => ['mexicain', 'mexicaine'],
    'ireland' => ['irlandais', 'irlandaise'],
    'denmark' => ['danois', 'danoise'],
    'russia' => ['russe', 'russe'],
    'venezuela' => ['vénézuélien', 'vénézuélienne'],
    'monaco' => ['monégasque', 'monégasque'],
    'uruguay' => ['uruguayen', 'uruguayenne'],
    'portugal' => ['portugais', 'portugaise'],
    'colombia' => ['colombien', 'colombienne'],
    'zimbabwe' => ['zimbabwéen', 'zimbabwéenne'],
    'india' => ['indien', 'indienne'],
    'estonia' => ['estonien', 'estonienne'],
    'thailand' => ['thaïlandais', 'thaïlandaise'],
    'china' => ['chinois', 'chinoise'],
    'malaysia' => ['malaisien', 'malaisienne'],
    'indonesia' => ['indonésien', 'indonésienne'],
    'czechia' => ['tchèque', 'tchèque'],
    'israel' => ['israélien', 'israélienne'],
    'hungary' => ['hongrois', 'hongroise'],
    'poland' => ['polonais', 'polonaise'],
    'morocco' => ['marocain', 'marocaine'],
    'hong-kong' => ['hongkongais', 'hongkongaise'],
    'chile' => ['chilien', 'chilienne'],
    'liechtenstein' => ['liechtensteinois', 'liechtensteinoise'],
];

// Libellé français d'un pays ; si l'identifiant est inconnu on affiche l'identifiant mis en forme.
function libelle(string $id, bool $femme): string {
    $texte = isset(NATIONALITES[$id]) ? NATIONALITES[$id][$femme ? 1 : 0] : ucwords(str_replace('-', ' ', $id));
    // Première lettre en majuscule (compatible accents si l'extension mbstring est active)
    if (function_exists('mb_strtoupper')) {
        return mb_strtoupper(mb_substr($texte, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($texte, 1, null, 'UTF-8');
    }
    return ucfirst($texte);
}

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    // 1. Pilotes tirés au hasard
    $stmt = $pdo->prepare("
        SELECT CONCAT(first_name, ' ', last_name) AS nom, gender,
               nationality_country_id AS pays, second_nationality_country_id AS pays2
        FROM driver
        WHERE total_race_starts >= ?
        ORDER BY RAND() LIMIT 5");
    $stmt->bindValue(1, MIN_DEPARTS, PDO::PARAM_INT);
    $stmt->execute();
    $pilotes = $stmt->fetchAll();

    // 2. Fausses réponses : d'autres pays représentés en F1, sauf le(s) pays du pilote
    //    (un pilote à double nationalité n'a pas de fausse réponse qui soit en fait correcte)
    $stmtPays = $pdo->prepare("
        SELECT nationality_country_id AS pays
        FROM driver
        WHERE total_race_starts >= ? AND nationality_country_id NOT IN (?, ?)
        GROUP BY nationality_country_id
        ORDER BY RAND() LIMIT 3");

    $quiz = [];
    foreach ($pilotes as $p) {
        $femme = $p['gender'] === 'FEMALE';
        $exclus = [$p['pays'], $p['pays2'] ?? $p['pays']];

        $stmtPays->bindValue(1, MIN_DEPARTS, PDO::PARAM_INT);
        $stmtPays->bindValue(2, $exclus[0]);
        $stmtPays->bindValue(3, $exclus[1]);
        $stmtPays->execute();
        $autres = $stmtPays->fetchAll(PDO::FETCH_COLUMN);
        if (count($autres) < 3) continue;

        $bonne = libelle($p['pays'], $femme);
        $answers = [$bonne];
        foreach ($autres as $id) $answers[] = libelle($id, $femme);
        $answers = array_values(array_unique($answers));
        if (count($answers) < 4) continue;
        shuffle($answers);

        $quiz[] = [
            'q' => "Quelle est la nationalité de " . trim($p['nom']) . " ?",
            'a' => $answers,
            'c' => array_search($bonne, $answers, true)
        ];
    }

    echo json_encode($quiz, JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}