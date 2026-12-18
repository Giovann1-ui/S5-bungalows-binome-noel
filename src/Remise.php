<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;


final class Remise
{
    public static function pourcentageDuree(int $nuits): int
    {
        if ($nuits >= 14) {
            return 15;
        }
        if ($nuits >= 7) {
            return 10;
        }
        return 0;
    }

    
    public static function pourcentageFidelite(int $sejoursTermines, bool $hauteSaison): int
    {
        if ($hauteSaison) {
            return 0;
        }
        if ($sejoursTermines >= 5) {
            return 8;
        }
        if ($sejoursTermines >= 2) {
            return 5;
        }
        return 0;
    }

    
    public static function compterSejoursTermines(PDO $db, string $email, string $jour): int
    {
        $stmt = $db->prepare(
            "SELECT COUNT(*) FROM reservation
             WHERE LOWER(TRIM(email)) = :email
               AND statut = 'CONFIRMEE'
               AND depart <= :jour"
        );
        $stmt->execute([
            'email' => mb_strtolower(trim($email)),
            'jour' => $jour,
        ]);
        return (int) $stmt->fetchColumn();
    }

  
    public static function choisir(int $nuits, int $sejoursTermines, bool $hauteSaison): array
    {
        $duree = self::pourcentageDuree($nuits);
        $fidelite = self::pourcentageFidelite($sejoursTermines, $hauteSaison);

        if ($duree === 0 && $fidelite === 0) {
            return ['type' => 'aucune', 'pourcentage' => 0];
        }
        if ($duree >= $fidelite) {
            return ['type' => 'longue durée', 'pourcentage' => $duree];
        }
        return ['type' => 'fidélité', 'pourcentage' => $fidelite];
    }

    public static function montant(int $sousTotal, int $pourcentage): int
    {
        return intdiv($sousTotal * $pourcentage + 50, 100);
    }
}