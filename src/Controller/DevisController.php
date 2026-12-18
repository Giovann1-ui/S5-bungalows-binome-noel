<?php
declare(strict_types=1);

// require __DIR__ . '/../vendor/autoload.php';

namespace Bungalows\Controller;

use PDO;

final class DevisController
{
    public static function calculer($saisie, $jour): array
    {
        $db = \Bungalows\Base::ouvrir();
        $listeBungalows = $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
        $prix = 0;
        for ($i = 0; $i < count($listeBungalows); $i++) {
            if ($listeBungalows[$i]['id'] == $saisie['id_bungalow']) {
                $prix = $listeBungalows[$i]['prix_base'];
            }
        }
        return [
            'erreurs' => [],
            'prix' => (int) $prix,
            'lignes' => [['Prix de base par nuit', (int) $prix]],
            'reservable' => false,
        ];
    }
}