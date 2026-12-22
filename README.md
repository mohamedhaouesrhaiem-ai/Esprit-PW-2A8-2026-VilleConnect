# VilleConnect

## Overview
This project was developed as part of the Projet Web - 2nd Year Engineering Program at **Esprit School of Engineering** (Academic Year 2026-2027).
VilleConnect is an intelligent platform for urban services. This repository contains the **Events & Participation Module** (Mohamed), the **Urban Reports Module** (Adem) ,the **Complaints Management Module** (Ela) the **Carpooling Module** (Ines), the **Local Shops & Offers Module** (Eya) and the **Users & Authentication Module** (Mohamed Jaafer).

## Features
- **Events (Événements & Participation)**: CRUD of two linked entities (**Lieu** and **Evenement**, joined by `lieu_id`) plus registrations. Front Office: search and filter events, price in DT (0 = free), remaining seats, status badge, validated registration, "Mes inscriptions" with cancellation and total, map of the venues in Tunisia (Leaflet, page `carte.php`). Back Office: manage venues (position chosen on a map) and events (with price), list/delete participants, statistics with revenue, filters, CSV export. Simple and advanced business rules (capacity, venue conflict, automatic status, duplicates...) are described in `docs/regles_metier.md`; Git commit plan in `docs/git_et_github_projects.md`. Advanced features: waiting list with automatic promotion, one participant cannot book two events less than 3 hours apart, no cancellation less than 24 h before, fill-rate bars, sorting and a printable ticket (`billet.php`). Existing databases: run `database_evenements_migration.sql`, then `database_evenements_migration_attente.sql`.
- **Reports**: Submit urban issues (Front Office), track and update their status (Back Office).
- **Complaints (Réclamations)**: Submit, edit and delete a complaint with an optional PDF attachment, read the administration's answers in the "Mes réponses" tab (Front Office); list, filter, answer (add / edit / delete answers), change the status and delete complaints, with statistics by status (Back Office). Notification bell with a red counter on both sites (new complaint → admin, answer or status change → citizen).
- **Bookings (Réservations)**: Book a sport field, a gym, a restaurant table or a leisure activity while signed in (folder `reservations/`, Front Office). Each booking starts **pending**; the opening schedule of the venue (open days, hours, exceptional closures) is checked in PHP and by a MySQL trigger (`check_booking_schedule`). "Mes réservations" shows the statuses (pending / confirmed / rejected / cancelled) and lets the citizen cancel. Back Office: statistics, filter by status, details, confirm (a confirmation e-mail is sent through Gmail SMTP, settings in `reservations/includes/mail.php`) or reject, and manage venue schedules and closures (`admin_horaires.php`).
- **Users**: Sign up (with captcha and acceptance of the terms and privacy policy), sign in, forgotten password, profile, and user management for the administrator (folder `utilisateurs/`).
- MVC Architecture using PHP Object-Oriented Programming.
- **Trajets**: Search for available rides by departure, destination and date, propose new rides, reserve available seats, manage published rides and view reservations (Front Office).

## Tech Stack
### Frontend
- HTML5, CSS3, JavaScript, Bootstrap 5 (eLEARNING Template)
### Backend
- PHP (POO), PDO, MySQL

## Architecture
- `Models/`: data classes (Evenement, Lieu, Inscription, Signalement, Commerce, Offre, Trajet, Reclamation, ReponseReclamation)
- `Controllers/`: business logic and database access
- `Views/front/`: Front Office pages, with shared components in `Views/includes/`
- `Views/back/`: Back Office pages, with shared components in `Views/back/partials/` and `layout.php`
- `utilisateurs/`: Users & authentication module (sign in, sign up, profile, users management), sharing the same session and database.

## Contributors
- **Mohamed Houas Rhaiem** - *Events Module*
- **Adem Touati** - *Reports Module*
- **Ela Beitah** - *Complaints Management Module*
- **ines missaoui** - *Carpooling / Trajets Module*
- **Eya Ben Said** - *Commerces & offres locales*
- **Mohamed Jaafer Hannechi** - *Users & Authentication Module*

## Academic Context
Developed at **Esprit School of Engineering** - Tunisia (PW - 2A8 | 2026-2027)

## Getting Started
1. Clone the repository into `htdocs` (folder `VilleConnect`).
2. Start **Apache** and **MySQL** in XAMPP.
3. In phpMyAdmin, import **`database_complet.sql`**: it creates the whole `villeconnect` database (all modules, in the right order).
4. The project has **two sites**, both starting with the sign-in page:
   - **VilleConnect (Front Office)**: `http://localhost/VilleConnect/` → sign in → the city site (events, reports, shops, rides, bookings, complaints).
   - **Admin (Back Office)**: `http://localhost/VilleConnect/admin/` → sign in as administrator → management pages.
   - Administrator: `admin@villeconnect.tn` / `Admin123!`
   - Test citizens (`ines@example.com`, `adem@example.com`...): password `Admin123!`
5. Or, without Apache: in the `VilleConnect` folder run `php -S localhost:8000` and open `http://localhost:8000/` (site) or `http://localhost:8000/admin/` (admin).

## Acknowledgments
- Our supervisors at **Esprit School of Engineering** for their guidance.
- [ThemeWagon](https://themewagon.com/) for the eLEARNING template.
