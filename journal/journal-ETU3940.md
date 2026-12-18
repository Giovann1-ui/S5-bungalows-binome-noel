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
| 1 | 18/12 11h30 | 1 | Controle de capacite(R3), duree sejour et adulte present(R4) | | [OK]   Ylang 2/1 : refus capacite
[OK]   Vanille 2/4 : accepte (2 + 2 = 4 places)
[OK]   Vanille 2/5 : refus capacite (2 + 3 = 5)
[OK]   Vanille 0/1 : refus adulte
[OK]   Vanille 10 fev -> 13 mars (31 nuits) : refus duree
[OK]   Exactement 30 nuits : accepte
[OK]   31 nuits : refus
[OK]   0 adulte + 6 enfants : un seul refus (3 places <= 4)
[OK]   0 adulte + 10 enfants : deux refus cumules (adulte et capacite)
[OK]   Plus de 30 nuits + 0 adulte : deux refus cumules
[OK]   Ylang 1 adulte + 2 enfants : accepte (1 + 1 = 2)
[OK]   Ylang 1 adulte + 3 enfants : refus (1 + 2 = 3)
[OK]   Bungalow inconnu : refus | pour realiser les essaie je devais creer un test.php avec claude au lieu d'attendre les routes et les travails de mon binome par ce que c'est tres court comme fonctionnalites|
| 2 | | | | | | |
| 3 | | | | | | |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | | | |
| 2 | | | |
| 3 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | |
| 2 | `niveau-2` | |
| 3 | `niveau-3` | |
