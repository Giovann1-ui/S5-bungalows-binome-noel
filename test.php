<?php
declare(strict_types=1);

// Lancer : php test.php   (depuis la racine du projet)
require __DIR__ . '/vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Paiement;
use Bungalows\Remise;
use Bungalows\Reservation;
use Bungalows\Sejour;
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

// =====================================================================
// Niveau 2 : Remise (R8, R9, R10) et Paiement (R11, R12)
// =====================================================================

/** Compare une valeur obtenue à la valeur attendue. */
function egal(string $titre, mixed $obtenu, mixed $attendu): void
{
    global $echecs;
    $ok = $obtenu === $attendu;
    if (!$ok) {
        $echecs++;
    }
    echo ($ok ? '[OK]   ' : '[ECHEC] ') . $titre;
    if (!$ok) {
        echo '  -> obtenu ' . json_encode($obtenu, JSON_UNESCAPED_UNICODE)
            . ', attendu ' . json_encode($attendu, JSON_UNESCAPED_UNICODE);
    }
    echo PHP_EOL;
}

echo PHP_EOL . '--- Remise : sejours termines (base en memoire + seed.sql) ---' . PHP_EOL;
$db = Base::enMemoire();
$db->exec(file_get_contents(__DIR__ . '/seed.sql'));
$jour = '2026-12-18';

egal('Rakoto : 2 sejours termines (celui de janvier 2027 est futur)',
    Remise::compterSejoursTermines($db, 'rakoto@exemple.mg', $jour), 2);
egal('Faly : 5 sejours termines (celui de fevrier 2027 est futur)',
    Remise::compterSejoursTermines($db, 'faly@exemple.mg', $jour), 5);
egal('Rasoa : 0 sejour termine',
    Remise::compterSejoursTermines($db, 'rasoa@exemple.mg', $jour), 0);
egal('Client inconnu : 0',
    Remise::compterSejoursTermines($db, 'inconnu@exemple.mg', $jour), 0);
egal('Courriel avec espaces et majuscules ignores',
    Remise::compterSejoursTermines($db, '  RAKOTO@Exemple.MG ', $jour), 2);
egal('Date du jour plus tard : le sejour de janvier 2027 compte (3)',
    Remise::compterSejoursTermines($db, 'rakoto@exemple.mg', '2027-01-14'), 3);
egal('Depart le jour meme compte comme termine',
    Remise::compterSejoursTermines($db, 'rakoto@exemple.mg', '2026-03-05'), 1);

$db->exec("UPDATE reservation SET statut = 'ANNULEE' WHERE email = 'faly@exemple.mg' AND depart = '2026-09-10'");
egal('Un sejour annule ne compte pas (Faly passe a 4)',
    Remise::compterSejoursTermines($db, 'faly@exemple.mg', $jour), 4);

echo PHP_EOL . '--- Remise : pourcentages (R8, R9) ---' . PHP_EOL;
egal('6 nuits : 0 %', Remise::pourcentageDuree(6), 0);
egal('7 nuits : 10 %', Remise::pourcentageDuree(7), 10);
egal('13 nuits : 10 %', Remise::pourcentageDuree(13), 10);
egal('14 nuits : 15 %', Remise::pourcentageDuree(14), 15);
egal('1 sejour : 0 %', Remise::pourcentageFidelite(1, false), 0);
egal('2 sejours : 5 %', Remise::pourcentageFidelite(2, false), 5);
egal('4 sejours : 5 %', Remise::pourcentageFidelite(4, false), 5);
egal('5 sejours : 8 %', Remise::pourcentageFidelite(5, false), 8);
egal('Haute saison : fidelite non applicable (0 %)', Remise::pourcentageFidelite(5, true), 0);

echo PHP_EOL . '--- Remise : choix de la plus forte (R10) ---' . PHP_EOL;
egal('Aucune remise', Remise::choisir(3, 0, false), ['type' => 'aucune', 'pourcentage' => 0]);
egal('B : 7 nuits, inconnu -> longue duree 10 %',
    Remise::choisir(7, 0, false), ['type' => 'longue durée', 'pourcentage' => 10]);
egal('C : 7 nuits, Faly -> longue duree 10 % bat fidelite 8 %',
    Remise::choisir(7, 5, false), ['type' => 'longue durée', 'pourcentage' => 10]);
egal('D : 5 nuits, Faly -> fidelite 8 %',
    Remise::choisir(5, 5, false), ['type' => 'fidélité', 'pourcentage' => 8]);
egal('D2 : 5 nuits, Rakoto -> fidelite 5 %',
    Remise::choisir(5, 2, false), ['type' => 'fidélité', 'pourcentage' => 5]);
egal('E : haute saison, Faly -> aucune',
    Remise::choisir(5, 5, true), ['type' => 'aucune', 'pourcentage' => 0]);
egal('F : 14 nuits -> longue duree 15 %',
    Remise::choisir(14, 0, false), ['type' => 'longue durée', 'pourcentage' => 15]);
egal('Egalite (10 % contre 10 %) : on garde la longue duree',
    Remise::choisir(7, 0, false)['type'], 'longue durée');

echo PHP_EOL . '--- Remise : montant (arrondi) ---' . PHP_EOL;
egal('B : 10 % de 1 332 000 = 133 200', Remise::montant(1332000, 10), 133200);
egal('D : 8 % de 936 000 = 74 880', Remise::montant(936000, 8), 74880);
egal('D2 : 5 % de 936 000 = 46 800', Remise::montant(936000, 5), 46800);
egal('F : 15 % de 3 700 000 = 555 000', Remise::montant(3700000, 15), 555000);
egal('Arrondi 0,5 vers le haut : 5 % de 10 = 1', Remise::montant(10, 5), 1);
egal('Arrondi vers le bas : 5 % de 9 = 0', Remise::montant(9, 5), 0);
egal('Pourcentage 0 : remise 0', Remise::montant(1000000, 0), 0);

echo PHP_EOL . '--- Paiement : taxe de sejour (R11) ---' . PHP_EOL;
egal('A : 2 adultes, 3 nuits = 12 000', Paiement::taxe(2, 3), 12000);
egal('B : 2 adultes, 7 nuits = 28 000', Paiement::taxe(2, 7), 28000);
egal('D : 3 adultes, 5 nuits = 30 000', Paiement::taxe(3, 5), 30000);
egal('F : 14 nuits, seules les 7 premieres comptent = 28 000', Paiement::taxe(2, 14), 28000);
egal('H : 2 adultes + 2 enfants, 6 nuits = 24 000 (enfants exoneres)', Paiement::taxe(2, 6), 24000);
egal('Huitieme nuit non taxee : 8 nuits = 7 nuits', Paiement::taxe(2, 8), Paiement::taxe(2, 7));

echo PHP_EOL . '--- Paiement : acompte (R12) ---' . PHP_EOL;
egal('A : 612 000 -> 184 000', Paiement::acompte(612000, $jour, '2027-02-04'), 184000);
egal('B : 1 198 800 -> 360 000', Paiement::acompte(1198800, $jour, '2027-02-08'), 360000);
egal('D : 861 120 -> 259 000', Paiement::acompte(861120, $jour, '2027-02-08'), 259000);
egal('D2 : 889 200 -> 267 000', Paiement::acompte(889200, $jour, '2027-02-08'), 267000);
egal('E : 1 350 000 -> 405 000 (pile un millier, pas de saut)', Paiement::acompte(1350000, $jour, '2027-07-13'), 405000);
egal('F : 3 145 000 -> 944 000', Paiement::acompte(3145000, $jour, '2027-03-01'), 944000);
egal('H : 1 728 000 -> 519 000', Paiement::acompte(1728000, $jour, '2027-12-28'), 519000);
egal('G : arrivee dans 3 jours -> net entier', Paiement::acompte(2340000, '2027-02-26', '2027-03-01'), 2340000);
egal('Arrivee dans 6 jours : net entier', Paiement::acompte(1000000, '2027-01-01', '2027-01-07'), 1000000);
egal('Arrivee dans 7 jours : 30 %', Paiement::acompte(1000000, '2027-01-01', '2027-01-08'), 300000);
egal('Arrivee le jour meme : net entier', Paiement::acompte(500000, '2027-01-01', '2027-01-01'), 500000);
egal('Acompte plafonne au net (net de 500)', Paiement::acompte(500, $jour, '2027-06-01'), 500);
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

// --- Devis complet : exemples A à H du sujet, par DevisController::calculer ---
echo PHP_EOL . '--- Devis complet (R5 a R12 branches dans calculer) ---' . PHP_EOL;
$dbDevis = Base::enMemoire();
$dbDevis->exec(file_get_contents(__DIR__ . '/seed.sql'));

/** Retourne les montants du devis : sous-total, remise, net, taxe, total, acompte (ou les refus). */
$devis = static function (int $bungalow, string $arrivee, string $depart, string $email, int $adultes, int $enfants, string $jour = '2026-12-18') use ($dbDevis): array {
    $r = DevisController::calculer([
        'id_bungalow' => $bungalow, 'nom_client' => 'Test', 'email' => $email,
        'arrivee' => $arrivee, 'depart' => $depart, 'adultes' => $adultes, 'enfants' => $enfants,
    ], $jour, $dbDevis);
    if ($r['erreurs'] !== []) {
        return ['erreurs' => $r['erreurs']];
    }
    $l = array_column($r['lignes'], 1, 0);
    return [
        'sous_total' => $l['Sous-total des nuits (saison et week-end)'],
        'remise' => -array_values(array_filter($r['lignes'], fn ($x) => str_starts_with($x[0], 'Remise')))[0][1],
        'net' => $l['Net'],
        'taxe' => $l['Taxe de séjour (payée sur place)'],
        'total' => $l['Total'],
        'acompte' => $l['Acompte à verser en ligne'],
    ];
};

egal('A : Vanille 4->7 fev, inconnu',
    $devis(2, '2027-02-04', '2027-02-07', 'x@exemple.mg', 2, 0),
    ['sous_total' => 612000, 'remise' => 0, 'net' => 612000, 'taxe' => 12000, 'total' => 624000, 'acompte' => 184000]);
egal('B : Vanille 8->15 fev, inconnu (longue duree 10 %)',
    $devis(2, '2027-02-08', '2027-02-15', 'x@exemple.mg', 2, 0),
    ['sous_total' => 1332000, 'remise' => 133200, 'net' => 1198800, 'taxe' => 28000, 'total' => 1226800, 'acompte' => 360000]);
egal('C : idem B, Faly (10 % bat fidelite 8 %)',
    $devis(2, '2027-02-08', '2027-02-15', 'faly@exemple.mg', 2, 0),
    ['sous_total' => 1332000, 'remise' => 133200, 'net' => 1198800, 'taxe' => 28000, 'total' => 1226800, 'acompte' => 360000]);
egal('D : Vanille 8->13 fev, Faly, 3 adultes + 1 enfant (fidelite 8 %)',
    $devis(2, '2027-02-08', '2027-02-13', 'faly@exemple.mg', 3, 1),
    ['sous_total' => 936000, 'remise' => 74880, 'net' => 861120, 'taxe' => 30000, 'total' => 891120, 'acompte' => 259000]);
egal('D2 : idem D, Rakoto (fidelite 5 %)',
    $devis(2, '2027-02-08', '2027-02-13', 'rakoto@exemple.mg', 2, 0),
    ['sous_total' => 936000, 'remise' => 46800, 'net' => 889200, 'taxe' => 20000, 'total' => 909200, 'acompte' => 267000]);
egal('E : Vanille 13->18 juil, Faly (haute saison : pas de fidelite)',
    $devis(2, '2027-07-13', '2027-07-18', 'faly@exemple.mg', 2, 0),
    ['sous_total' => 1350000, 'remise' => 0, 'net' => 1350000, 'taxe' => 20000, 'total' => 1370000, 'acompte' => 405000]);
egal('F : Baobab 1->15 mars, inconnu (15 %, taxe sur 7 nuits)',
    $devis(3, '2027-03-01', '2027-03-15', 'x@exemple.mg', 2, 0),
    ['sous_total' => 3700000, 'remise' => 555000, 'net' => 3145000, 'taxe' => 28000, 'total' => 3173000, 'acompte' => 944000]);
egal('G : Baobab 1->11 mars, jour 2027-02-26 (net entier)',
    $devis(3, '2027-03-01', '2027-03-11', 'x@exemple.mg', 2, 0, '2027-02-26'),
    ['sous_total' => 2600000, 'remise' => 260000, 'net' => 2340000, 'taxe' => 28000, 'total' => 2368000, 'acompte' => 2340000]);
egal('H : Vanille 28 dec 2027 -> 3 jan 2028, 2 adultes + 2 enfants',
    $devis(2, '2027-12-28', '2028-01-03', 'x@exemple.mg', 2, 2),
    ['sous_total' => 1728000, 'remise' => 0, 'net' => 1728000, 'taxe' => 24000, 'total' => 1752000, 'acompte' => 519000]);

// --- R15 : reservation dans une transaction BEGIN IMMEDIATE ---
echo PHP_EOL . '--- Reservation::reserver (R15) ---' . PHP_EOL;
$dbRes = Base::enMemoire();
$dbRes->exec(file_get_contents(__DIR__ . '/seed.sql'));
$jourRes = '2026-12-18';
$nombreReservations = static fn (): int => (int) $dbRes->query('SELECT COUNT(*) FROM reservation')->fetchColumn();
// PDO::inTransaction() est faux avec exec('BEGIN') : on essaie plutot d'ouvrir une nouvelle transaction.
// Si une transaction est restee ouverte, BEGIN IMMEDIATE echoue.
$transactionFermee = static function () use ($dbRes): bool {
    try {
        $dbRes->exec('BEGIN IMMEDIATE');
        $dbRes->exec('ROLLBACK');
        return true;
    } catch (PDOException) {
        return false;
    }
};
$avant = $nombreReservations();

// Vanille, 8 -> 13 fevrier 2027, Rakoto : exemple D2 (net 889 200, taxe 20 000, acompte 267 000)
$saisieRes = [
    'id_bungalow' => 2, 'nom_client' => 'Rakoto Andrianina', 'email' => 'rakoto@exemple.mg',
    'arrivee' => '2027-02-08', 'depart' => '2027-02-13', 'adultes' => 2, 'enfants' => 0,
];

$r = Reservation::reserver($dbRes, $saisieRes, $jourRes);
egal('Reservation acceptee : aucun refus', $r['erreurs'], []);
egal('Une ligne ajoutee en base', $nombreReservations(), $avant + 1);
$ligne = $dbRes->query('SELECT * FROM reservation WHERE id = ' . (int) ($r['id'] ?? 0))->fetch();
egal('Net, taxe et verse (acompte) enregistres',
    [$ligne['net'], $ligne['taxe'], $ligne['verse']], [889200, 20000, 267000]);
egal('Statut CONFIRMEE et date de creation = date du jour',
    [$ligne['statut'], $ligne['cree_le']], ['CONFIRMEE', $jourRes]);
egal('Transaction fermee apres un succes', $transactionFermee(), true);

$r2 = Reservation::reserver($dbRes, $saisieRes, $jourRes);
verifier('Meme sejour une 2e fois : refuse (occupe)', $r2['erreurs'], 1, ['occup']);
egal('Aucune ligne ajoutee par le refus', $nombreReservations(), $avant + 1);
egal('Transaction fermee apres un refus', $transactionFermee(), true);

$invalide = Reservation::reserver($dbRes, ['adultes' => 0] + $saisieRes, $jourRes);
verifier('Demande invalide (0 adulte) : refusee', $invalide['erreurs'], 1, ['adulte']);
egal('Rien enregistre pour une demande invalide', $nombreReservations(), $avant + 1);

$dbRes->exec("UPDATE reservation SET statut = 'ANNULEE' WHERE id = " . (int) $r['id']);
$r3 = Reservation::reserver($dbRes, $saisieRes, $jourRes);
egal('Apres annulation, la meme reservation est acceptee', $r3['erreurs'], []);

// Exception pendant la transaction : elle doit quand meme etre fermee (ROLLBACK)
$dbRes->exec("CREATE TRIGGER echec_test BEFORE INSERT ON reservation WHEN NEW.nom_client = 'BOOM'
              BEGIN SELECT RAISE(ABORT, 'echec simule'); END");
$avantExc = $nombreReservations();
$exception = false;
try {
    Reservation::reserver($dbRes, ['nom_client' => 'BOOM', 'arrivee' => '2027-06-01', 'depart' => '2027-06-03'] + $saisieRes, $jourRes);
} catch (PDOException) {
    $exception = true;
}
egal('Exception simulee : elle remonte', $exception, true);
egal('Exception : transaction fermee (ROLLBACK)', $transactionFermee(), true);
egal('Exception : rien enregistre', $nombreReservations(), $avantExc);
// --- R13/R14 : pénalités et remboursements d'annulation ---
$baseAnnulation = static function () {
    $base = Base::enMemoire();
    $base->exec(file_get_contents(__DIR__ . '/seed.sql'));
    return $base;
};
$valeursAnnulation = static function (array $resultat): array {
    return [
        $resultat['pourcentage'] ?? null,
        $resultat['penalite'] ?? null,
        $resultat['remboursement'] ?? null,
        $resultat['reste_du'] ?? null,
    ];
};
$ajouterReservationAnnulation = static function (
    $base,
    string $arrivee,
    string $depart,
    int $net = 1458000,
    int $verse = 438000
): int {
    $stmt = $base->prepare(
        "INSERT INTO reservation
            (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
         VALUES (2, 'Test', 'test@exemple.mg', :arrivee, :depart, 2, 0, 'CONFIRMEE', :net, 20000, :verse, '2026-12-18')"
    );
    $stmt->execute([
        'arrivee' => $arrivee,
        'depart' => $depart,
        'net' => $net,
        'verse' => $verse,
    ]);
    return (int) $base->lastInsertId();
};

$annulation = DevisController::annuler(3, '2026-12-27', $baseAnnulation());
egal('R13 : 14 jours avant, aucune pénalité',
    $valeursAnnulation($annulation), [0, 0, 137000, 0]);

$annulation = DevisController::annuler(3, '2027-01-03', $baseAnnulation());
egal('R13 : 7 jours avant, pénalité 30 %',
    $valeursAnnulation($annulation), [30, 136800, 200, 0]);

$annulation = DevisController::annuler(3, '2027-01-05', $baseAnnulation());
egal('R13 : 5 jours avant, pénalité 70 % et reste dû',
    $valeursAnnulation($annulation), [70, 319200, 0, 182200]);

$base = $baseAnnulation();
$idHauteSaison = $ajouterReservationAnnulation($base, '2027-08-10', '2027-08-15');
$annulation = DevisController::annuler($idHauteSaison, '2027-07-28', $base);
egal('R14 : arrivée haute saison à 13 jours, pénalité 70 %',
    $valeursAnnulation($annulation), [70, 1020600, 0, 582600]);

$base = $baseAnnulation();
$idHauteSaison = $ajouterReservationAnnulation($base, '2027-08-10', '2027-08-15');
$annulation = DevisController::annuler($idHauteSaison, '2027-07-13', $base);
egal('R14 : arrivée haute saison à 28 jours, aucune pénalité',
    $valeursAnnulation($annulation), [0, 0, 438000, 0]);

$base = $baseAnnulation();
$idHauteSaison = $ajouterReservationAnnulation($base, '2027-08-10', '2027-08-15');
$annulation = DevisController::annuler($idHauteSaison, '2027-07-27', $base);
egal('R14 : arrivée haute saison à 14 jours, pénalité 30 %',
    $valeursAnnulation($annulation), [30, 437400, 600, 0]);

$base = $baseAnnulation();
$idHauteSaison = $ajouterReservationAnnulation($base, '2027-08-10', '2027-08-15');
$annulation = DevisController::annuler($idHauteSaison, '2027-08-06', $base);
egal('R14 : arrivée haute saison à 4 jours, pénalité 70 %',
    $valeursAnnulation($annulation), [70, 1020600, 0, 582600]);

$base = $baseAnnulation();
$idHauteSaison = $ajouterReservationAnnulation($base, '2027-08-10', '2027-08-15');
$annulation = DevisController::annuler($idHauteSaison, '2027-08-07', $base);
egal('R14 : arrivée haute saison à 3 jours, pénalité 100 %',
    $valeursAnnulation($annulation), [100, 1458000, 0, 1020000]);

$base = $baseAnnulation();
$idSaisonMoyenne = $ajouterReservationAnnulation($base, '2027-07-14', '2027-07-16', 1000, 0);
$annulationMoyenne = DevisController::annuler($idSaisonMoyenne, '2027-07-01', $base);
egal('R14 : arrivée moyenne à 13 jours, même avec une nuit haute dans le séjour',
    $valeursAnnulation($annulationMoyenne), [30, 300, 0, 300]);

$base = $baseAnnulation();
$idSaisonHaute = $ajouterReservationAnnulation($base, '2027-07-15', '2027-07-17', 1000, 0);
$annulationHaute = DevisController::annuler($idSaisonHaute, '2027-07-02', $base);
egal('R14 : arrivée haute à 13 jours, seule la nuit d’arrivée décide',
    $valeursAnnulation($annulationHaute), [70, 700, 0, 700]);

$base = $baseAnnulation();
$base->exec(
    "INSERT INTO reservation
        (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
     VALUES (1, 'Test', 'test@exemple.mg', '2027-03-10', '2027-03-12', 1, 0, 'CONFIRMEE', 5, 0, 0, '2027-01-01')"
);
$idArrondi = (int) $base->lastInsertId();
$annulation = DevisController::annuler($idArrondi, '2027-03-03', $base);
egal('R13 : pénalité de 1,5 Ar arrondie à 2 Ar',
    $valeursAnnulation($annulation), [30, 2, 0, 2]);

$base = $baseAnnulation();
verifier('R13 : réservation inconnue refusée',
    DevisController::annuler(999, '2026-12-18', $base)['erreurs'], 1, ['inconnue']);

$base = $baseAnnulation();
$annulation = DevisController::annuler(3, '2026-12-27', $base);
verifier('R13 : seconde annulation refusée',
    DevisController::annuler(3, '2026-12-28', $base)['erreurs'], 1, ['déjà annulée']);

$base = $baseAnnulation();
verifier('R13 : annulation au jour du départ refusée',
    DevisController::annuler(3, '2027-01-14', $base)['erreurs'], 1, ['terminé']);

$base = $baseAnnulation();
verifier('R13 : date d’annulation invalide refusée',
    DevisController::annuler(3, '2027-02-30', $base)['erreurs'], 1, ['invalide']);

echo PHP_EOL . ($echecs === 0 ? 'Tous les tests passent.' : "$echecs test(s) en echec.") . PHP_EOL;
exit($echecs === 0 ? 0 : 1);
