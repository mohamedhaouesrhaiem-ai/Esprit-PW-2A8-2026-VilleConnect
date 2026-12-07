# Module Trajets (covoiturage) — Documentation et règles métier

Responsable : Ines Missaoui
Entités liées par jointure : **Utilisateur** (1) ——< **Trajet** (N) ——< **Reservation** (N) >—— (1) **Utilisateur** (passager)

## Modèle de données

| Table | Colonnes principales |
|-------|----------------------|
| `Trajet` | `id`, `conducteur_id` → utilisateur, `depart`, `arrivee`, `date_depart`, `places` (1–8), `prix` (0–999,99), `statut` (`actif` / `annule`) |
| `Reservation` | `id`, `trajet_id` → Trajet (`ON DELETE CASCADE`), `passager_id` → utilisateur, `nb_places`, `statut` (`confirmee` / `annulee`), `date_reservation` |

Places libres d'un trajet = `places` − somme des `nb_places` des réservations **confirmées** (calculé dans `TrajetC::SELECT_BASE`).
Le statut affiché (À venir / Complet / Terminé / Annulé) est calculé par `mobiliteStatut()`.

## Règles de saisie (simples)

| # | Règle | Où |
|---|-------|----|
| S1 | Conducteur : doit exister dans `utilisateur` | `TrajetC::validate` + JS |
| S2 | Départ et arrivée : choisis dans la liste `TrajetC::LIEUX` | `validate` + JS |
| S3 | Départ ≠ arrivée | `validate` + JS |
| S4 | Date de départ valide (`Y-m-d\TH:i`) et **dans le futur** (en modification, la date d'origine reste acceptée) | `validate` + JS |
| S5 | Places : entier de 1 à 8 | `validate` + JS |
| S6 | Prix : nombre positif avec 1 ou 2 décimales (virgule ou point), maximum 999,99 DT | `validate` + JS (même expression régulière des deux côtés) |
| S7 | Réservation : 1 à 8 places, et pas plus que les places libres | `reserver.php`, `ReservationC::reserver` |

## Règles métier avancées

| # | Règle | Où |
|---|-------|----|
| A1 | Un conducteur n'a pas deux trajets actifs à moins de **2 h** d'écart (`TIMESTAMPDIFF`) | `TrajetC::conducteurOccupe` |
| A2 | On ne peut pas réduire les places d'un trajet sous le nombre de places déjà réservées (vérifié en transaction, trajet verrouillé `FOR UPDATE`) | `TrajetC::majTrajet` |
| A3 | Le conducteur ne peut ni modifier ni annuler un trajet **déjà parti** ou annulé, ni le trajet d'un autre conducteur | `majTrajet`, `annulerTrajet` |
| A4 | Annuler un trajet annule aussi ses réservations confirmées (une seule transaction) | `TrajetC::annulerTrajet` |
| A5 | Un conducteur ne peut pas réserver son propre trajet | `ReservationC::reserver` |
| A6 | Un passager n'a qu'**une** réservation confirmée par trajet (il la modifie au lieu d'en créer une seconde) | `reserver`, `restaurerAdmin` |
| A7 | Réservation refusée si le trajet est annulé, parti ou complet (transaction + `FOR UPDATE` : pas de sur-réservation) | `ReservationC::reserver` |
| A8 | Un passager n'annule que **ses** réservations, au plus tard **2 h** avant le départ | `ReservationC::annuler` |
| A9 | Modifier le nombre de places d'une réservation respecte les places libres (hors la réservation elle-même) | `ReservationC::modifierPlaces` |
| A10 | Back Office : annuler / rétablir une réservation ; rétablir est refusé si trajet annulé/parti, complet, ou doublon | `annulerAdmin`, `restaurerAdmin` |
| A11 | Back Office : supprimer un trajet supprime ses réservations (`ON DELETE CASCADE`) | SQL |
| A12 | Back Office : on ne peut pas nommer conducteur quelqu'un qui a déjà réservé ce trajet | `edit_trajet.php` |

## Fonctionnalités

**Front Office** (citoyen connecté) : recherche (départ, arrivée, date) avec carte d'itinéraire · proposer un trajet · « Mes trajets » (modifier, annuler, voir les réservations) · réserver · « Mes réservations » (modifier, annuler).
**Back Office** (administrateur) : CRUD des trajets, recherche + filtre par statut, statistiques (total, actifs, places réservées, trajet le plus réservé), liste filtrable des réservations avec annulation / rétablissement.

## Jointures utilisées
- `Trajet JOIN utilisateur` + sous-requête : trajets avec nom du conducteur et places restantes.
- `Reservation JOIN Trajet JOIN utilisateur (passager) JOIN utilisateur (conducteur)` : réservations détaillées.
- `Trajet JOIN Reservation ... GROUP BY` : trajet le plus réservé.

## Sécurité
Requêtes préparées PDO partout · `htmlspecialchars` sur toutes les sorties · accès Front protégé par `front_guard.php`, Back protégé par `admin_guard.php` · contrôle de saisie doublé (JS + PHP).

## Scénarios de test manuels

| # | Scénario | Résultat attendu |
|---|----------|------------------|
| 1 | Proposer un trajet avec départ = arrivée | Refus (S3) |
| 2 | Proposer un trajet dans le passé | Refus (S4) |
| 3 | Prix « 1e2 » ou « 2,555 » | Refus (S6) |
| 4 | Même conducteur, deux trajets à 1 h d'écart | Refus (A1) |
| 5 | Réserver 2 places sur un trajet de 3 places libres, puis 2 de plus | Deuxième refusée (A6, puis A7) |
| 6 | Conducteur réserve son propre trajet | Refus (A5) |
| 7 | Réduire les places à 1 alors que 2 sont réservées | Refus (A2) |
| 8 | Annuler une réservation à moins de 2 h du départ | Refus (A8) |
| 9 | Annuler un trajet avec réservations | Trajet et réservations « annulé(e) » (A4) |
| 10 | Admin : rétablir une réservation sur trajet complet | Refus (A10) |

## Corrections apportées lors de la relecture
1. `trajets.php` chargeait `validation-trajet.js` (fichier inexistant) : la validation de la recherche ne fonctionnait pas → `validation-trajets.js`.
2. Un passager pouvait réserver plusieurs fois le même trajet → règle A6.
3. Un conducteur pouvait modifier ou annuler un trajet déjà parti (et effacer ses réservations) → règle A3.
4. Le contrôle « places ≥ réservées » était fait hors transaction (conflit possible avec une réservation simultanée) → règle A2.
5. Le prix acceptait côté PHP des formats refusés par le JS (« 1e2 », espaces) → même expression régulière.
6. Les requêtes utilisaient `Utilisateur` alors que la table est `utilisateur` : erreur sous Linux (noms de tables sensibles à la casse) → minuscules.
7. Limite des 2 h d'annulation incohérente entre PHP et SQL (`>` / `>=`) → alignée.
8. « Mes réservations » affichait le statut brut (`confirmee`) → badge « Confirmée / Annulée ».

## Points restants (non corrigés)
- Pas de protection CSRF sur les formulaires POST (annuler, supprimer…).
- Pas de fuseau horaire explicite : PHP (`time()`) et MySQL (`NOW()`) doivent partager le même fuseau (ajouter `date_default_timezone_set('Africa/Tunis')` et `SET time_zone` si le serveur diffère).
- Modifier la date ou l'itinéraire d'un trajet déjà réservé ne prévient pas les passagers.
