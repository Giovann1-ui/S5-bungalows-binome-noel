# Journal de bord individuel

**Nom et prénom :** RAMBATOSON Giovanni
**Numéro étudiant :** ETU004055
**Binôme avec :** RAKOTOARIVONY Harena Natolotra Sarobidy (ETU004055)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12 12h00 | 1 | R1 | `1768192` | Baobab 2/0, dates valides : accepté | |
| 2 | 18/12 13h50 | 1 | R2 | `87875e0` | Ylang 13→15 janvier : refus ; 16→18 janvier : accepté ; fermeture Vanille chevauchée : refus, départ le 1er mars : accepté | Réservations annulées ignorées ; réservation à ignorer testée |
| 3 | 18/12 15h39 | 2 | R5 | `be1573f` | 15 juillet 2027 : coefficient 150 %, nuit Vanille 180 000 → 270 000 Ar ; bornes de saisons testées | Calcul par nuit, y compris au passage décembre-janvier |
| 4 | 18/12 15h43 | 2 | R6 | `8e306af` | Jeudi 4 février : 180 000 Ar ; vendredi 5 février : 216 000 Ar ; vendredi 16 juillet : 324 000 Ar | Saison et week-end multipliés avant l’arrondi |
| 5 | 18/12 16h04 | 2 | R7 | `71a6c09` | 4 nuits à Noël refusées ; 5 nuits acceptées ; 2 nuits dont une haute saison refusées ; une nuit basse saison acceptée | Le 1er janvier est inclus ; R2 et R7 peuvent afficher leurs refus ensemble |
| 6 | 18/12 16h25 | 3 | R13 (seuils haute saison R14) | `1eefdd8` | Rakoto : 14 jours = 0 %, 7 jours = 30 %, 5 jours = 70 % ; haute saison : 13 jours = 70 % | Remboursement, reste dû, arrondi et refus vérifiés |
| 7 | 18/12 16h37 | 3 | R14 : seuils doublés en haute saison | `7805ab3` | 28 jours : 0 % ; 14 jours : 30 % ; 4 jours : 70 % ; 3 jours : 100 % | La nuit d’arrivée seule détermine la saison |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `fa848eb` (R3, R4 de Harena) | Capacité (arrondi avec `intdiv`), durée et adulte corrects, refus cumulés, 13 essais OK. À améliorer : un nombre d'enfants négatif n'est pas refusé, messages sans accents, plantage si la date est fausse (garde-fou ajouté depuis). | `776f41a` (garde-fou dans `Sejour`) |
| 2 | `e88bd59` (R8 à R12 de Harena) | Remises (durée, fidélité, plus forte, égalité = durée), taxe sur 7 nuits et acompte (millier supérieur, net entier à moins de 7 jours) corrects : les exemples A à H du sujet passent, sans `float`. À améliorer : seuils et pourcentages écrits dans les méthodes (des constantes seraient plus lisibles), et aucun test pour une date du jour postérieure à l'arrivée. | À renseigner après le commit |
| 3 | `3468b19` (R15 de Harena) | `Reservation::reserver` est correcte : `BEGIN IMMEDIATE` avant tout, contrôles et devis refaits sous verrou, `COMMIT` ou `ROLLBACK` dans tous les cas, avec un indicateur `$termine` car `inTransaction()` est faux après `exec('BEGIN')`. `concurrence.php` prouve le résultat (2 réservations sans verrou, 1 avec). À améliorer : toute `PDOException` au `BEGIN` donne le même message « un autre client réserve », même si la cause est autre ; et le délai d'attente par défaut de SQLite (60 s) n'est pas réglé. | À renseigner après le commit |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | `776f41a` |
| 2 | `niveau-2` | `ccfcbf0` |
| 3 | `niveau-3` | `0ae8a12`|
