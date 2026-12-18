<?php
declare(strict_types=1);

namespace Bungalows;

final class Sejour
{
    private const NUITS_MAX = 30;

    public static function erreurs(?array $bungalow, string $arrivee, string $depart, int $adultes, int $enfants): array
    {
        if ($bungalow === null) {
            return ['Bungalow inconnu.'];
        }

        $erreurs = [];

        // duree
        $nuits = Dates::ecartJours($arrivee, $depart);
        if ($nuits > self::NUITS_MAX) {
            $erreurs[] = "Sejour trop long : $nuits nuits (maximum " . self::NUITS_MAX . ').';
        }

        // au moins un adulte
        if ($adultes < 1) {
            $erreurs[] = 'Il faut au moins un adulte.';
        }

        // capacite (deux enfants = une place, arrondi au superieur)
        $places = $adultes + intdiv($enfants + 1, 2);
        if ($places > (int) $bungalow['capacite']) {
            $erreurs[] = "Capacite depassee : $places places necessaires pour {$bungalow['capacite']}.";
        }

        return $erreurs;
    }
}