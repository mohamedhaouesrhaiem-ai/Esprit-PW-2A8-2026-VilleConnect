# VilleConnect

## Overview
This project was developed as part of the Projet Web - 2nd Year Engineering Program at **Esprit School of Engineering** (Academic Year 2026-2027).
VilleConnect is an intelligent platform for urban services. This repository contains the **Events & Participation Module** (Mohamed), the **Urban Reports Module** (Adem) ,the **Complaints Management Module** (Ela) the **Carpooling Module** (Ines), the **Local Shops & Offers Module** (Eya) and the **Users & Authentication Module** (Mohamed Jaafer).

## Features
- **Events (Événements & Participation)**: CRUD of two linked entities (**Lieu** and **Evenement**, joined by `lieu_id`) plus registrations. Front Office: search and filter events, price in DT (0 = free), remaining seats, status badge, validated registration, "Mes inscriptions" with cancellation and total, map of the venues in Tunisia (Leaflet, page `carte.php`). Back Office: manage venues (position chosen on a map) and events (with price), list/delete participants, photo of the event, statistics with revenue, filters, CSV export. Simple and advanced business rules (capacity, venue conflict, automatic status, duplicates...) are described in `storage/docs/regles_metier.md`; Git commit plan in `storage/docs/git_et_github_projects.md`. Advanced features: waiting list with automatic promotion, one participant cannot book two events less than 3 hours apart, no cancellation less than 24 h before, fill-rate bars, sorting and a printable ticket (`billet.php`). Existing databases: run `database_evenements_migration.sql`, then `database_evenements_migration_attente.sql`.
- **Reports**: Submit urban issues (Front Office), track and update their status (Back Office).
- **Complaints (Réclamations)**: Submit, edit and delete a complaint with an optional PDF attachment, read the administration's answers in the "Mes réponses" tab (Front Office); list, filter, answer (add / edit / delete answers), change the status and delete complaints, with statistics by status (Back Office). Notification bell with a red counter on both sites (new complaint → admin, answer or status change → citizen).
- **Bookings (Réservations)**: Book a sport field, a gym, a restaurant table or a leisure activity while signed in (folder `views/front/reservations/`, Front Office). Each booking starts **pending**; the opening schedule of the venue (open days, hours, exceptional closures) is checked in PHP and by a MySQL trigger (`check_booking_schedule`). "Mes réservations" shows the statuses (pending / confirmed / rejected / cancelled) and lets the citizen cancel. Back Office: statistics, filter by status, details, confirm (a confirmation e-mail is sent through Gmail SMTP, settings in `config/mail.php`) or reject, and manage venue schedules and closures (`admin_horaires.php`).
- **Users**: Sign up (captcha, terms and privacy policy), sign in, forgotten password, profile with photo. Back Office: full CRUD of the accounts (search, filters, sorting, statistics, details page), roles and business rules (`storage/docs/regles_metier_utilisateurs.md`).
- **Shopkeeper space**: a user with the *Commerçant* role manages the offers of the shops he owns (`views/front/mes_offres.php`).
- MVC Architecture using PHP Object-Oriented Programming.
- **Trajets**: Search for available rides by departure, destination and date, propose new rides, reserve available seats, manage published rides and view reservations (Front Office). Advanced features: boarding pass with a QR code scanned by the driver, reviews with stars, automatic waiting list, alerts and notifications, estimated distance / price / CO₂, statistics with CSV export (Back Office).

## Tech Stack
### Frontend
- HTML5, CSS3, JavaScript, Bootstrap 5 (eLEARNING Template)
### Backend
- PHP (POO), PDO, MySQL

## Theme (video, buttons, FR/EN)
- `assets/video/` (3D day and night videos, original), `assets/css/vc.css` (theme, colours of the logo), `assets/js/vc.js` (video, 3D buttons and cards, roundabout), `assets/js/vc-lang.js` (French/English: one line per text, `français|english`).
- It is loaded by the shared `<head>` files of the four parts of the site. The home page is `views/front/accueil.php`.

## Architecture (MVC)
```text
VilleConnect/
├── index.php          entry of the site: sign in, sign up, profile (index.php?page=...)
├── frontoffice.php    address of the citizen site
├── backoffice.php     address of the administration
├── assets/            css, js, img, video, fonts, lib
├── config/            database.php (connection), app.php (session, forms), routes.php, mail.php (e-mail password)
├── controllers/       business logic and SQL queries; compte/ = accounts
├── models/            data classes (Evenement, Lieu, Offre, Utilisateur...)
├── includes/          shared pieces: front/ and back/ (head, navbar, footer, session, guards)
├── views/             pages: front/ (citizens) and back/ (administrators)
├── uploads/           files sent by users: profils/, signalements/, reclamations/
├── storage/           docs/: diagrams, business rules, validation grid
└── *.sql              database files (database_complet.sql = everything)
```
- Front Office session: `VC_FRONT`. Back Office session: `VC_BACK`. A citizen cannot enter the Back Office, and an administrator account cannot sign in to the Front Office.
- `config`, `controllers`, `includes`, `models`, `storage` and the `.sql` files are closed to the browser (`.htaccess`).

## Security
Hashed passwords, prepared statements, escaped output, a CSRF token in every form, protected pages by role, separate sessions that expire after 30 minutes, and a wait after 5 failed sign-ins. Details in `storage/docs/grille_validation.md`.

## Contributors
- **Mohamed Houas Rhaiem** - *Événements & Participation Module*
- **Adem Touati** - *Reports & reporting Module*
- **Ela Beitah** - *Complaints Management & Support Module*
- **ines missaoui** - *Carpooling & Trajets Module*
- **Eya Ben Said** - *Commerces & offres locales*
- **Mohamed Jaafer Hannechi** - Authentication & Access Module

## Academic Context
Developed at **Esprit School of Engineering** - Tunisia (PW - 2A8 | 2026-2027)

## Getting Started
### Requirements
XAMPP with PHP 8 and MariaDB (`pdo_mysql`, `mbstring` and `fileinfo` enabled, `gd` optional for the captcha image).

### Installation
1. Clone the repository into the web folder of XAMPP (`htdocs`, or `www` if your Apache uses it), in a folder named `VilleConnect`.
2. Start **Apache** and **MySQL**.
3. In phpMyAdmin, open **Import** and choose **`database_complet.sql`**. It creates the whole `villeconnect` database.
   Already installed? Import only **`mise_a_jour.sql`**: it deletes nothing.

### Configuration
- `config/database.php`: host, database, user and password (XAMPP defaults: `root`, no password).
- `config/turnstile.php`: anti-robot check of the sign-up page. The keys in the project are the public **test** keys of Cloudflare: replace them for real protection.
- `config/mail.php`: Gmail account that sends the booking confirmations. Never commit this file. Without it, copy `config/mail.example.php`.

### Run
| Site | Address | Test account |
|---|---|---|
| Front Office | `http://localhost/VilleConnect/frontoffice.php` | `ines@example.com` (citizen), `eya@example.com` (shopkeeper) |
| Back Office | `http://localhost/VilleConnect/backoffice.php` | `admin@villeconnect.tn` |

Password of the test accounts: `Admin123!`

Without Apache: run `php -S localhost:8000` in the project folder, then open `http://localhost:8000/frontoffice.php`.

## Documentation
`storage/docs/grille_validation.md` and `storage/docs/grille_trajets.md` (validation grid), `storage/docs/regles_metier*.md` (business rules), `storage/docs/usage_ia.md` (use of AI), `storage/docs/utilisateurs/` and `storage/docs/signalements/` (diagrams).

## Acknowledgments
- Our supervisors at **Esprit School of Engineering** for their guidance.
- [ThemeWagon](https://themewagon.com/) for the eLEARNING template.
