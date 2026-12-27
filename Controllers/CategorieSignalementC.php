<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/FlashMessages.php';
require_once __DIR__ . '/../models/CategorieSignalement.php';

/**
 * Contrôleur des catégories de signalement (Back Office) : ajout, modification, suppression.
 */
class CategorieSignalementC
{
    use FlashMessages;

    /* ---------- Accès à la base ---------- */

    public function getCategories(): array
    {
        $db = config::getConnexion();
        try {
            return $db->query("SELECT * FROM CategorieSignalement ORDER BY nom")->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }

    /** Catégories avec le nombre de signalements qui les utilisent. */
    public function getCategoriesAvecTotal(): array
    {
        $db = config::getConnexion();
        try {
            $sql = "SELECT c.id, c.nom, COUNT(s.id) AS total
                    FROM CategorieSignalement c
                    LEFT JOIN Signalement s ON s.categorie_id = c.id
                    GROUP BY c.id, c.nom
                    ORDER BY c.nom";
            return $db->query($sql)->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }

    public function getCategorie(int $id): ?array
    {
        $db = config::getConnexion();
        try {
            $st = $db->prepare("SELECT * FROM CategorieSignalement WHERE id = ?");
            $st->execute([$id]);
            $row = $st->fetch();
            return $row ? $row : null;
        } catch (Exception $e) {
            return null;
        }
    }

    public function addCategorie(CategorieSignalement $categorie): bool
    {
        $db = config::getConnexion();
        try {
            $db->prepare("INSERT INTO CategorieSignalement (nom) VALUES (?)")->execute([$categorie->getNom()]);
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    public function updateCategorie(int $id, string $nom): bool
    {
        $db = config::getConnexion();
        try {
            $db->prepare("UPDATE CategorieSignalement SET nom = ? WHERE id = ?")->execute([$nom, $id]);
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    /** Retourne 'ok', 'used' (catégorie utilisée par des signalements) ou 'error'. */
    public function deleteCategorie(int $id): string
    {
        $db = config::getConnexion();
        try {
            $st = $db->prepare("SELECT COUNT(*) FROM Signalement WHERE categorie_id = ?");
            $st->execute([$id]);
            if ((int) $st->fetchColumn() > 0) {
                return 'used';
            }
            $db->prepare("DELETE FROM CategorieSignalement WHERE id = ?")->execute([$id]);
            return 'ok';
        } catch (Exception $e) {
            return 'error';
        }
    }

    /** Contrôle de saisie : renvoie un message d'erreur, ou null si le nom est valide. */
    public function validateNom(string $nom, int $ignoreId = 0): ?string
    {
        $length = mb_strlen($nom, 'UTF-8');
        if ($length < 2 || $length > 100) {
            return 'Le nom doit contenir entre 2 et 100 caractères.';
        }
        $db = config::getConnexion();
        try {
            $st = $db->prepare("SELECT COUNT(*) FROM CategorieSignalement WHERE nom = ? AND id <> ?");
            $st->execute([$nom, $ignoreId]);
            if ((int) $st->fetchColumn() > 0) {
                return 'Cette catégorie existe déjà.';
            }
        } catch (Exception $e) {
            return 'Erreur lors de la vérification du nom.';
        }
        return null;
    }

    /* ---------- Gestion des requêtes (Back Office) ---------- */

    /** admin_categories.php : traite l'ajout / la suppression puis renvoie les données de la vue. */
    public function adminList(): array
    {
        $this->startSession();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->csrfValid()) {
                $this->setFlash('danger', 'Session expirée, veuillez réessayer.');
            } elseif (isset($_POST['delete_id'])) {
                $result = $this->deleteCategorie((int) $_POST['delete_id']);
                if ($result === 'ok') {
                    $this->setFlash('success', 'Catégorie supprimée.');
                } elseif ($result === 'used') {
                    $this->setFlash('danger', 'Impossible de supprimer : cette catégorie est utilisée par des signalements.');
                } else {
                    $this->setFlash('danger', 'Erreur lors de la suppression.');
                }
            } elseif (isset($_POST['nom'])) {
                $nom = trim((string) $_POST['nom']);
                $error = $this->validateNom($nom);
                if ($error !== null) {
                    $this->setFlash('danger', $error);
                } elseif ($this->addCategorie(new CategorieSignalement($nom))) {
                    $this->setFlash('success', 'Catégorie ajoutée.');
                } else {
                    $this->setFlash('danger', "Erreur lors de l'ajout.");
                }
            }
            $this->redirect('admin_categories.php');
        }

        return [
            'categories' => $this->getCategoriesAvecTotal(),
            'flash' => $this->pullFlash(),
            'csrf' => $this->csrfToken(),
        ];
    }

    /** admin_categorie_edit.php?id=... : modification du nom d'une catégorie. */
    public function adminEdit(): array
    {
        $this->startSession();
        $id = (int) ($_GET['id'] ?? 0);
        $categorie = $this->getCategorie($id);
        if ($categorie === null) {
            $this->setFlash('danger', 'Catégorie introuvable.');
            $this->redirect('admin_categories.php');
        }

        $error = null;
        $nom = $categorie['nom'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nom = trim((string) ($_POST['nom'] ?? ''));
            if (!$this->csrfValid()) {
                $error = 'Session expirée, veuillez réessayer.';
            } else {
                $error = $this->validateNom($nom, $id);
            }
            if ($error === null) {
                if ($this->updateCategorie($id, $nom)) {
                    $this->setFlash('success', 'Catégorie modifiée.');
                    $this->redirect('admin_categories.php');
                }
                $error = 'Erreur lors de la modification.';
            }
        }

        return [
            'categorieId' => $id,
            'nom' => $nom,
            'error' => $error,
            'csrf' => $this->csrfToken(),
        ];
    }
}
