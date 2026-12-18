<?php
declare(strict_types=1);

/**
 * Preuve de concurrence (R15) : deux clients veulent le même bungalow en même temps.
 * Lancer : php concurrence.php   (depuis la racine du projet)
 *
 * Deux connexions SQLite (A et B) ouvrent le MÊME fichier. Le fichier est temporaire :
 * la vraie base data/bungalows.sqlite n'est pas touchée.
 *   (a) sans verrou      : les deux passent, c'est une double réservation ;
 *   (b) BEGIN IMMEDIATE  : la seconde demande est refusée tant que la première est en cours.
 */
require __DIR__ . '/vendor/autoload.php';

use Bungalows\Controller\DevisController;
use Bungalows\Reservation;

const JOUR = '2026-12-18';

/** Crée un fichier SQLite temporaire avec le schéma et les données de démonstration. */
function nouveauFichier(): string
{
    $fichier = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'concurrence_' . uniqid() . '.sqlite';
    $db = new PDO('sqlite:' . $fichier);
    $db->exec(file_get_contents(__DIR__ . '/schema.sql'));
    $db->exec(file_get_contents(__DIR__ . '/seed.sql'));
    return $fichier;
}

/** Ouvre une connexion. busy_timeout = 0 : si la base est verrouillée, on échoue tout de suite. */
function connexion(string $fichier): PDO
{
    $db = new PDO('sqlite:' . $fichier);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA busy_timeout = 0');
    return $db;
}

/** Demande d'un client : Ylang, du 10 au 13 février 2027. */
function demande(string $nom, string $email): array
{
    return [
        'id_bungalow' => 1, 'nom_client' => $nom, 'email' => $email,
        'arrivee' => '2027-02-10', 'depart' => '2027-02-13', 'adultes' => 2, 'enfants' => 0,
    ];
}

/** INSERT brut, comme le ferait un code qui ne se protège pas. */
function inserer(PDO $db, array $d): void
{
    $db->prepare(
        "INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, net, taxe, verse, cree_le)
         VALUES (:id_bungalow, :nom_client, :email, :arrivee, :depart, :adultes, :enfants, 0, 0, 0, :jour)"
    )->execute($d + ['jour' => JOUR]);
}

function nombreReservations(PDO $db): int
{
    return (int) $db->query(
        "SELECT COUNT(*) FROM reservation
         WHERE id_bungalow = 1 AND statut = 'CONFIRMEE' AND arrivee < '2027-02-13' AND depart > '2027-02-10'"
    )->fetchColumn();
}

function titre(string $texte): void
{
    echo PHP_EOL . '=== ' . $texte . ' ===' . PHP_EOL;
}

$echecs = 0;
function constat(string $texte, bool $ok): void
{
    global $echecs;
    if (!$ok) {
        $echecs++;
    }
    echo ($ok ? '[OK]    ' : '[ECHEC] ') . $texte . PHP_EOL;
}

// ---------------------------------------------------------------------
// (a) Sans verrou : vérification puis insertion, deux clients qui se croisent
// ---------------------------------------------------------------------
titre('(a) SANS verrou : verification puis insertion');
$fichier = nouveauFichier();
$a = connexion($fichier);
$b = connexion($fichier);
$demandeA = demande('Client A', 'a@exemple.mg');
$demandeB = demande('Client B', 'b@exemple.mg');

$libreA = DevisController::estDisponible($a, 1, '2027-02-10', '2027-02-13');
echo '1. A verifie la disponibilite : ' . ($libreA ? 'libre' : 'occupe') . PHP_EOL;
$libreB = DevisController::estDisponible($b, 1, '2027-02-10', '2027-02-13');
echo '2. B verifie la disponibilite : ' . ($libreB ? 'libre' : 'occupe') . ' (A n\'a encore rien insere)' . PHP_EOL;
inserer($a, $demandeA);
echo '3. A insere sa reservation' . PHP_EOL;
inserer($b, $demandeB);
echo '4. B insere la sienne (il croit toujours que c\'est libre)' . PHP_EOL;

$nombre = nombreReservations($a);
echo "Reservations confirmees sur Ylang du 10 au 13 fevrier : $nombre" . PHP_EOL;
constat('Sans verrou, la double reservation passe (2 reservations)', $nombre === 2);
$a = $b = null;
unlink($fichier);

// ---------------------------------------------------------------------
// (b) Avec BEGIN IMMEDIATE : la seconde demande est refusée pendant la première
// ---------------------------------------------------------------------
titre('(b) AVEC BEGIN IMMEDIATE');
$fichier = nouveauFichier();
$a = connexion($fichier);
$b = connexion($fichier);

$a->exec('BEGIN IMMEDIATE');
echo '1. A ouvre sa transaction (BEGIN IMMEDIATE) : le verrou d\'ecriture est pris' . PHP_EOL;
$libreA = DevisController::estDisponible($a, 1, '2027-02-10', '2027-02-13');
echo '2. A verifie la disponibilite : ' . ($libreA ? 'libre' : 'occupe') . PHP_EOL;

$refusB = Reservation::reserver($b, $demandeB, JOUR);
echo '3. B appelle Reservation::reserver pendant que A est en cours : ' . implode(' ', $refusB['erreurs']) . PHP_EOL;
constat('B est refuse tant que A est en cours', $refusB['erreurs'] !== [] && !isset($refusB['id']));

inserer($a, $demandeA);
$a->exec('COMMIT');
echo '4. A insere et valide (COMMIT)' . PHP_EOL;

$retourB = Reservation::reserver($b, $demandeB, JOUR);
echo '5. B recommence apres le COMMIT de A : ' . implode(' ', $retourB['erreurs']) . PHP_EOL;
constat('B est refuse apres A : bungalow occupe', $retourB['erreurs'] !== [] && !isset($retourB['id']));

$nombre = nombreReservations($a);
echo "Reservations confirmees sur Ylang du 10 au 13 fevrier : $nombre" . PHP_EOL;
constat('Avec le verrou, une seule reservation (1)', $nombre === 1);
// PDO::inTransaction() est faux avec exec('BEGIN') : on verifie qu'une nouvelle transaction peut s'ouvrir.
try {
    $b->exec('BEGIN IMMEDIATE');
    $b->exec('ROLLBACK');
    $bFerme = true;
} catch (PDOException) {
    $bFerme = false;
}
constat('La transaction de B est bien fermee', $bFerme);
$a = $b = null;
unlink($fichier);

echo PHP_EOL . ($echecs === 0 ? 'Preuve faite : sans verrou 2 reservations, avec BEGIN IMMEDIATE 1 seule.' : "$echecs constat(s) en echec.") . PHP_EOL;
exit($echecs === 0 ? 0 : 1);
