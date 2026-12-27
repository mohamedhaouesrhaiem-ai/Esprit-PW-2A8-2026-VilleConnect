# GitHub : module Utilisateurs

La grille note la **vraie** contribution de chacun : commits faits par la personne, au fur et à mesure, depuis son propre compte GitHub.
Un seul gros commit la veille, ou les commits d'un autre, se voient dans l'historique.

## Avant de pousser
- Vérifier que `config/mail.php` n'est pas envoyé (`git status` ne doit pas le montrer). Il est dans `.gitignore`.
- Si le mot de passe Gmail a déjà été poussé, le révoquer dans le compte Google : l'enlever du code ne suffit pas, il reste dans l'historique.

## Branches proposées
| Branche | Contenu |
|---|---|
| `feature/utilisateurs-crud` | `UtilisateurC.php`, pages `*_utilisateur*.php` |
| `feature/utilisateurs-securite` | `config/session.php`, `TentativeConnexion.php`, gardes |
| `feature/commercant-offres` | `mes_offres.php`, `commercant_guard.php`, propriétaire du commerce |
| `feature/validation` | `assets/js/validation.js` et contrôles PHP |

Pour chaque branche : relire et tester, faire de petits commits, pousser, ouvrir une Pull Request, la faire relire par un camarade, puis fusionner.

```
git checkout -b feature/utilisateurs-crud
git add controllers/UtilisateurC.php views/back/admin_utilisateurs.php
git commit -m "feat(utilisateurs): recherche, filtres et statistiques"
git push -u origin feature/utilisateurs-crud
```

## Cartes du tableau (GitHub Projects)
Une carte = une tâche, une personne, un état qui suit la réalité (À faire, En cours, Terminé).
- CRUD des utilisateurs
- Rôles et règles métier
- Sessions et protection des pages
- Limite des tentatives de connexion
- Espace commerçant
- Validation JavaScript et PHP
- Tests avant la validation
- README et documentation
