# Notes du binôme

**Binôme :** Prénom NOM (A) et Prénom NOM (B)
**Groupe / classe :**

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | 3903 | 3910 |
| 2 | | |
| 3 | | |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R1, R4 | Date invalide ou départ égal à l'arrivée | Refuser la demande ; pour une date invalide, n'afficher que le refus de date | `30/02/2027 → 04/03/2027` et `10/02/2027 → 10/02/2027` |
| 2 | R2 | Une arrivée tombe exactement le jour du départ d'une réservation | Accepter, car les intervalles sont `[arrivée, départ[` | Ylang `10 → 14` puis nouvelle demande `14 → 16` |
| 3 | R2 | Un séjour touche le début ou la fin d'une fermeture | Accepter si le séjour se termine au début de la fermeture ou commence à sa fin | Vanille `27/02 → 01/03` accepté ; `04/03 → 06/03` accepté pour une fermeture `02/03 → 04/03` |
| 4 | R3 | Les enfants comptent par groupes de deux places | Calculer `adultes + ceil(enfants / 2)` ; refuser seulement si la capacité est dépassée | Vanille `2 adultes / 4 enfants` accepté, `2 / 5` refusé |
| 5 | R5, R14 | Une période de haute saison traverse le changement d'année | Tester séparément `15/12 → 31/12` et `01/01 → 05/01` ; seule la nuit d'arrivée intervient pour R14 | Arrivée le `25/12` classée haute saison ; arrivée le `06/01` classée basse saison |
| 6 | R8 | Séjour de 14 nuits également éligible au seuil de 7 nuits | Tester le seuil de 14 nuits avant celui de 7 : remise de 15 %, pas 10 % | Devis Baobab `01/03 → 15/03` |
| 7 | R11 | Séjour de plus de 7 nuits | Limiter la taxe aux 7 premières nuits ; les enfants sont exonérés | 14 nuits, 2 adultes : `2 000 × 2 × 7 = 28 000 Ar` |
| 8 | R9, R10 | Client fidèle pendant un séjour contenant une nuit de haute saison | La remise fidélité est non applicable ; hors haute saison, elle est comparée à la remise longue durée | Exemple E : aucune remise ; exemple D : fidélité 8 % |
| 9 | R15 | Deux clients réservent le même bungalow simultanément | Garder disponibilité et insertion dans une transaction `BEGIN IMMEDIATE` ; la seconde demande est refusée | `concurrence.php` : sans verrou 2 réservations, avec verrou 1 seule |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| Palier 1 | 14 jours ou plus → 0 % | 28 jours ou plus → 0 % |
| Palier 2 | 7 à 13 jours → 30 % | 14 à 27 jours → 30 % |
| Palier 3 | 2 à 6 jours → 70 % | 4 à 13 jours → 70 % |
| Palier 4 | 0 ou 1 jour, ou arrivée dépassée → 100 % | 0 à 3 jours, ou arrivée dépassée → 100 % |
| Refus | annulation le jour du départ ou après, réservation déjà annulée ou inconnue | idem |

## Réponses aux questions

1. départ1 > arrivée2
2. La disponibilité doit accepter une arrivée le jour d'un départ car un départ libère un bungalow. Par exemple, un client quitte le bungalow le 14 janvier au matin et un autre client peut y arriver le 14 janvier après le nettoyage.
3. Non cumulable signifie qu'on ne garde qu'une seule remise, non applicable signifie que les règles de gestions font que la remise n'est pas valide d'après les conditions.
4. Elle est de 28 000 Ar pour 14 nuits car il y a donc 2 adultes dans la demande.
5. Selon R14, seule la nuit d'arrivée décide si les seuils sont doubles :arivée le 14 juillet 2027 : sasion moyenne,donc seuils normaux. 13 jours avant tombe das "7 a 13 jours" -> 30% tandis que arrivée le 15 juillet 2027 :haute saison,donc seuils doublés 13 jours avant tombe dans le palier « 4 à 13 jours » → 70 %.
6. - l'argent : le montant versé, la pénalité retenue et le remboursement (ou le reste dû). Sans eux, impossible de savoir combien rembourser au client ou combien il doit encore ;
    - la trace de l'annulation : la date d'annulation et qui avait réservé quoi (client, bungalow, dates). Elle ne pourrait plus répondre à un client qui conteste, ni suivre ses annulations.
7. Sans Verrou : 
```
Client A                         Client B
   |                                |
   | Vérifie : bungalow libre       |
   | ← 0 conflit                    |
   |                                | Vérifie : bungalow libre
   |                                | ← 0 conflit
   | Insère la réservation          |
   |                                | Insère la réservation
   |                                | → double réservation
```
Avec verrou : 
```
Client A                         Client B
   |                                |
   | BEGIN IMMEDIATE                |
   | → verrou d'écriture obtenu     |
   | Vérifie puis insère            |
   |                                | BEGIN IMMEDIATE
   |                                | → refusé ou bloqué
   | COMMIT                         |
```
7. Non, le déclencheur ne rend pas BEGIN IMMEDIATE inutile. Le TRIGGER ajoute une protection supplémentaire au niveau de la base : même un INSERT direct ne peut pas créer de chevauchement. BEGIN IMMEDIATE, lui, verrouille immédiatement la transaction, il protège la logique de réservation.

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
