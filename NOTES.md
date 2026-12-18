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
| 1 | | | | |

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

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
