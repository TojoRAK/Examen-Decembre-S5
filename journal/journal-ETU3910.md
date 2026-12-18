# Journal de bord individuel

**Nom et prénom :** RAKOTOMANANA Tojonirina
**Numéro étudiant :** ETU003910
**Binôme avec :** Razafinjoelina Fifaliana (ETU003903)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12 12h35 | 1 | Vérification de disponibilité (R2), intégrée à la validation | `7dc25ea` | Ylang 14 → 16 janvier : refus ; Vanille 2 → 4 mars : refus | Regroupement de la requête de conflit, de son appel dans la validation et de la prise en compte des fermetures et des réservations annulées |
| 2 | 18/12 13h59 | 2 | Calcul des remises de longue durée et de fidélité (R8–R10) | `13a772f` | 7 nuits : 10 % ; 14 nuits : 15 % ; fidélité 8 % non cumulée | La remise la plus forte est retenue ; en cas d'égalité, la remise longue durée est prioritaire |
| 3 | 18/12 14h12 | 2 | Calcul du devis : taxes, acompte et total (R5–R12) | `a17a6bd` | Vanille 4 → 7 février : net 612 000 Ar, taxe 12 000 Ar, acompte 184 000 Ar | Regroupement des fonctions taxe/acompte et du calcul nuit par nuit avec tarif et remise |
| 4 | 18/12 14h17 | 2 | Affichage du devis dans le résultat de la page d'accueil | `5df2105` | Vanille 4 → 7 février : détail, sous-total, remise, net, taxe, total et acompte affichés | Le devis n'est calculé que si la demande est valide |
| 5 | 18/12 15h20 | 3 | Enregistrement contrôlé d'une réservation dans une transaction (R15) | `e1b8985` | Demande acceptable : réservation enregistrée avec l'acompte comme somme versée | Vérification de disponibilité et insertion avec `BEGIN IMMEDIATE`, puis `COMMIT` ou `ROLLBACK` |
| 6 | 18/12 15h38 | 3 | Preuve de concurrence et partage de la connexion SQLite (R15) | `38f4be8` | Sans verrou : 2 réservations ; avec `BEGIN IMMEDIATE` : seconde demande refusée, 1 réservation | Le script utilise les méthodes `Disponibilite::estLibre()` et `Reservation::creer()` sur deux connexions et une base temporaire |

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
| 1 | `niveau-1` | `f19e322` |
| 2 | `niveau-2` | `5996f8a` |
| 3 | `niveau-3` | `38f4be8` |
