# VilleConnect — Module Réservations (version 2)

Prototype PHP/MySQL simple (PDO, sans framework, sans bibliothèque externe). Les établissements, horaires et tarifs sont des données fictives de démonstration.

## Ce qui a changé

- **Deux rôles** : utilisateur normal (`user`) et administrateur (`admin`), avec inscription / connexion / déconnexion.
- **Statuts** : `pending` (en attente), `confirmed` (confirmée), `rejected` (refusée). Le statut `cancelled` (annulée) est conservé pour l'annulation faite par l'utilisateur.
- **Workflow** : l'utilisateur choisit un établissement, une date et une heure → vérification des horaires → la réservation est enregistrée en `pending` → l'administrateur confirme ou refuse → e-mail envoyé **seulement** à la confirmation.
- **Horaires par établissement** (tables `venue_schedules` et `venue_closures`) : jours d'ouverture, heures d'ouverture/fermeture, jours de repos, fermetures exceptionnelles. Vérifié en PHP (message clair) **et** par un trigger MySQL (`check_booking_schedule`).
- **Capacité illimitée** : plus aucune limite par créneau (la colonne `slot_capacity` existe encore mais n'est plus utilisée).
- **Utilisateur** : voit uniquement ses réservations et peut annuler les siennes (requête `WHERE user_id = ?`).
- **Administrateur** : `admin.php` (liste, filtres par statut, confirmer / refuser), `admin_booking.php` (détails), `admin_schedule.php` (horaires et fermetures).

## Fichiers

| Fichier | Rôle |
|---|---|
| `config.php` | Connexion PDO, réglages Gmail SMTP, textes communs |
| `includes/auth.php` | Petites fonctions de connexion (`require_login`, `require_admin`...) |
| `includes/mail.php` | Envoi de l'e-mail de confirmation par Gmail SMTP |
| `login.php`, `register.php`, `logout.php` | Comptes |
| `index.php` | Exploration (inchangé) |
| `book.php` | Réservation + vérification des horaires |
| `my_bookings.php` | Mes réservations + annulation |
| `admin.php`, `admin_booking.php`, `admin_schedule.php` | Espace administrateur |
| `assets/style.css`, `assets/app.js` | CSS et JavaScript (design conservé, quelques classes ajoutées en fin de fichier) |
| `database.sql` | Schéma, trigger et données de démonstration |

## Installation locale (XAMPP)

1. Copier le dossier dans `xampp/htdocs/villeconnect_reservations`.
2. Démarrer **Apache** et **MySQL** dans XAMPP.
3. Ouvrir phpMyAdmin → onglet **Importer** → choisir `database.sql`.
   ⚠️ Ce fichier **supprime et recrée** les tables du module (données de démonstration). Importer l'ancienne version puis celle-ci est donc sans problème, mais les anciennes réservations seront perdues.
4. Vérifier `config.php` (par défaut : `root`, sans mot de passe).
5. Ouvrir `http://localhost/villeconnect_reservations/`.

### Compte administrateur

Le module d'origine n'avait ni comptes ni connexion. Un administrateur est donc créé par `database.sql` :

- e-mail : `admin@villeconnect.tn`
- mot de passe : `password` (démo, à changer)

Pour utiliser **votre** compte administrateur existant : créez-le avec « Inscription », puis dans phpMyAdmin, table `users`, passez la colonne `role` de `user` à `admin`.
À l'intégration au projet principal, remplacer la table `users` par votre table `Utilisateur` / `Admin` et adapter la connexion.

## Configurer Gmail SMTP

1. Sur le compte Gmail qui enverra les e-mails, activer la **validation en deux étapes** (myaccount.google.com → Sécurité).
2. Créer un **mot de passe d'application** : myaccount.google.com → Sécurité → *Mots de passe des applications*. Google donne 16 lettres.
3. Dans `config.php` :
   ```php
   $smtp_user = 'votre.adresse@gmail.com';
   $smtp_pass = 'abcdefghijklmnop';   // le mot de passe d'application, sans espaces
   ```
4. Dans XAMPP, l'extension `openssl` doit être active (c'est le cas par défaut ; sinon décommenter `extension=openssl` dans `php.ini`).
5. Si l'e-mail échoue avec « certificate verify failed » : mettre `$smtp_verify_ssl = false;` **en local uniquement**.

Si l'e-mail ne part pas, la réservation est quand même confirmée et un message rouge explique l'erreur à l'administrateur.

## Scénario de test (à faire une fois installé)

1. Se connecter en admin → ouvrir « Horaires » : vérifier que Bowling City est fermé le lundi et Le Jasmin fermé le 25/12/2026.
2. Créer un compte utilisateur, réserver Bowling City un **lundi** → refusé (jour de repos).
3. Réserver Arena Five un jour futur à 09:00 → accepté, statut « En attente », **aucun e-mail**.
4. Réserver plusieurs fois le même créneau → toujours accepté (capacité illimitée).
5. Se connecter en admin → « Confirmer » → e-mail reçu (nom de l'établissement, date, heure).
6. Réserver à nouveau, puis « Refuser » → statut « Refusée », **aucun e-mail**.
7. Côté utilisateur : annuler une réservation → statut « Annulée ».
8. Utilisateur normal : ouvrir `admin.php` → « Accès réservé à l'administrateur ».
9. Modifier un horaire dans « Horaires » (ex. fermer Arena Five le dimanche) puis tenter une réservation ce jour-là → refusée.
10. Trigger : dans phpMyAdmin, insérer à la main une réservation un jour de repos → erreur « Etablissement ferme ».

## Limites connues (prototype)

- Pas de protection CSRF ni de limitation de tentatives de connexion.
- Les heures proposées dans le formulaire viennent encore de `venues.opening_slots` ; les horaires de `venue_schedules` décident si la réservation est acceptée.
- Seule une réservation « En attente » peut être confirmée ou refusée par l'administrateur.
