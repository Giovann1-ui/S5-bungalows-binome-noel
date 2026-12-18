<?php
declare(strict_types=1);

namespace Bungalows;


final class Paiement
{
    private const TAXE_PAR_ADULTE_ET_NUIT = 2000;
    private const NUITS_TAXEES_MAX = 7;
    private const JOURS_NET_ENTIER = 7;

    public static function taxe(int $adultes, int $nuits): int
    {
        return self::TAXE_PAR_ADULTE_ET_NUIT * $adultes * min($nuits, self::NUITS_TAXEES_MAX);
    }

    
    public static function acompte(int $net, string $jour, string $arrivee): int
    {
        if (Dates::ecartJours($jour, $arrivee) < self::JOURS_NET_ENTIER) {
            return $net;
        }
        // 30 % du net, arrondi au millier superieur, sans passer par un nombre décimal
        $arrondi = intdiv($net * 30 + 99999, 100000) * 1000;
        return min($arrondi, $net);
    }
}