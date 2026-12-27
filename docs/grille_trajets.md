# Grille de validation : partie Trajets (covoiturage)

Responsable : Ines Missaoui. La grille porte sur les utilisateurs ; ce document montre les mêmes exigences dans le module Trajets, qui dépend des utilisateurs (conducteur et passager).
« Indiv » = point noté pour chaque étudiant.

## 1. Maîtrise technique

### 1.1 CRUD
| Opération | Trajet, citoyen | Trajet, administrateur | Réservation |
|---|---|---|---|
| Ajouter | `proposer_trajet.php` | `add_trajet.php` | `reserver.php` |
| Consulter | `trajets.php` (recherche), `mes_trajets.php` | `admin_trajets.php` (recherche, filtre, statistiques) | `mes_reservations.php`, `reservations_trajet.php`, `admin_trajet_reservations.php` |
| Modifier | `modifier_trajet.php` | `edit_trajet.php` | `modifier_reservation.php` |
| Supprimer | annulation (le trajet reste dans l'historique) | suppression définitive ou annulation | annulation ; l'administrateur peut rétablir |

Le SQL est dans `controllers/TrajetC.php` et `controllers/ReservationC.php`.

### 1.2 Rôles et règles métier
| Rôle | Droits |
|---|---|
| Visiteur | cherche un trajet, ne réserve pas |
| Citoyen, commerçant | conducteur de ses trajets, passager sur ceux des autres |
| Administrateur | gère tous les trajets et réservations dans le Back Office |

Toutes les règles (S1 à S7, A1 à A15, B1 à B11) sont dans `regles_metier_trajets.md`.

### 1.3 Sécurité, sessions, contrôle d'accès
| Sujet | Où |
|---|---|
| Pages protégées | `includes/front/front_guard.php`, `includes/back/admin_guard.php` |
| Chacun ses données : le `conducteur_id` et le `passager_id` viennent de la session, jamais du formulaire | `$uid` dans les pages, vérifié encore dans le SQL |
| CSRF : un jeton dans chaque formulaire POST du module | `mobiliteChampCsrf()`, `mobiliteCsrfValide()` |
| Compte bloqué : ses trajets sont cachés et non réservables | `TrajetC::rechercher()`, `ReservationC::reserver()` |
| Injection SQL : requêtes préparées ; XSS : `htmlspecialchars` | contrôleurs, vues |
| Deux réservations en même temps : transaction et `SELECT ... FOR UPDATE` | `ReservationC::reserver()` |

### 1.4 Comprendre et expliquer le code (indiv)
**Le chemin d'une réservation, à savoir raconter :**
1. `reserver.php` inclut `front_guard.php` : sans connexion, retour à la page de connexion.
2. Le JavaScript contrôle le nombre de places, puis le PHP refait le contrôle et vérifie le jeton CSRF.
3. `ReservationC::reserver()` ouvre une transaction et verrouille le trajet.
4. Il vérifie dans l'ordre : trajet actif et futur, conducteur actif, pas son propre trajet, pas déjà réservé, assez de places.
5. `INSERT`, `commit`, puis redirection vers « Mes réservations ». Une erreur annule tout (`rollBack`).

**Questions probables :**
- Pourquoi `FOR UPDATE` ? Il reste 1 place et deux passagers cliquent ensemble : le deuxième attend le premier, puis voit 0 place.
- Pourquoi une transaction pour annuler un trajet ? Le trajet et ses réservations changent ensemble, ou rien ne change.
- Pourquoi ne pas enregistrer les places restantes ? Elles se calculent : `places` moins les réservations confirmées. Une valeur enregistrée pourrait devenir fausse.
- Pourquoi annuler au lieu de supprimer côté citoyen ? Les passagers gardent la trace de leur réservation.
- Pourquoi valider en PHP si le JavaScript le fait ? Le JavaScript peut être désactivé.
- Pourquoi bloquer le prix après une réservation ? Le passager a accepté un prix : on ne le change pas sans lui.

## 2. Performance et qualité
- **2.1 Validation** : JavaScript dans `assets/js/validation-trajets.js`, PHP dans `TrajetC::validate()`, sur les formulaires proposer, modifier, réserver, modifier une réservation, rechercher, et ceux de l'administrateur.
- **2.2 Intégration** : même base, mêmes comptes et même design que le reste du site ; français, anglais, téléphone, confirmation avant annulation ou suppression.

## 3 et 4. À faire soi-même (indiv)
- Git et tableau GitHub : `github_trajets.md`.
- Usage de l'IA : `usage_ia.md`, partie « Ma relecture ».

## Démonstration (5 minutes)
Avant : importer `sql/database_complet.sql`. Mot de passe des comptes : `Admin123!`

| # | Compte | Action | Résultat attendu |
|---|---|---|---|
| 1 | aucun | ouvrir `views/front/proposer_trajet.php` | renvoi vers la connexion |
| 2 | `ines@example.com` | envoyer le formulaire vide | messages rouges (JavaScript) |
| 3 | Ines | publier Tunis → La Marsa, 3 places | « Trajet publié » |
| 4 | Ines | publier un autre trajet 1 h après | refus : moins de 2 heures |
| 5 | `adem@example.com` (autre navigateur) | chercher ce trajet et réserver 2 places | « Réservation confirmée » |
| 6 | Adem | réserver encore le même trajet | refus : déjà réservé |
| 7 | Ines | changer le prix de ce trajet | refus : seulement les places |
| 8 | Ines | annuler le trajet | la réservation d'Adem passe à « Annulée » |
| 9 | `admin@villeconnect.tn` (Back Office) | ajouter, modifier, supprimer un trajet | messages verts |

## Démonstration des métiers avancés
Avant : importer `sql/demo_trajets.sql` (pas plus d'une heure avant : un trajet part 1 heure après l'import). Inutile si `database_complet.sql` vient d'être importé.

| # | Compte | Action | Résultat attendu |
|---|---|---|---|
| 1 | Adem | Mes réservations, « Carte » du trajet Lac 1 → La Marsa | carte avec QR code (code `DEMO22`) |
| 2 | Ines (autre navigateur) | Mes trajets, « Passagers et embarquement », « Scanner le QR code » (ou taper le code) | « Adem Touati est à bord », et la carte d'Adem change toute seule |
| 3 | Adem | « Donner un avis » sur Tunis → Sousse | la note d'Ines change dans la recherche |
| 4 | Eya | trajet complet Ariana → Sidi Bou Saïd, « Rejoindre la liste d'attente » | Position 1 |
| 5 | Adem | annuler sa réservation de ce trajet | Eya est réservée automatiquement et reçoit une notification |
| 6 | Eya puis Ines | Eya crée une alerte, Ines publie ce trajet | la cloche d'Eya affiche le nouveau trajet |
| 7 | administrateur | « Statistiques trajets », « Exporter en CSV » | graphiques et fichier Excel |

**Questions probables :**
- Pourquoi un code et pas le numéro de réservation dans le QR ? Le numéro se devine (1, 2, 3...), le code est tiré au hasard.
- Pourquoi noter seulement après embarquement ? Pour éviter les faux avis.
- Que se passe-t-il si la première personne en attente veut 2 places et qu'une seule se libère ? On passe à la suivante dont la demande tient ; la première reste en tête.
