# Notes du binôme

**Binôme :** Giovanni RAMBATOSON (A) et RAKOTOARIVONY Harena Natolotra Sarobidy (B)
**Groupe / classe :** A

## Répartition du travail

| Niveau | Personne A (Giovanni) | Personne B (Harena) |
|---|---|---|
| 1 | R1 (validité des dates), R2 (disponibilité) | R3 (capacité), R4 (durée et adulte) |
| 2 | R5 (saisons), R6 (week-end), R7 (séjour minimal) | R8 à R10 (remises), R11 (taxe), R12 (acompte), R9 (comptage des séjours terminés) |
| 3 | R13 (pénalité d'annulation), R14 (seuils doublés en haute saison) | R15 (réservation sûre) et `concurrence.php` |

Relectures croisées de chaque niveau : voir les journaux de chacun.

## Architecture choisie

Les routes sont courtes et les règles de gestion sont dans `src/` (espace de noms `Bungalows`, chargé par Composer).

| Fichier | Rôle |
|---|---|
| `public/index.php` | Routes `GET /`, `POST /devis`, `POST /reserver` et `POST /annuler/@id` : lit le formulaire, vérifie les dates (R1), appelle les classes, renvoie à la vue |
| `src/Controller/DevisController.php` | `calculer` enchaîne les contrôles et le devis ; `estDisponible` (R2, une seule requête SQL à paramètres liés, avec une réservation à ignorer) ; saisons (R5), prix d'une nuit (R6), séjour minimal (R7) ; `annuler` (R13, R14) |
| `src/Sejour.php` | R3 (capacité) et R4 (30 nuits au plus, un adulte au moins) ; renvoie la liste des refus, cumulés |
| `src/Remise.php` | R8 (durée), R9 (fidélité et comptage des séjours terminés en SQL), R10 (la plus forte, égalité = durée), montant arrondi |
| `src/Paiement.php` | R11 (taxe sur 7 nuits, adultes seulement) et R12 (acompte au millier supérieur, net entier à moins de 7 jours) |
| `src/Reservation.php` | R15 : `BEGIN IMMEDIATE`, contrôles et devis refaits sous verrou, `INSERT`, `COMMIT` ou `ROLLBACK` dans tous les cas |
| `src/Dates.php`, `src/Base.php` | Fournis par le sujet (dates, connexion SQLite) |
| `test.php` | Tests des règles (`php test.php`) |
| `concurrence.php` | Preuve de concurrence avec deux connexions sur le même fichier (`php concurrence.php`) |

Toutes les règles reçoivent la date du jour en paramètre : aucun `date()` caché. Aucun nombre à virgule dans les calculs d'argent.

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R4 | Séjour d'exactement 30 nuits, puis de 31 nuits | 30 nuits accepté, 31 refusé (`> 30`) | `test.php` : 10 février → 12 mars accepté, → 13 mars refusé |
| 2 | R3 | Enfants en nombre impair (1 adulte + 2 enfants, puis 1 adulte + 3 enfants à Ylang) | Arrondi au supérieur avec `intdiv($enfants + 1, 2)` : 2 enfants = 1 place, 3 enfants = 2 places | `test.php` : le premier est accepté (2 places), le second refusé (3 places) |
| 3 | R1 | Le 30 février : `date_create` l'accepte et le transforme en mars | `Sejour::erreurs` relit les dates avec `Dates::lire` et refuse « Dates invalides » au lieu de planter | `test.php` : 30 février refusé, sans plantage |
| 4 | R2 | Arrivée le jour d'un départ, et départ le jour de la fermeture | Pas de chevauchement (`arrivée < départ` et `départ > arrivée`, sans `<=`) | Ylang 16 → 18 janvier accepté ; Vanille 27 février → 1er mars accepté |
| 5 | R7 | Le 1er janvier est inclus dans la période de 5 nuits minimum | La période est `>= 12-24` ou `<= 01-01` sur le mois-jour, donc elle chevauche le changement d'année | `test.php` : 29 décembre → 2 janvier refusé (5 nuits) |
| 6 | R9, R10 | Client fidèle avec 8 % mais séjour de 7 nuits (10 %), et client fidèle en haute saison | 10 % l'emporte (non cumulable) ; en haute saison la fidélité est non applicable | Exemples C et E du sujet dans `test.php` |
| 7 | R12 | Arrivée dans exactement 6 jours, puis dans exactement 7 jours | 6 jours : net entier ; 7 jours : 30 % du net | `test.php` : 1 000 000 → 1 000 000 puis 300 000 |
| 8 | R11 | Séjour de plus de 7 nuits | La taxe ne compte que les 7 premières nuits | Exemple F : 14 nuits, taxe 28 000 Ar |
| 9 | R15 | Deux clients demandent le même séjour en même temps | Transaction `BEGIN IMMEDIATE` : le second est refusé tant que le premier est en cours | `concurrence.php` : sans verrou 2 réservations, avec verrou 1 seule |
| 10 | R2 | Une réservation annulée | Elle ne bloque plus le bungalow (seules les `CONFIRMEE` comptent) | `test.php` : après passage à `ANNULEE`, la même réservation est acceptée |
| 11 | R14 | Arrivée le 14 juillet (moyenne) contre le 15 juillet (haute), à 13 jours | Seule la **nuit d'arrivée** décide de la saison : le 14 juillet garde les seuils normaux (30 %), le 15 juillet les seuils doublés (70 %) | `test.php` : arrivée moyenne à 13 jours même avec une nuit haute dans le séjour, et arrivée haute à 13 jours |
| 12 | R13 | Annulation le jour du départ, deuxième annulation, réservation inconnue | Refus avec un texte clair, rien n'est modifié | `test.php` : trois refus testés |
| 13 | R13 | Pénalité qui tombe sur un demi-ariary (1,5 Ar) | Arrondi à l'ariary le plus proche, 0,5 vers le haut : `intdiv($net * $pourcentage + 50, 100)` | `test.php` : 1,5 Ar devient 2 Ar |

## Table de décision de l'annulation

Jours entre la date d'annulation et l'arrivée. Pénalité en pourcentage du **net** (R13). En haute saison (nuit d'arrivée de coefficient 150), les seuils sont doublés (R14).

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| 14 ou plus (28 ou plus) | 0 % | 0 % |
| 7 à 13 (14 à 27) | 30 % | 30 % |
| 2 à 6 (4 à 13) | 70 % | 70 % |
| 0 à 1 ou arrivée dépassée (0 à 3) | 100 % | 100 % |

Remboursement = `max(0, versé − pénalité)`. Reste dû = `max(0, pénalité − versé)`. Cette table a servi à écrire `DevisController::annuler` et à choisir les cas de test.

## Réponses aux questions

1. **Condition de chevauchement.** Deux séjours se chevauchent si `arrivée_1 < départ_2` **et** `départ_1 > arrivée_2`. Tableau : 10 → 14 et 14 → 16 : non ; 10 → 14 et 13 → 15 : oui ; 10 → 20 et 12 → 13 : oui ; 10 → 12 et 10 → 12 : oui.
2. **Arrivée le jour d'un départ.** Le client qui part libère le bungalow le matin et le suivant arrive l'après-midi : c'est la même chose que dans un hôtel réel (départ à 11 h, arrivée à 14 h). Il n'y a aucune nuit en commun. Refuser cette arrivée laisserait des bungalows vides pour rien.
3. **« Non cumulable » contre « non applicable ».** Dans l'exemple C, la fidélité (8 %) s'applique au client, mais elle est écartée parce que la longue durée (10 %) est plus forte : on ne garde qu'une remise (R10). Dans l'exemple E, la fidélité n'existe pas du tout, parce qu'une nuit est de haute saison : la règle ne s'applique pas (R9).
4. **Taxe de 28 000 Ar pour 14 nuits.** La taxe ne compte que les 7 premières nuits : 2 000 × 2 adultes × 7 = 28 000 Ar.
5. **14 et 15 juillet 2027.** Le 14 juillet est de saison moyenne et le 15 de haute saison. En haute saison les seuils sont doublés (R14) : à 13 jours de l'arrivée, on est dans la tranche « 7 à 13 jours » (30 %) pour le 14 juillet, et dans la tranche « 4 à 13 jours » (70 %) pour le 15 juillet.
6. **Pourquoi pas un `DELETE`.** On perd la pénalité et le remboursement calculés, et la date d'annulation : la gérante ne saurait plus ce que le client lui doit ou ce qu'elle doit lui rendre. On perd aussi la trace de l'acompte versé et l'historique du client.
7. **Double réservation.** Sans verrou : le client A vérifie, le bungalow est libre ; le client B vérifie, il est encore libre (A n'a rien inséré) ; A insère ; B insère. Deux réservations existent. Avec `BEGIN IMMEDIATE`, A prend le verrou d'écriture avant de vérifier : B ne peut pas démarrer sa transaction tant que A n'a pas fait `COMMIT` ; quand B recommence, il voit la réservation de A et est refusé. `concurrence.php` montre les deux cas.

## Bogue le plus instructif

Symptôme : dans `Reservation::reserver`, après un premier refus, la demande suivante échouait avec « cannot start a transaction within a transaction ».
Cause : `PDO::inTransaction()` renvoie `false` quand la transaction est ouverte avec `exec('BEGIN IMMEDIATE')`, donc le `finally` sautait le `ROLLBACK` et la transaction restait ouverte. Les premiers tests utilisaient aussi `inTransaction()` et passaient à tort.
Correction : un indicateur `$termine` : si le `COMMIT` n'a pas eu lieu, on fait toujours `ROLLBACK`. Les tests essaient maintenant d'ouvrir un nouveau `BEGIN IMMEDIATE` pour prouver que la transaction est fermée.

## Captures d'écran

Prises avec la date du jour simulée au 18 décembre 2026, sur une base neuve (données de `seed.sql`).

| Capture | Contenu |
|---|---|
| [`captures/1-devis.png`](captures/1-devis.png) | Devis accepté : Vanille du 8 au 13 février 2027, Rakoto (remise de fidélité 5 %, net 889 200 Ar, acompte 267 000 Ar), détail nuit par nuit |
| [`captures/2-refus.png`](captures/2-refus.png) | Refus : Ylang pour 2 adultes et 1 enfant (capacité dépassée) |
| [`captures/3-reservation.png`](captures/3-reservation.png) | Réservation n°11 enregistrée, acompte de 267 000 Ar versé |
| [`captures/4-annulation.png`](captures/4-annulation.png) | Annulation le 31 janvier 2027 : pénalité 30 % (266 760 Ar), remboursement 240 Ar, réservation barrée dans la liste |
