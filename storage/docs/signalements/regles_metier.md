# Module Signalements urbains — Règles métier

Responsable : Adem Touatti
Entités liées par des clés étrangères :
**CategorieSignalement** (1) ——< **Signalement** (N) >—— (1) **Statut**
et **Signalement** (1) ——< **HistoriqueStatut** / **Soutien** / **NotificationSignalement**

## Règles métier simples (contrôle de saisie PHP + JavaScript)

| # | Règle | Où |
|---|-------|----|
| S1 | Catégorie : nom obligatoire, entre 2 et 100 caractères, unique | `CategorieSignalementC::validateNom` + JS |
| S2 | Signalement : titre obligatoire entre 3 et 255 caractères | `SignalementC::validate` + JS |
| S3 | Signalement : description obligatoire d'au moins 10 caractères | `SignalementC::validate` + JS |
| S4 | Signalement : adresse ≤ 255 caractères ; catégorie existante ; priorité parmi `Faible`, `Normale`, `Urgente` | `SignalementC::validate` + JS |
| S5 | Photo optionnelle : format **JPG ou PNG** uniquement, taille maximale **2 Mo** | `SignalementC::handlePhotoUpload` + JS |
| S6 | Coordonnées GPS optionnelles : latitude ∈ [-90, 90], longitude ∈ [-180, 180] | `SignalementC::validate` |

## Règles métier avancées

| # | Règle | Où |
|---|-------|----|
| A1 | Seul un utilisateur connecté peut créer, modifier, supprimer ou soutenir un signalement | `SignalementC::front`, `frontEdit` |
| A2 | Une catégorie utilisée par au moins un signalement **ne peut pas être supprimée** | `CategorieSignalementC::deleteCategorie` |
| A3 | Un citoyen ne peut **modifier ou supprimer** son propre signalement que tant que son statut est **« En attente »** | `SignalementC::updateOwnSignalement`, `deleteOwnSignalement` |
| A4 | **Anti-spam journalier** : maximum **3 signalements par utilisateur et par jour** | `SignalementC::countTodayByUser` |
| A5 | **Anti-doublon** : un même utilisateur ne peut pas envoyer deux signalements avec le **même titre et la même adresse** | `SignalementC::hasDuplicateReport` |
| A6 | **Progression du statut uniquement vers l'avant** : `En attente → En cours → Résolu` (aucun retour en arrière) | `SignalementC::adminUpdateSignalement`, `adminFullUpdate` |
| A7 | Un signalement déjà **« Résolu »** est verrouillé et **ne peut plus être modifié** | `SignalementC::adminUpdateSignalement`, `adminFullUpdate`, `adminEdit` |
| A8 | **Un seul soutien (« Moi aussi ») par utilisateur** et par signalement (+ contrainte SQL `UNIQUE`) | `SignalementC::toggleSoutien` + SQL |
| A9 | Chaque changement de statut enregistre une trace dans `HistoriqueStatut` et génère une `NotificationSignalement` pour l'auteur | `SignalementC::recordHistorique`, `createNotification` |

## Fonctionnalités

**Back Office** (administrateur, protégé par `admin_guard.php`) :
- CRUD complet **Catégories** (`admin_categories.php`, `admin_categorie_edit.php`)
- CRUD complet **Signalements** (`admin_signalements.php`, `admin_signalement_edit.php`) : modification complète, changement de statut + note d'historique, réponse municipale, suppression, filtres, tri (dont priorité et soutiens), pagination, carte Leaflet
- Tableau de bord **Statistiques & Carte** (`admin_stats.php`) avec Chart.js et temps moyen de résolution
- **Export CSV & PDF** (`admin_signalements_export.php`)

**Front Office** (citoyen) :
- Création, modification et suppression tant que « En attente » (`signalements.php`, `modifier_signalement.php`)
- Suggestion automatique de catégorie par mots-clés, carte interactive Leaflet, upload photo, bouton « Moi aussi », timeline des statuts, réponse de la municipalité, cloche de notifications, tri, filtres et pagination.

## Jointures utilisées
- `Signalement JOIN CategorieSignalement JOIN Statut LEFT JOIN utilisateur` : affichage complet, filtres et exports.
- `HistoriqueStatut LEFT JOIN Statut JOIN Statut LEFT JOIN utilisateur` : chronologie des statuts.
- `NotificationSignalement JOIN Signalement` : notifications citoyennes.
- `CategorieSignalement LEFT JOIN Signalement ... GROUP BY` : statistiques par catégorie.
