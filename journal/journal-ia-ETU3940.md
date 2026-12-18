# Journal d'usage de l'IA individuel

**Nom et prénom :** RAKOTOARIVONY Harena Natolotra Sarobidy
**Numéro étudiant :** ETU3940
**Binôme avec :** RAMBATOSON Giovanni (ETU4055)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Mode d'emploi

Copiez ce modèle sous le nom `journal-ia-ETU` suivi de **votre** numéro, par exemple `journal/journal-ia-ETU1234.md`. Chaque personne du binôme tient son propre fichier. Validez-le et poussez-le avec le reste (`git push`) : il fait partie du dépôt public.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 0 | *(exemple)* 11h10 | Assistant X, modèle Y | Condition de chevauchement de deux périodes | Modifiée | `<=` remplacé par `<` après le tableau à la main | Tableau de l'énoncé : 4 cas sur 4 | `a1b2c3d` |
| 1 | 13h24 | Claude, Sonnet 5.5 | Créer un `test.php` pour tester ma méthode | Gardée | `test.php` | Terminal et lecture | `fa848eb` |
| 2 | 14h30 | Claude, Sonnet 5.5 | Gérer les conflits sur les journaux | Gardée | Aucune | Relecture, plus aucun marqueur de conflit | `95a3a41` |
| 3 | 15h50 | Claude, Sonnet 5.5 | Tester les nouveaux fonctionnalites R8 a R12 | Gardee | Rien | relecture | `e88bd59` |
| 5 | 16h40 | Claude, Sonnet 5.5 | `concurrence.php` et leurs tests | Modifiée | Le `finally` de la première version sautait le `ROLLBACK` à cause de `inTransaction()` : corrigé avec un indicateur, tests remplacés par une vraie vérification | `concurrence.php` et 94 essais dans `test.php`, relecture | *(à renseigner après le commit)* |
| 6 | | | | | | | |


## Bilan personnel (trois à cinq lignes)

1. Un cas où l'IA s'est trompée, et comment vous l'avez repéré :
2. Une chose comprise grâce à elle :
3. Une règle (R1 à R15) que vous savez maintenant expliquer sans elle :

## Déclaration

- [x] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [x] Je peux expliquer l'ensemble du code livré.
