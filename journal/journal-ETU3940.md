# Journal de bord individuel

**Nom et prénom :** RAKOTOARIVONY Harena Natolotra Sarobidy
**Numéro étudiant :** ETU3940
**Binôme avec :** RAMBATOSON Giovanni (ETU4055)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 0 | *(exemple)* 18/12 10h50 | 1 | Contrôle de capacité (R3) | `a1b2c3d` | Vanille 2/5 : refus | Oubli de l'arrondi supérieur, corrigé |
| 1 | 18/12 11h30 | 1 | Contrôle de capacité (R3), durée du séjour et présence d'un adulte (R4) | `fa848eb` | 13 cas dans `test.php`, tous OK : Ylang 2/1 refus capacité, Vanille 2/4 accepté, 2/5 refus, 0/1 refus adulte, 31 nuits refus, 30 nuits accepté, refus cumulés | Pour réaliser les essais, j'ai créé `test.php` avec Claude au lieu d'attendre les routes et le travail de mon binôme, car la fonctionnalité est très courte. |
| 2 | 18/12 14h40 | 1 | Utilisation de `Sejour::erreurs` dans `POST /devis` (R3, R4) et relectures croisées du niveau 1 | `776f41a` | Appel direct de `DevisController::calculer` : Ylang 2/1 refus capacité, Vanille 2/4 accepté, 0/1 refus adulte, 31 nuits refus, 30 février refus sans plantage, 14 → 16 janvier occupé | Le R1 de Giovanni accepte `2027-02-30` : garde-fou ajouté dans `Sejour` pour éviter un plantage. |
| 3 | 18/12 15h00 | 2 | Remises de durée (R8) et de fidélité (R9), choix de la plus forte (R10), taxe de séjour (R11), acompte (R12) : classes `Remise` et `Paiement` | e88bd59 | 39 vérifications sur les exemples A à H du sujet (remises, taxes, acomptes, seuils 6/7 et 13/14 nuits, 1/2 et 4/5 séjours, arrivée à 6 et 7 jours, courriel avec espaces et majuscules) : tout OK | Classes écrites avec Claude ; branchées ensuite dans `calculer` (ligne 4), une fois le prix des nuits (R5, R6) de Giovanni disponible. |
| 4 | 18/12 16h30 | 2 | Branchement de R8 à R12 dans `DevisController::calculer` : sous-total, remise, net, taxe, total et acompte affichés dans le devis | `ccfcbf0` | 9 exemples A à H du sujet passés par `calculer` dans `test.php` : tous OK (80 essais au total) | Le calcul des prix de Giovanni est dans le contrôleur : j'ai ajouté mes appels juste après, sans toucher à son calcul. |
| 5 | 18/12 17h00 | 3 | Réservation sûre (R15) : classe `Reservation`, route `POST /reserver`, transaction `BEGIN IMMEDIATE` avec `COMMIT` ou `ROLLBACK` dans tous les cas, script `concurrence.php` | 3468b19 | `concurrence.php` : sans verrou 2 réservations, avec `BEGIN IMMEDIATE` 1 seule, la seconde demande est refusée pendant la première. `test.php` : 14 essais (enregistrement du net, de la taxe et de l'acompte, même séjour deux fois refusé, demande invalide, réservation à nouveau acceptée après annulation, exception simulée) : 94 essais OK au total | Bogue : `PDO::inTransaction()` renvoie `false` avec `exec('BEGIN IMMEDIATE')`, le `ROLLBACK` était sauté après un refus et la transaction restait ouverte. Corrigé avec un indicateur `$termine`. |
| 6 | | | | | | |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `1768192`, `87875e0` (R1, R2 de Giovanni) | R2 correct : bornes `<` et `>` (départ = arrivée accepté), statut `CONFIRMEE`, fermetures, réservation à ignorer, paramètres liés. R1 à corriger : `date_create` accepte `2027-02-30` et `2027-2-5`, utiliser `Dates::lire` ; l'arrivée dans le passé n'est pas refusée. | `776f41a` (garde-fou dans `Sejour` contre les dates fausses) |
| 2 | `be1573f`, `8e306af`, `71a6c09` (R5, R6, R7 de Giovanni) | R5, R6 et R7 corrects : les exemples A, E et H du sujet passent (saison par nuit, passage décembre-janvier, week-end, 5 nuits à Noël, 3 nuits en haute saison). À améliorer : le calcul du prix d'une nuit et les saisons sont dans le contrôleur, mélangés avec la requête SQL ; un `Tarif` à part serait testable seul. | À renseigner après le commit |
| 3 | `1eefdd8`, `7805ab3` (R13, R14 de Giovanni) | `annuler` suit bien la table de décision : pénalité arrondie à 0,5 vers le haut, `max(0, …)` pour le remboursement et le reste dû, seule la nuit d'arrivée décide de la haute saison, refus pour réservation inconnue, déjà annulée ou séjour terminé. Le `UPDATE … WHERE statut = 'CONFIRMEE'` avec contrôle de `rowCount()` protège aussi contre deux annulations simultanées. À améliorer : les seuils (28/14/4 et 14/7/2) sont écrits en ternaires dans la méthode, des constantes seraient plus lisibles ; l'annulation est dans `DevisController`, une classe `Annulation` à part serait plus claire. | À renseigner après le commit |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | `776f41a` |
| 2 | `niveau-2` | `ccfcbf0` |
| 3 | `niveau-3` | `0ae8a12`|
