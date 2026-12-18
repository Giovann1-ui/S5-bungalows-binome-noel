# Journal d'usage de l'IA individuel

**Nom et prénom :** RAMBATOSON Giovanni
**Numéro étudiant :** ETU004055
**Binôme avec :** RAKOTOARIVONY Harena Natolotra Sarobidy (ETU004055)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Mode d'emploi

Copiez ce modèle sous le nom `journal-ia-ETU` suivi de **votre** numéro, par exemple `journal/journal-ia-ETU1234.md`. Chaque personne du binôme tient son propre fichier. Validez-le et poussez-le avec le reste (`git push`) : il fait partie du dépôt public.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 13h35 | Copilot (modèle non indiqué) | Demande générale de correction du code | Rejetée : la première proposition dépassait le besoin ; les changements ont été annulés | Aucun changement conservé de cette proposition | Changements retirés, puis demande recentrée sur l'affichage du résultat | — |
| 2 | 13h38 | Copilot (modèle non indiqué) | Corriger le résultat qui affichait 0 | Gardée et adaptée | Retour du contrôleur structuré avec les clés attendues par la vue (`prix`, `lignes`, `reservable`) | Calcul direct : Ylang affiche 120 000 Ar ; syntaxe PHP vérifiée | — (pas de commit isolé retrouvé) |
| 3 | 13h50 | Copilot (modèle non indiqué) | Corriger R2 | Gardée | Requête SQL de disponibilité avec bornes semi-ouvertes et paramètres liés | 6 cas testés : chevauchement, arrivée le jour du départ, annulation, fermeture, borne de fermeture, réservation ignorée | `87875e0` |
| 4 | 15h33 | Copilot (modèle non indiqué) | Adapter ma fonction dans R5 pour correspondre au resultat | Gardée et adaptée | Coefficient saisonnier calculé par mois et jour, puis appliqué au prix de chaque nuit | Bornes basse/moyenne/haute et nuit du 15 juillet 2027 vérifiées | `be1573f` |
| 5 | 15h43 | Copilot (modèle non indiqué) | Ameliorer R6 pour les nuits du vendredi et du samedi | Gardée et adaptée | Coefficients saisonnier et week-end multipliés avant l'arrondi entier | Jeudi : 180 000 Ar ; vendredi basse saison : 216 000 Ar ; vendredi haute saison : 324 000 Ar | `8e306af` |
| 6 | 16h04 | Copilot (modèle non indiqué) | Ajouter R7 : durée minimale selon la saison et la période de Noël | Gardée | Refus R7 ajouté après les contrôles R3/R4 ; les erreurs R7 et R2 sont retournées ensemble | 4 nuits à Noël refusées ; 5 acceptées ; 2 nuits dont une haute saison refusées ; une nuit basse saison acceptée | 71a6c09 |
| 7 | 16h25 | Copilot (modèle non indiqué) | Ajouter R13 : seuils de remboursement selon la durée et la saison | Gardée | Seuils de remboursement ajustés selon la durée et la saison | 14 jours : 0 % ; 7 jours : 30 % ; 5 jours : 70 % | `1eefdd8` |

## Bilan personnel (trois à cinq lignes)

1. La première proposition de correction était trop large par rapport à mon besoin ; je l'ai repéré et annulée, puis j'ai précisé que je voulais corriger uniquement l'affichage du résultat.
2. J'ai travaillé la disponibilité avec les bornes de séjour : un départ et une arrivée le même jour ne se chevauchent pas, car le jour du départ n'est pas une nuit occupée.
3. Je peux expliquer R2 : deux séjours se chevauchent si `arrivee_existante < depart_demande` et `depart_existant > arrivee_demande`. Seules les réservations confirmées et les fermetures bloquent.
4. R7 fixe un minimum de 5 nuits si une nuit tombe du 24 décembre au 1er janvier inclus, de 3 nuits si une nuit est en haute saison, et d'une nuit dans les autres cas.
5. Pour R13/R14, la pénalité est calculée sur le net ; les seuils doublent en haute saison selon la nuit d'arrivée, puis le remboursement et le reste dû dépendent de la somme déjà versée.
6. R14 était déjà appliquée dans la logique d’annulation de R13 

## Déclaration

- [x] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [x] Je peux expliquer l'ensemble du code livré.
