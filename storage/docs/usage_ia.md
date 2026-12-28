# Usage de l'IA générative

**À compléter par chaque étudiant.** Ce point est noté sur la transparence : il faut dire ce qui est vrai, même si l'IA a beaucoup aidé.

## Outil utilisé
Claude (Anthropic). Autres outils : ................

## Ce que l'IA a produit
| Partie | Rôle de l'IA |
|---|---|
| Thème du site, vidéos 3D, page d'accueil, traduction FR/EN | Écrits par l'IA à partir de nos demandes |
| Séparation Front Office / Back Office et rangement en MVC | Faits par l'IA |
| Pages d'administration des utilisateurs, espace commerçant, `validation.js`, `TentativeConnexion.php`, `config/session.php` | Écrits par l'IA d'après la grille |
| Documents `storage/docs/grille_validation.md`, `regles_metier_utilisateurs.md`, `github_utilisateurs.md` | Rédigés par l'IA |
| Module Trajets : jeton CSRF, règles A13 et A14, corrections 9 à 14 de `regles_metier_trajets.md` | Trouvés et écrits par l'IA à partir du module existant |
| Métiers avancés des trajets (B1 à B11) : QR code, avis, liste d'attente, alertes, estimations, statistiques | Proposés et écrits par l'IA ; bibliothèques `qrcode-generator` et `jsQR` |
| Fusion avec la version de l'équipe : photo et statistiques des événements, illustrations, case Turnstile, animations du mot de passe | Fonctions venant de la version de l'équipe (préciser qui et avec quelle aide : ................) ; l'IA les a adaptées à cette structure et à ce design, a recoloré les illustrations et ajouté la vérification du vrai type des photos et le code image de secours |
| Vérification avec la grille : jeton CSRF ajouté aux 27 formulaires qui n'en avaient pas (`includes/csrf.php`), pages utilisables sans JavaScript | Trouvé, écrit et testé par l'IA |
| Fidélité des commerces (cadeau de la 13e visite) | Fonction venant de la version d'Eya (préciser avec quelle aide : ................) ; l'IA l'a intégrée, adaptée au design et protégée par le jeton CSRF |
| Documents `grille_trajets.md`, `github_trajets.md` | Rédigés par l'IA |
| ................ | ................ |

## Problèmes trouvés dans le code pendant ce travail
- Six pages de l'administration (commerces, offres) et `routes.php` s'ouvraient sans connexion.
- Les réclamations étaient affichées sans `htmlspecialchars` (faille XSS).
- Un mot de passe Gmail était écrit dans le code.
- Une première version de la photo de profil, écrite par l'IA, provoquait une erreur PHP dans l'administration : la fonction était déclarée deux fois. Corrigé après test.

## Ma relecture (une copie par étudiant)
- **Nom :** ................
- **Fichiers que j'ai relus et que je sais expliquer :** ................
- **Ce que j'ai changé ou refusé, et pourquoi :** ................
- **Comment j'ai testé :** ................
- **Une limite ou une erreur de l'IA que j'ai remarquée :** ................
