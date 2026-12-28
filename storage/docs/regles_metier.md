# Module Événements et Participation - Règles métier

Responsable : Mohamed Houas Rhaiem
Entités liées par une jointure : Lieu (1) - Evenement (N) - Inscription (N)

## Règles simples (contrôle de saisie)

| # | Règle | Où |
|---|-------|----|
| S1 | Lieu : nom, adresse et ville avec une longueur minimale, capacité nombre supérieur à 0 | LieuC::verifier + JS |
| S2 | Événement : titre de 3 à 100 caractères, description vide ou d'au moins 10 caractères | EvenementC::verifier + JS |
| S3 | Événement : capacité nombre supérieur à 0 | EvenementC::verifier + JS |
| S4 | Événement : prix nombre positif ou nul (0 = gratuit), maximum 1000 DT | EvenementC::verifier + JS |
| S5 | Événement : date valide et dans le futur | EvenementC::verifier + JS |
| S6 | Événement : le lieu choisi doit exister | EvenementC::verifier + JS |
| S7 | Inscription : nom d'au moins 3 caractères, email valide | InscriptionC::verifier + JS |
| S8 | Lieu : la position (latitude, longitude) est obligatoire et doit se trouver en Tunisie | LieuC::verifier + JS |

## Règles avancées

| # | Règle | Où |
|---|-------|----|
| A1 | La capacité de l'événement ne dépasse pas celle du lieu | EvenementC::verifier |
| A2 | La capacité ne peut pas être inférieure au nombre d'inscrits | EvenementC::verifier |
| A3 | Un lieu n'accueille pas deux événements à moins de 3 heures d'écart | EvenementC::verifier |
| A4 | Le statut est calculé : À venir, Complet ou Terminé | EvenementC::getStatut |
| A5 | Inscription refusée si l'événement est terminé | InscriptionC::verifier |
| A6 | Un même email ne s'inscrit qu'une fois par événement | InscriptionC::dejaInscrit + contrainte UNIQUE |
| A7 | Un lieu qui contient des événements ne peut pas être supprimé | admin_lieux.php + ON DELETE RESTRICT |
| A8 | Un citoyen n'annule que sa propre inscription, avant l'événement | InscriptionC::annulerInscription |
| A9 | Recette d'un événement = prix x nombre d'inscrits (total affiché dans le tableau de bord) | admin_events.php |
| A10 | Supprimer un événement supprime ses inscriptions | ON DELETE CASCADE |
| A11 | Liste d'attente : si l'événement est complet, l'inscription est enregistrée avec le statut « attente » (numéro de position affiché) | InscriptionC::choisirStatut |
| A12 | Promotion automatique : quand une place se libère (annulation, suppression par l'admin, augmentation de la capacité), la première personne en attente est confirmée | InscriptionC::promouvoirAttente |
| A13 | Un participant ne peut pas s'inscrire à deux événements à moins de 3 heures d'écart | InscriptionC::verifierConflit |
| A14 | Annulation impossible moins de 24 heures avant l'événement (sauf pour la liste d'attente) | InscriptionC::annulerInscription |
| A15 | Taux de remplissage = inscrits confirmés / capacité (barre de progression dans le Back Office) | EvenementC::getTaux |
| A16 | Billet imprimable avec référence VC-00001, délivré seulement aux inscriptions confirmées et au bon email | billet.php |
| A17 | Un citoyen modifie le nom de sa propre inscription, avant l'événement (l'email, qui l'identifie, ne change pas) | InscriptionC::updateInscription + modifier_inscription.php |

## Carte
- Back Office : en ajoutant ou modifiant un lieu, on clique sur la carte pour choisir sa position (carte limitée à la Tunisie).
- Front Office : la page Carte affiche tous les lieux avec un marqueur ; le clic sur un marqueur montre le lieu, le nombre d'événements et un lien vers ses événements.
- Bibliothèque : Leaflet (dossier assets/lib/leaflet) avec les cartes OpenStreetMap (connexion internet nécessaire pour afficher le fond de carte).

## Jointures
- Evenement JOIN Lieu : liste des événements avec le nom et la ville du lieu
- Inscription JOIN Evenement : mes inscriptions et export CSV

## Autres fonctions avancées
- Tri des événements dans le Back Office (date, titre, prix croissant, prix décroissant)
- Statistiques du tableau de bord : événements, à venir, inscriptions confirmées, recette

### A18 - Statistiques des événements
L'administrateur consulte un tableau de bord : nombre d'événements (dont à venir), inscriptions confirmées, liste d'attente, recettes (prix des inscriptions confirmées), taux de remplissage global (confirmés / capacité totale), top 3 des événements et activité par lieu. Seules les inscriptions confirmées sont comptées dans les recettes et les taux. (`EvenementC::getStatistiques`, `views/back/admin_stats_events.php`)

### A19 - Photo de l'événement
L'administrateur peut ajouter une photo à chaque événement (jpg, png ou webp, 2 Mo maximum ; le vrai type du fichier est vérifié). Sans photo, une illustration est choisie d'après le titre. La photo apparaît dans la liste des événements, la page d'inscription et le Back Office. Elle est effacée du disque quand on la remplace ou quand on supprime l'événement. (`EvenementC::uploaderImage`, `getImage`)

### A20 - Fidélité : cadeau de la 13e visite
Un citoyen connecté choisit un produit gratuit à sa 13e visite des pages Commerces et Offres, une seule fois par compte. Une nouvelle visite est comptée au moins 30 minutes après la précédente. Le site donne alors un code à présenter en caisse. (`FideliteC`, `includes/front/fidelite.php`, tables `ProduitCadeau` et `FideliteVisite`)
