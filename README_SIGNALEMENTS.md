# VilleConnect – Urban Reports Module (Signalements)

## Overview

This module was developed as part of the **Web Technologies Project – 2nd Year Engineering Program** at **Esprit School of Engineering** (Academic Year 2026–2027).

It lets citizens report urban problems in their city (broken streetlight, pothole, waste, green spaces), attach a photo and GPS coordinates on an interactive map, support existing reports ("Moi aussi"), and follow real-time status timelines, while the administration manages reports, answers citizens, analyzes statistics, and exports data.

## Features

**Front Office** (`Views/front/signalements.php`, `Views/front/modifier_signalement.php`)
- **Full Citizen CRUD**: create a report, edit or delete own reports while status is `"En attente"`
- **Priority & Anti-spam**: priority levels (`Faible`, `Normale`, `Urgente`) and daily limit of 3 reports per user
- **Photo upload**: JPG/PNG up to 2 MB with server-side MIME/size validation and client preview
- **Smart category suggestion**: automatic keyword-based category suggestion (e.g. `"lampadaire"` → `Éclairage`)
- **Interactive Leaflet + OpenStreetMap**: click on the map (or use GPS) to locate a problem, plus a public map of reports colored by status
- **Status timeline & Municipality answer**: visual progress (`Reçu → En cours → Résolu`), detailed `HistoriqueStatut` log, and official municipality reply
- **"Moi aussi" support & Notifications**: one-vote-per-user support button (`Soutien`) and in-site notification bell when a report's status or answer changes
- **Search, Filters, Sorting & Pagination**: filter by category/status/search, sort by newest, most supported, priority, or category, with pagination

**Back Office** (administrators only, protected by `admin_guard.php`)
- `admin_signalements.php`: status counters, filters, sorting (including by priority), pagination, Leaflet status map, modal to update status + add history note + write municipality answer, delete report
- `admin_signalement_edit.php`: full edit of a report (title, category, priority, address, map coordinates, photo, description, forward-only status, municipality answer; locked once `"Résolu"`)
- `admin_stats.php`: Chart.js dashboard (reports per category, per status, per month, per priority, resolution rate, average resolution time) + full Leaflet map
- `admin_signalements_export.php`: CSV (UTF-8 BOM for Excel) and printable PDF export
- `admin_categories.php` and `admin_categorie_edit.php`: add, edit, and delete report categories

**Security & Business Rules**: see [docs/signalements/regles_metier.md](docs/signalements/regles_metier.md) — PDO prepared statements, output escaping, CSRF token, live JS + PHP form validation, anti-spam (3/day), no duplicate (title + address), forward-only status, locked when `"Résolu"`.

## Tech Stack

### Frontend
- HTML5, CSS3, Bootstrap 5 (eLEARNING template), VilleConnect graphic charter (`Views/assets/css/signalements.css`), Leaflet + OpenStreetMap, Chart.js

### Backend
- PHP (object-oriented, MVC), PDO, MySQL

## Architecture

```text
Models/
  Signalement.php, CategorieSignalement.php, Statut.php,
  HistoriqueStatut.php, Soutien.php, NotificationSignalement.php
Controllers/
  SignalementC.php, CategorieSignalementC.php, FlashMessages.php
Views/front/
  signalements.php, modifier_signalement.php
Views/back/
  admin_signalements.php, admin_signalement_edit.php, admin_stats.php,
  admin_signalements_export.php, admin_categories.php, admin_categorie_edit.php
Views/assets/
  css/signalements.css, js/signalements.js, uploads/signalements/
database_adem.sql
docs/signalements/   diagrams, regles_metier.md, GitHub task list
```

Relations:
- `Signalement.categorie_id → CategorieSignalement.id`
- `Signalement.statut_id → Statut.id`
- `Signalement.utilisateur_id → utilisateur.id`
- `HistoriqueStatut.signalement_id → Signalement.id`
- `Soutien.(signalement_id, utilisateur_id) → Signalement.id, utilisateur.id`
- `NotificationSignalement.(utilisateur_id, signalement_id) → utilisateur.id, Signalement.id`

## Contributors

- **Adem Touatti** – Urban Reports module (Signalements)

## Academic Context

Developed at **Esprit School of Engineering – Tunisia**
Web Technologies Project 2A | 2026–2027

## Getting Started

1. Copy the folders `Models`, `Controllers`, `Views` and `docs` into your `VilleConnect` project root (no shared team file is replaced).
2. Import `database_adem.sql` in phpMyAdmin (after `database_complet.sql` / `utilisateur` table exists), or replace the Signalements section in `database_complet.sql` with `database_adem.sql`.
3. Ensure `Views/assets/uploads/signalements/` is writable by Apache/PHP.
4. Start Apache and MySQL (XAMPP), then open:
   - Front Office: `http://localhost/VilleConnect/Views/front/signalements.php`
   - Back Office: `http://localhost/VilleConnect/Views/back/admin_signalements.php`
