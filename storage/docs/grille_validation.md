# Grille de validation : où se trouve chaque point

Lien entre la grille (100 points) et le projet, avec la démonstration à faire devant l'enseignant.
« Indiv » = point noté pour chaque étudiant.

## 1. Maîtrise technique (40)

### 1.1 CRUD des utilisateurs (10)
| Opération | Page | Code |
|---|---|---|
| Ajouter | `views/back/add_utilisateur.php` (et inscription : `index.php?page=signup`) | `UtilisateurC::ajouter()` |
| Consulter | `views/back/admin_utilisateurs.php` (recherche, filtres, tri), `utilisateur_details.php` | `getUtilisateurs()`, `getUtilisateur()` |
| Modifier | `views/back/edit_utilisateur.php` (et profil : `index.php?page=profile`) | `UtilisateurC::modifier()` |
| Supprimer | bouton « Supprimer » de la liste, avec confirmation | `refusSuppression()` puis `supprimer()` |

**Démonstration :** créer un compte, le chercher, ouvrir ses détails, le modifier, se connecter avec, puis le supprimer.

### 1.2 Rôles et règles métier (10)
| Rôle | Ce qu'il peut faire |
|---|---|
| Administrateur | Back Office complet. Ne se connecte pas au Front Office. |
| Commerçant | Front Office + « Mes offres » : il gère les offres de ses commerces seulement. |
| Citoyen | Front Office. |

Les règles sont expliquées dans `storage/docs/regles_metier_utilisateurs.md` (utilisateurs), `regles_metier.md` (événements) et `regles_metier_trajets.md` (trajets).

**Démonstration :** se connecter avec `eya@example.com` (commerçante) puis `ines@example.com` (citoyenne) et ouvrir `views/front/mes_offres.php` : la citoyenne est renvoyée à l'accueil.

### 1.3 Sécurité, sessions, contrôle d'accès (12)
| Sujet | Où |
|---|---|
| Mot de passe haché (`password_hash`, `password_verify`) | `models/Utilisateur.php`, `UtilisateurC.php` |
| Session : cookie `HttpOnly` + `SameSite`, expiration après 30 min, nouvel identifiant à la connexion | `config/session.php`, `session_regenerate_id()` |
| Deux sessions séparées (`VC_FRONT`, `VC_BACK`) | `includes/front/session.php`, `includes/back/session_admin.php` |
| Pages protégées | `includes/back/admin_guard.php`, `includes/front/front_guard.php`, `commercant_guard.php` |
| Rôle et statut relus dans la base à chaque page : un compte bloqué est déconnecté tout de suite | mêmes fichiers |
| 5 échecs de connexion = 10 minutes d'attente | `models/TentativeConnexion.php` |
| Injection SQL : requêtes préparées | tous les contrôleurs |
| XSS : `htmlspecialchars` à l'affichage | toutes les vues |
| CSRF : jeton secret dans **tous** les formulaires POST ; sans lui, le PHP refuse. Cookie `SameSite=Lax` en plus | `includes/csrf.php` (`champCsrf()`, `exigerCsrf()`), `check_csrf()`, `adminCsrfValide()`, `mobiliteCsrfValide()` |
| Robots : case Turnstile, ou code image sans Internet | `includes/captcha.php`, `config/turnstile.php` (clés de test : elles acceptent tout le monde) |
| Mot de passe oublié : jeton aléatoire, haché, valable 1 heure, une seule utilisation | `models/ReinitialisationMdp.php` |

**Démonstration :** ouvrir `views/back/admin_utilisateurs.php` sans connexion ; bloquer un compte connecté dans un autre onglet ; se tromper 5 fois de mot de passe.

### 1.4 Comprendre et expliquer le code (8, indiv)
Le chemin d'une requête, à savoir raconter : `edit_utilisateur.php` inclut `admin_guard.php` (accès) → appelle `UtilisateurC::valider()` (contrôle) → `refusModification()` (règle métier) → `modifier()` (SQL) → redirection vers la liste.

Questions probables :
- Pourquoi hacher et pas chiffrer ? Un hachage ne se « décrypte » pas : même avec la base, on n'a pas les mots de passe.
- Pourquoi `session_regenerate_id()` ? Pour qu'un identifiant de session connu avant la connexion ne serve plus après.
- Pourquoi une requête préparée ? La valeur est envoyée à part : elle ne peut pas changer la requête.
- Pourquoi valider en PHP si le JavaScript le fait déjà ? On peut désactiver ou contourner le JavaScript.
- À quoi sert le jeton CSRF ? Un autre site peut envoyer un formulaire avec notre cookie, mais il ne connaît pas le jeton.
- Pourquoi rediriger après un POST ? Pour ne pas renvoyer le formulaire si on actualise la page.

## 2. Performance et qualité (30)

### 2.1 Validation des saisies (15)
- **JavaScript** : `assets/js/validation.js` (règles écrites sur chaque champ dans `data-regles`), `validation-compte.js`, `validation-events.js`, `validation-trajets.js`, `signalements.js`.
- **PHP** : fonctions `valider()` / `validate()` des contrôleurs.

**Démonstration :** envoyer un formulaire vide (messages JavaScript), puis désactiver JavaScript dans le navigateur (F12, Ctrl+Maj+P, « Disable JavaScript ») et l'envoyer encore : le PHP refuse aussi.

### 2.2 Intégration, stabilité, UX (15)
Une seule base, un seul projet, un seul design. Français et anglais, mode jour et nuit, téléphone, confirmation avant suppression.

**Avant la validation :** importer `database_complet.sql` sur la machine de démonstration et refaire tous les scénarios une fois.

## 3. Engagement et processus (20)
Ces points ne sont pas dans le code : voir `storage/docs/github_utilisateurs.md`.
- 3.1 Branches, commits réguliers, fusions (10, indiv)
- 3.2 Tableau GitHub Projects (5, indiv)
- 3.3 README et nom du dépôt (5) : `README.md` est complet ; vérifier que le **nom du dépôt** suit la règle donnée par l'enseignant.

## 4. Usage de l'IA (10, indiv)
Compléter `storage/docs/usage_ia.md`, chacun pour sa partie.
