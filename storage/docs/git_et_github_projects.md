# Plan Git et tableau GitHub Projects (module Événements)

## Commits conseillés (un commit = une idée)
```
git checkout -b feature/evenements
git add database_complet.sql database.sql database_evenements_migration.sql
git commit -m "feat(db): ajout capacite, contrainte UNIQUE inscription, ON DELETE RESTRICT"
git add models/Lieu.php models/Evenement.php
git commit -m "feat(models): classes Lieu et Evenement avec capacite"
git add controllers/LieuC.php views/back/admin_lieux.php views/back/add_lieu.php views/back/edit_lieu.php includes/back/form_lieu.php includes/back/sidebar.php
git commit -m "feat(lieu): CRUD complet des lieux (BO) avec validation PHP"
git add controllers/EvenementC.php views/back/admin_events.php views/back/add_event.php views/back/edit_event.php includes/back/form_event.php
git commit -m "feat(evenement): CRUD des evenements avec jointure Lieu, recherche et filtres"
git commit -m "feat(regles): regles metier avancees (capacite, conflit de lieu, statut auto)"
git add controllers/InscriptionC.php views/back/admin_inscriptions.php views/back/export_inscriptions.php
git commit -m "feat(inscription): liste des inscrits, suppression et export CSV (BO)"
git add assets/js/validation-events.js
git commit -m "feat(js): controle de saisie JavaScript des formulaires"
git add views/front/events.php views/front/inscription.php views/front/mes_inscriptions.php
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
| To do | Diagramme de classes et cas d'utilisation dans storage/docs/ |
| To do | Intégration finale avec les autres modules |
