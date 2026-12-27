# Module Trajets (covoiturage) — Documentation et règles métier

Responsable : Ines Missaoui
Entités liées par jointure : **Utilisateur** (1) ——< **Trajet** (N) ——< **Reservation** (N) >—— (1) **Utilisateur** (passager)

## Modèle de données

| Table | Colonnes principales |
|-------|----------------------|
| `Trajet` | `id`, `conducteur_id` → utilisateur, `depart`, `arrivee`, `date_depart`, `places` (1–8), `prix` (0–999,99), `statut` (`actif` / `annule`) |
| `Reservation` | `id`, `trajet_id` → Trajet (`ON DELETE CASCADE`), `passager_id` → utilisateur, `nb_places`, `statut` (`confirmee` / `annulee`), `date_reservation` |

Places libres d'un trajet = `places` − somme des `nb_places` des réservations **confirmées** (calculé dans `TrajetC::getBase`).
Le statut affiché (À venir / Complet / Terminé / Annulé) est calculé par `mobiliteStatut()`.

## Règles de saisie (simples)

| # | Règle | Où |
|---|-------|----|
| S1 | Conducteur : compte actif, pas un administrateur (un ancien conducteur reste accepté sur son trajet) | `TrajetC::validate` + JS |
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
| A13 | Quand des passagers ont réservé, le conducteur ne change plus l'itinéraire, la date ni le prix : seulement les places | `TrajetC::changeAccord`, `majTrajet` |
| A14 | Les trajets d'un conducteur bloqué ne sont ni affichés ni réservables | `TrajetC::rechercher`, `ReservationC::reserver` |
| A15 | Tout formulaire POST doit porter le jeton CSRF de la session | `mobiliteCsrfValide` |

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

9. Les formulaires POST n'avaient pas de jeton CSRF → règle A15.
10. Le formulaire de `reserver.php` n'avait pas l'identifiant attendu par le JavaScript : sa validation ne marchait pas → `id="formReservation"`.
11. `proposer_trajet.php` affichait des avertissements PHP si un champ manquait → `mobiliteChamp()`.
12. La recherche acceptait une date impossible (31 février) → vérification avec `DateTime`.
13. Un message d'erreur qui disparaissait au moment du clic déplaçait le bouton et le clic se perdait → vérification pendant la saisie.
14. PHP et MySQL pouvaient avoir une heure différente → fuseau fixé dans `config/database.php`.

## Métiers avancés

Tables : `Embarquement`, `AvisTrajet`, `AttenteTrajet`, `AlerteTrajet`, `NotificationTrajet` (`sql/trajets_metier.sql`, créées toutes seules par `installerMetierTrajets()`).

| # | Règle | Où |
|---|-------|----|
| B1 | Chaque réservation a une carte d'embarquement avec un code unique de 6 caractères, dessiné en QR code | `EmbarquementC::getCarte`, `carte_embarquement.php` |
| B2 | Seul le conducteur du trajet valide un code, une seule fois, de 2 h avant à 12 h après le départ | `EmbarquementC::valider` |
| B3 | Un passager à bord ne modifie plus sa réservation | `ReservationC::modifierPlaces` |
| B4 | On note le conducteur (1 à 5) une seule fois, après le départ, et seulement si on était à bord | `AvisTrajetC::refus` |
| B5 | Liste d'attente seulement si les places demandées ne sont pas libres ; une inscription par passager | `AttenteTrajetC::inscrire` |
| B6 | Une place se libère : réservation automatique pour le premier dont la demande tient, sauf à moins de 2 h du départ | `AttenteTrajetC::promouvoir` |
| B7 | 5 alertes au maximum par personne, pas deux fois le même itinéraire | `AlerteTrajetC::ajouter` |
| B8 | Nouveau trajet : les personnes qui ont une alerte sur l'itinéraire sont prévenues | `AlerteTrajetC::prevenir` |
| B9 | Réservation, annulation, modification et suppression : les personnes concernées sont prévenues | `NotificationTrajetC::envoyer` |
| B10 | Distance = haversine × 1,25 ; prix conseillé = 0,10 DT/km (au moins 1 DT) ; CO₂ = 0,17 kg/km par passager | `includes/mobilite_metier.php` |
| B11 | Niveau du conducteur : étoile (3 avis et 4,5 de moyenne), éco (10 passagers), habitué (3 passagers) | `AvisTrajetC::getBilan` |

**Limites à connaître :** la distance, la durée, le prix et le CO₂ sont des estimations ; les valeurs 1,25, 0,10 et 0,17 sont des hypothèses du projet, à justifier ou à changer. La caméra marche sur `localhost` ou en HTTPS ; sinon, taper le code ou choisir une photo.

Bibliothèques : `qrcode-generator` (licence MIT) dessine le QR code, `jsQR` (licence Apache 2.0) le lit.
