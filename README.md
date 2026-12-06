# VilleConnect - Modules Événements, Signalements & Administration

## Overview
This project was developed as part of the Projet Web - 2nd Year Engineering Program at **Esprit School of Engineering** (Academic Year 2026-2027).
VilleConnect is an intelligent platform for urban services. This repository contains the **Events & Participation Module** (Mohamed), the **Urban Reports Module** (Adem) ,the **Administration, Moderation & Statistics Module** (Ela) and **Carpooling Module** (ines).

## Features
- **Events**: View city events, register online (Front Office), manage events (Back Office).
- **Reports**: Submit urban issues (Front Office), track and update their status (Back Office).
- **Administration**: Statistics dashboard, user moderation (block/unblock), removal of inappropriate reports, admin management and an action log (Back Office).
- **Coupons**: printed coupon codes are generated in batches (Back Office, CSV export) and verified by customers on the Offres page (Front Office); each coupon is single-use and expires. A valid code unlocks one roulette draw for a random gain of 10–100 DT.
- MVC Architecture using PHP Object-Oriented Programming.
- **Trajets**: Search for available rides by departure, destination and date, propose new rides, reserve available seats, manage published rides and view reservations (Front Office).

## Tech Stack
### Frontend
- HTML5, CSS3, JavaScript, Bootstrap 5 (eLEARNING Template)
### Backend
- PHP (POO), PDO, MySQL

## Coupon setup

`config.php` connects to the MySQL database named `villeconnect`. The SQL files currently use two different names: `database.sql` creates and selects `villeconnect_evenements`, while `database_eya.sql` and `database_eya_coupons.sql` select `villeconnect`. Until the team aligns those names, importing `database.sql` alone does not create the database used by this feature. The smallest team-side fix is to change the three `villeconnect_evenements` references in `database.sql` to `villeconnect`.

- Fresh install order: import `database.sql` for Events (it creates `villeconnect_evenements`), create the `villeconnect` database, then import `database_eya.sql`. That last script creates Commerce/Offre/Coupon and test coupons. **It is destructive:** it drops existing `Commerce`, `Offre` and `Coupon` tables before recreating them.
- Existing install order: keep the existing `villeconnect` Commerce/Offre tables, import `database.sql` separately for Events if needed, then import `database_eya_coupons.sql` into `villeconnect`. It adds Coupon and test coupons without dropping the existing tables; this is the safe option for an existing installation.

For an existing VilleConnect installation that already has the Coupon table, import `database_eya_coupon_roulette.sql` once into `villeconnect` to add the saved roulette gain column. New installs using either Coupon schema already get that column.

Test codes inserted by the SQL scripts: `TEST-2345` (available), `TEST-USED` (already used), and `TEST-EXPR` (expired).

## Architecture
- `Models/`: data classes (Evenement, Lieu, Inscription, Signalement, Admin, JournalAction)
- `Controllers/`: business logic and database access
- `Views/front/`: Front Office pages, with shared components in `Views/includes/`
- `Views/back/`: Back Office pages, with shared components in `Views/back/partials/` and `layout.php`
- `Views/front/`: Front Office pages for Events, Reports and Carpooling, with shared components in `Views/includes/`.

## Contributors
- **Mohamed Houas Rhaiem** - *Events Module*
- **Adem Touati** - *Reports Module*
- **Ela Beitah** - *Administration, Moderation & Statistics Module*
- **ines missaoui** - *Carpooling / Trajets Module*
- **Eya Ben Said** - *Commerces & offres locales*

## Academic Context
Developed at **Esprit School of Engineering** - Tunisia (PW - 2A8 | 2026-2027)

## Getting Started
1. Clone the repository into `htdocs`.
2. Import `database.sql` (for Events) into phpMyAdmin.
3. Import `database_adem.sql` (for Reports) into phpMyAdmin.
4. Import `database_ela.sql` (for Administration) into phpMyAdmin.
5. Open the Front Office:
   - Events: `http://localhost/VilleConnect/Views/front/events.php`
   - Reports: `http://localhost/VilleConnect/Views/front/signalements.php`
   - Trajets: `http://localhost/VilleConnect/Views/front/trajets.php`
6. Back Office: `http://localhost/VilleConnect/Views/back/admin_dashboard.php` (Statistics), `admin_events.php`, `admin_signalements.php`, `admin_moderation.php`, `admin_admins.php` and `admin_journal.php`.

## Acknowledgments
- Our supervisors at **Esprit School of Engineering** for their guidance.
- [ThemeWagon](https://themewagon.com/) for the eLEARNING template.
