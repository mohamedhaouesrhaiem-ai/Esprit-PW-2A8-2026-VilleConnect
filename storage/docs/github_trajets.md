# GitHub : module Trajets

La grille note la **vraie** contribution : des commits faits par la personne, au fur et à mesure, depuis son propre compte. Les conseils généraux (mot de passe Gmail, Pull Request) sont dans `github_utilisateurs.md`.

## Branches proposées
| Branche | Fichiers |
|---|---|
| `feature/trajets-securite` | `includes/mobilite_helpers.php` et les formulaires (jeton CSRF) |
| `feature/trajets-regles` | `controllers/TrajetC.php`, `controllers/ReservationC.php`, `views/front/modifier_trajet.php` |
| `feature/trajets-validation` | `assets/js/validation-trajets.js`, `reserver.php`, `proposer_trajet.php`, `trajets.php` |
| `docs/trajets` | `storage/docs/grille_trajets.md`, `storage/docs/regles_metier_trajets.md`, `storage/docs/usage_ia.md` |

Pour chaque branche : lire la différence (`git diff`), la comprendre, tester, puis seulement faire le commit.

```
git checkout -b feature/trajets-regles
git add controllers/TrajetC.php controllers/ReservationC.php views/front/modifier_trajet.php
git commit -m "feat(trajets): prix et date bloques apres une reservation"
git push -u origin feature/trajets-regles
```

## Cartes du tableau (GitHub Projects)
- CRUD des trajets (Front et Back)
- Réservations et places restantes
- Règles métier : 2 heures, conducteur bloqué, prix bloqué
- Jeton CSRF sur les formulaires
- Validation JavaScript et PHP
- Tests des scénarios de `grille_trajets.md`
