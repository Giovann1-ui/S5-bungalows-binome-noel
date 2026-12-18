<?php
declare(strict_types=1);

// Lancer : php test.php   (depuis la racine du projet)
require __DIR__ . '/vendor/autoload.php';

use Bungalows\Sejour;
use Bungalows\Base;
use Bungalows\Controller\DevisController;

$ylang   = ['id' => 1, 'nom' => 'Ylang',   'capacite' => 2];
$vanille = ['id' => 2, 'nom' => 'Vanille', 'capacite' => 4];

$echecs = 0;

/**
 * @param int|null $attendu nombre de refus attendus
 * @param string[] $motsCles textes que les refus doivent contenir (facultatif)
 */
function verifier(string $titre, array $erreurs, int $attendu, array $motsCles = []): void
{
    global $echecs;
    $ok = count($erreurs) === $attendu;
    foreach ($motsCles as $mot) {
        $trouve = false;
        foreach ($erreurs as $e) {
            if (stripos($e, $mot) !== false) {
                $trouve = true;
            }
        }
        $ok = $ok && $trouve;
    }
    if (!$ok) {
        $echecs++;
    }
    echo ($ok ? '[OK]   ' : '[ECHEC] ') . $titre;
    if (!$ok) {
        echo '  -> ' . count($erreurs) . ' refus : ' . implode(' | ', $erreurs);
    }
    echo PHP_EOL;
}

// --- Jeux d'essai du sujet (niveau 1) ---
verifier('Ylang 2/1 : refus capacite',
    Sejour::erreurs($ylang, '2027-02-10', '2027-02-13', 2, 1), 1, ['capacit']);

verifier('Vanille 2/4 : accepte (2 + 2 = 4 places)',
    Sejour::erreurs($vanille, '2027-02-10', '2027-02-13', 2, 4), 0);

verifier('Vanille 2/5 : refus capacite (2 + 3 = 5)',
    Sejour::erreurs($vanille, '2027-02-10', '2027-02-13', 2, 5), 1, ['capacit']);

verifier('Vanille 0/1 : refus adulte',
    Sejour::erreurs($vanille, '2027-02-10', '2027-02-13', 0, 1), 1, ['adulte']);

verifier('Vanille 10 fev -> 13 mars (31 nuits) : refus duree',
    Sejour::erreurs($vanille, '2027-02-10', '2027-03-13', 2, 0), 1, ['long']);

// --- Cas limites ---
verifier('Exactement 30 nuits : accepte',
    Sejour::erreurs($vanille, '2027-02-10', '2027-03-12', 2, 0), 0);

verifier('31 nuits : refus',
    Sejour::erreurs($vanille, '2027-02-10', '2027-03-13', 2, 0), 1);

verifier('0 adulte + 6 enfants : un seul refus (3 places <= 4)',
    Sejour::erreurs($vanille, '2027-02-10', '2027-02-13', 0, 6), 1, ['adulte']);

verifier('0 adulte + 10 enfants : deux refus cumules (adulte et capacite)',
    Sejour::erreurs($vanille, '2027-02-10', '2027-02-13', 0, 10), 2, ['adulte', 'capacit']);

verifier('Plus de 30 nuits + 0 adulte : deux refus cumules',
    Sejour::erreurs($vanille, '2027-02-10', '2027-03-13', 0, 0), 2, ['long', 'adulte']);

verifier('Ylang 1 adulte + 2 enfants : accepte (1 + 1 = 2)',
    Sejour::erreurs($ylang, '2027-02-10', '2027-02-13', 1, 2), 0);

verifier('Ylang 1 adulte + 3 enfants : refus (1 + 2 = 3)',
    Sejour::erreurs($ylang, '2027-02-10', '2027-02-13', 1, 3), 1, ['capacit']);

verifier('Date fausse (30 fevrier) : refus, sans plantage',
    Sejour::erreurs($vanille, '2027-02-30', '2027-03-04', 2, 0), 1, ['invalide']);

verifier('Bungalow inconnu : refus',
    Sejour::erreurs(null, '2027-02-10', '2027-02-13', 2, 0), 1, ['inconnu']);

// --- R7 : durée minimale selon les nuits du séjour ---
$db = Base::enMemoire();
$db->exec(file_get_contents(__DIR__ . '/seed.sql'));
$demande = static function (string $arrivee, string $depart): array {
    return [
        'id_bungalow' => 2,
        'nom_client' => 'Test',
        'email' => 'test@exemple.mg',
        'arrivee' => $arrivee,
        'depart' => $depart,
        'adultes' => 2,
        'enfants' => 0,
    ];
};
$erreursDevis = static function (string $arrivee, string $depart) use ($db, $demande): array {
    return DevisController::calculer($demande($arrivee, $depart), '2026-12-18', $db)['erreurs'];
};

verifier('R7 : 4 nuits à Noël refusées (minimum 5)',
    $erreursDevis('2027-12-24', '2027-12-28'), 1, ['5 nuits']);

verifier('R7 : le 1er janvier compte dans la période de 5 nuits',
    $erreursDevis('2027-12-29', '2028-01-02'), 1, ['5 nuits']);

verifier('R7 : 5 nuits incluant Noël acceptées',
    $erreursDevis('2027-12-24', '2027-12-29'), 0);

verifier('R7 : 2 nuits dont une en haute saison refusées (minimum 3)',
    $erreursDevis('2027-07-14', '2027-07-16'), 1, ['3 nuits']);

verifier('R7 : 3 nuits en haute saison acceptées',
    $erreursDevis('2027-07-14', '2027-07-17'), 0);

verifier('R7 : une nuit en basse saison acceptée',
    $erreursDevis('2027-04-30', '2027-05-01'), 0);

$db->exec("INSERT INTO fermeture (id_bungalow, debut, fin) VALUES (2, '2027-07-15', '2027-07-18')");
verifier('R7 + R2 : refus minimum et fermeture affichés ensemble',
    $erreursDevis('2027-07-14', '2027-07-16'), 2, ['3 nuits', 'fermé']);

echo PHP_EOL . ($echecs === 0 ? 'Tous les tests passent.' : "$echecs test(s) en echec.") . PHP_EOL;
exit($echecs === 0 ? 0 : 1);
