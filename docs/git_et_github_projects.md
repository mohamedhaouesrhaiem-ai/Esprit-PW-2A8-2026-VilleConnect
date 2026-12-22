# Plan Git et tableau GitHub Projects (module Événements)

## Commits conseillés (un commit = une idée)
```
git checkout -b feature/evenements
git add database_complet.sql database.sql database_evenements_migration.sql
git commit -m "feat(db): ajout capacite, contrainte UNIQUE inscription, ON DELETE RESTRICT"
git add Models/Lieu.php Models/Evenement.php
git commit -m "feat(models): classes Lieu et Evenement avec capacite"
git add Controllers/LieuC.php Views/back/admin_lieux.php Views/back/add_lieu.php Views/back/edit_lieu.php Views/back/partials/form_lieu.php Views/back/partials/sidebar.php
git commit -m "feat(lieu): CRUD complet des lieux (BO) avec validation PHP"
git add Controllers/EvenementC.php Views/back/admin_events.php Views/back/add_event.php Views/back/edit_event.php Views/back/partials/form_event.php
git commit -m "feat(evenement): CRUD des evenements avec jointure Lieu, recherche et filtres"
git commit -m "feat(regles): regles metier avancees (capacite, conflit de lieu, statut auto)"
git add Controllers/InscriptionC.php Views/back/admin_inscriptions.php Views/back/export_inscriptions.php
git commit -m "feat(inscription): liste des inscrits, suppression et export CSV (BO)"
git add Views/assets/js/validation-events.js
git commit -m "feat(js): controle de saisie JavaScript des formulaires"
git add Views/front/events.php Views/front/inscription.php Views/front/mes_inscriptions.php
git commit -m "feat(fo): evenements, inscription validee et mes inscriptions"
git add docs README.md
git commit -m "docs: regles metier et README du module Evenements"
git push -u origin feature/evenements   # puis Pull Request vers main
```

## Cartes du tableau GitHub Projects
| Colonne | Carte |
|---------|-------|
| Done | Base de données (Lieu, Evenement, Inscription) |
| Done | CRUD Lieu (BO) |
| Done | CRUD Evenement avec jointure (BO) |
| Done | Règles métier simples et avancées |
| Done | Validation JavaScript + PHP |
| Done | Front Office : liste, inscription, mes inscriptions |
| Done | Statistiques, filtres, export CSV |
| To do | Diagramme de classes et cas d'utilisation dans docs/ |
| To do | Intégration finale avec les autres modules |
