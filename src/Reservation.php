<?php
declare(strict_types=1);

namespace Bungalows;

use Bungalows\Controller\DevisController;
use PDO;
use PDOException;

/**
 * Enregistrement d'une réservation (R15).
 * La vérification de disponibilité et l'insertion se font dans la même transaction,
 * verrouillée dès le début (BEGIN IMMEDIATE).
 */
final class Reservation
{
    /**
     * Refait tous les contrôles et le calcul du devis, puis enregistre la réservation
     * avec l'acompte comme somme versée.
     *
     * @return array refus : ['erreurs' => [...]] ; succès : ['erreurs' => [], 'id' => n, ...devis]
     */
    public static function reserver(PDO $db, array $saisie, string $jour): array
    {
        // BEGIN IMMEDIATE prend le verrou d'écriture tout de suite : un autre client qui
        // veut réserver attend ou échoue, il ne peut pas vérifier en même temps que nous.
        try {
            $db->exec('BEGIN IMMEDIATE');
        } catch (PDOException) {
            return ['erreurs' => ['Un autre client réserve en ce moment, réessayez dans un instant.']];
        }

        $termine = false;
        try {
            // Tous les contrôles (R1 à R7, dont la disponibilité R2) sont refaits sous verrou.
            $devis = DevisController::calculer($saisie, $jour, $db);
            if ($devis['erreurs'] !== []) {
                return $devis;
            }

            $m = $devis['montants'];
            $stmt = $db->prepare(
                'INSERT INTO reservation
                    (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, net, taxe, verse, cree_le)
                 VALUES
                    (:id_bungalow, :nom_client, :email, :arrivee, :depart, :adultes, :enfants, :net, :taxe, :verse, :cree_le)'
            );
            $stmt->execute([
                'id_bungalow' => (int) $saisie['id_bungalow'],
                'nom_client' => (string) $saisie['nom_client'],
                'email' => (string) $saisie['email'],
                'arrivee' => (string) $saisie['arrivee'],
                'depart' => (string) $saisie['depart'],
                'adultes' => (int) $saisie['adultes'],
                'enfants' => (int) $saisie['enfants'],
                'net' => $m['net'],
                'taxe' => $m['taxe'],
                'verse' => $m['acompte'],
                'cree_le' => $jour,
            ]);
            $id = (int) $db->lastInsertId();

            $db->exec('COMMIT');
            $termine = true;

            return $devis + ['id' => $id];
        } finally {
            // Refus, erreur ou exception : la transaction est toujours fermée.
            // On ne se fie pas à PDO::inTransaction() : avec exec('BEGIN IMMEDIATE') il renvoie
            // false alors que la transaction SQLite est ouverte. $termine suffit : si le COMMIT
            // n'a pas eu lieu, la transaction est encore ouverte et il faut l'annuler.
            if (!$termine) {
                try {
                    $db->exec('ROLLBACK');
                } catch (PDOException) {
                    // SQLite a déjà annulé la transaction (erreur grave) : rien à faire.
                }
            }
        }
    }
}
