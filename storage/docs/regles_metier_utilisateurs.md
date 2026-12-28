# Règles métier : utilisateurs et rôles

1. Un email correspond à un seul compte.
2. Un visiteur s'inscrit comme Citoyen ou Commerçant. Seul un administrateur donne le rôle Administrateur.
3. Un administrateur ne peut ni supprimer son compte, ni changer son propre rôle ou statut.
4. Il reste toujours au moins un administrateur actif.
5. Un compte bloqué ne peut plus se connecter, et sa session ouverte s'arrête à la page suivante.
6. On ne supprime pas un conducteur dont un trajet à venir a des passagers : on bloque son compte.
7. Si l'administrateur change l'email d'un compte, ses inscriptions aux événements le suivent.
8. Un commerçant gère seulement les offres des commerces dont il est propriétaire. L'administrateur choisit le propriétaire dans la page du commerce.
9. Mot de passe : 8 caractères au minimum, avec une lettre et un chiffre.
10. Après 5 échecs de connexion en 10 minutes, il faut attendre.
11. Après 30 minutes sans activité, il faut se reconnecter.

Les règles 3, 4 et 6 sont dans `UtilisateurC::refusModification()` et `refusSuppression()`.
