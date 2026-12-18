<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Controller\DevisController;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

function dateExiste(string $s): bool
{
    return date_create($s) !== false;
}

function verifierDateArriveeDepart(string $arrivee, string $depart): bool
{
    if (!dateExiste($arrivee)) {
        return false;
    }
    if (!dateExiste($depart)) {
        return false;
    }
    if ($arrivee >= $depart) {
        return false;
    }
    return true;
}

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

Flight::route('GET /', fn () => page());

// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /devis          calcule et affiche le devis, ou les refus
Flight::route('POST /devis', function () {
    $saisie = demande();
    $jour = jourDuFormulaire();
    $datesValides = verifierDateArriveeDepart($saisie['arrivee'], $saisie['depart']);
    // $db = Base::ouvrir();
    if ($datesValides) {
        $resultat = Bungalows\Controller\DevisController::calculer($saisie, $jour);
    } else {
        $resultat = ['erreurs' => ['Dates d’arrivée et de départ invalides']];
    }

    page(compact('saisie', 'jour', 'resultat'));
});
//   POST /reserver       enregistre la réservation
Flight::route('POST /reserver', function () {
    $saisie = demande();
    $jour = jourDuFormulaire();

    if (!verifierDateArriveeDepart($saisie['arrivee'], $saisie['depart'])) {
        $message = ['type' => 'erreur', 'texte' => 'Dates d’arrivée et de départ invalides'];
        page(compact('saisie', 'jour', 'message'));
        return;
    }

    $resultat = Bungalows\Reservation::reserver(Base::ouvrir(), $saisie, $jour);

    if ($resultat['erreurs'] !== []) {
        $message = ['type' => 'erreur', 'texte' => 'Réservation refusée : ' . implode(' ', $resultat['erreurs'])];
    } else {
        $acompte = number_format($resultat['montants']['acompte'], 0, ',', ' ');
        $message = ['type' => 'ok', 'texte' => 'Réservation n°' . $resultat['id'] . ' enregistrée. Acompte versé : ' . $acompte . ' Ar.'];
    }
    page(compact('saisie', 'jour', 'message'));
});
//   POST /annuler/@id    annule une réservation
Flight::route('POST /annuler/@id', function ($id) {
    $jour = jourDuFormulaire();
    $resultat = DevisController::annuler((int) $id, $jour);

    if (!empty($resultat['erreurs'])) {
        page([
            'jour' => $jour,
            'message' => [
                'type' => 'erreur',
                'texte' => implode(' ', $resultat['erreurs']),
            ],
        ]);
        return;
    }

    page([
        'jour' => $jour,
        'message' => [
            'type' => 'ok',
            'texte' => 'Réservation annulée. Pénalité (' . $resultat['pourcentage'] . ' %) : '
                . number_format($resultat['penalite'], 0, ',', ' ') . ' Ar ; remboursement : '
                . number_format($resultat['remboursement'], 0, ',', ' ') . ' Ar ; reste dû : '
                . number_format($resultat['reste_du'], 0, ',', ' ') . ' Ar.',
        ],
    ]);
});

Flight::start();
