<?php
declare(strict_types=1);

// require __DIR__ . '/../vendor/autoload.php';

namespace Bungalows\Controller;

use PDO;
use Bungalows\Base;
use Bungalows\Sejour;

final class DevisController
{
    public static function calculer($saisie, $jour): array
    {
        $db = Base::ouvrir();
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

        if (!self::estDisponible(
            $db,
            (int) $saisie['id_bungalow'],
            (string) $saisie['arrivee'],
            (string) $saisie['depart']
        )) {
            return ['erreurs' => ['Bungalow occupé ou période fermée']];
        }

        return [
            'erreurs' => [],
            'prix' => (int) $prix,
            'lignes' => [['Prix de base par nuit', (int) $prix]],
            'reservable' => false,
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
}