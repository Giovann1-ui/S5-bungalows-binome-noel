<?php
declare(strict_types=1);

// require __DIR__ . '/../vendor/autoload.php';

namespace Bungalows\Controller;

use PDO;
use Bungalows\Base;
use Bungalows\Dates;
use Bungalows\Paiement;
use Bungalows\Remise;
use Bungalows\Sejour;

final class DevisController
{
    public static function calculer(array $saisie, string $jour, ?PDO $db = null): array
    {
        $db ??= Base::ouvrir();
        $listeBungalows = $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
        $prix = null;
        $bungalow = null;
        for ($i = 0; $i < count($listeBungalows); $i++) {
            if ($listeBungalows[$i]['id'] == $saisie['id_bungalow']) {
                $prix = $listeBungalows[$i]['prix_base'];
                $bungalow = $listeBungalows[$i];
            }
        }

        if ($prix === null) {
            return ['erreurs' => ['Numéro de bungalow inexistant']];
        }

        // R3 (capacité) et R4 (durée, adulte) : les refus s'affichent ensemble
        $erreurs = Sejour::erreurs(
            $bungalow,
            (string) $saisie['arrivee'],
            (string) $saisie['depart'],
            (int) $saisie['adultes'],
            (int) $saisie['enfants']
        );
        if ($erreurs !== []) {
            return ['erreurs' => $erreurs];
        }

        $nuits = Dates::nuits((string) $saisie['arrivee'], (string) $saisie['depart']);
        $erreurs = [];
        $minimum = self::nuitsMinimum($nuits);
        if (count($nuits) < $minimum) {
            $erreurs[] = "Séjour trop court : minimum $minimum nuits.";
        }

        if (!self::estDisponible(
            $db,
            (int) $saisie['id_bungalow'],
            (string) $saisie['arrivee'],
            (string) $saisie['depart']
        )) {
            $erreurs[] = 'Bungalow occupé ou période fermée.';
        }

        if ($erreurs !== []) {
            return ['erreurs' => $erreurs];
        }

        $coefficients = self::getAllCoefficientsSejour($saisie);
        $detail = [];
        $total = 0;
        foreach ($nuits as $index => $nuit) {
            $coefficient = $coefficients[$index];
            $coefficientWeekEnd = in_array(
                (int) Dates::lire($nuit)->format('N'),
                [5, 6],
                true
            ) ? 120 : 100;
            $prixNuit = intdiv((int) $prix * $coefficient * $coefficientWeekEnd + 5000, 10000);
            $mentionWeekEnd = $coefficientWeekEnd === 120 ? ', 120 % week-end' : '';
            $detail[] = [$nuit . ' (' . $coefficient . ' % saison' . $mentionWeekEnd . ')', $prixNuit];
            $total += $prixNuit;
        }

        // R8 à R10 : remise (la plus forte), R11 : taxe, R12 : acompte
        $sousTotal = $total;
        $nombreNuits = count($nuits);
        $hauteSaison = in_array(150, $coefficients, true);
        $sejoursTermines = Remise::compterSejoursTermines($db, (string) $saisie['email'], $jour);
        $remise = Remise::choisir($nombreNuits, $sejoursTermines, $hauteSaison);
        $montantRemise = Remise::montant($sousTotal, $remise['pourcentage']);
        $net = $sousTotal - $montantRemise;
        $taxe = Paiement::taxe((int) $saisie['adultes'], $nombreNuits);
        $totalGeneral = $net + $taxe;
        $acompte = Paiement::acompte($net, $jour, (string) $saisie['arrivee']);

        $libelleRemise = $remise['pourcentage'] === 0
            ? 'Remise : aucune'
            : 'Remise ' . $remise['type'] . ' (' . $remise['pourcentage'] . ' %)';

        return [
            'erreurs' => [],
            'prix' => $totalGeneral,
            'lignes' => [
                ['Nombre de nuits', (string) $nombreNuits],
                ['Sous-total des nuits (saison et week-end)', $sousTotal],
                [$libelleRemise, -$montantRemise],
                ['Net', $net],
                ['Taxe de séjour (payée sur place)', $taxe],
                ['Total', $totalGeneral],
                ['Acompte à verser en ligne', $acompte],
            ],
            'detail' => $detail,
            'montants' => ['net' => $net, 'taxe' => $taxe, 'acompte' => $acompte],
            'reservable' => true,
        ];
    }

    public static function estDisponible(
        PDO $db,
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $ignorerReservationId = null
    ): bool {
        $exclusion = $ignorerReservationId === null ? '' : ' AND r.id <> :ignorer_id';
        $requete = "
            SELECT COUNT(*)
            FROM (
                SELECT r.id
                FROM reservation AS r
                WHERE r.id_bungalow = :id_reservation
                  AND r.statut = 'CONFIRMEE'
                  AND r.arrivee < :depart_reservation
                  AND r.depart > :arrivee_reservation
                  $exclusion
                UNION ALL
                SELECT f.id
                FROM fermeture AS f
                WHERE f.id_bungalow = :id_fermeture
                  AND f.debut < :depart_fermeture
                  AND f.fin > :arrivee_fermeture
            )
        ";

        $stmt = $db->prepare($requete);
        $parametres = [
            'id_reservation' => $idBungalow,
            'depart_reservation' => $depart,
            'arrivee_reservation' => $arrivee,
            'id_fermeture' => $idBungalow,
            'depart_fermeture' => $depart,
            'arrivee_fermeture' => $arrivee,
        ];
        if ($ignorerReservationId !== null) {
            $parametres['ignorer_id'] = $ignorerReservationId;
        }
        $stmt->execute($parametres);

        return (int) $stmt->fetchColumn() === 0;
    }

    public static function coefficientSaison(string $date): int
    {
        if (Dates::lire($date) === null) {
            throw new \InvalidArgumentException('Date de saison invalide : format AAAA-MM-JJ attendu.');
        }

        $moisJour = substr($date, 5);
        if (($moisJour >= '07-15' && $moisJour <= '09-15')
            || $moisJour >= '12-15'
            || $moisJour <= '01-05') {
            return 150;
        }

        if (($moisJour >= '05-01' && $moisJour <= '07-14')
            || ($moisJour >= '09-16' && $moisJour <= '11-30')) {
            return 120;
        }

        return 100;
    }

    public static function getAllCoefficientsSejour($resultat): array
    {
        $nuits = Dates::nuits((string) $resultat['arrivee'], (string) $resultat['depart']);
        return array_map(self::coefficientSaison(...), $nuits);
    }

    private static function nuitsMinimum(array $nuits): int
    {
        foreach ($nuits as $nuit) {
            $moisJour = substr($nuit, 5);
            if ($moisJour >= '12-24' || $moisJour <= '01-01') {
                return 5;
            }
        }

        foreach ($nuits as $nuit) {
            if (self::coefficientSaison($nuit) === 150) {
                return 3;
            }
        }

        return 1;
    }
}