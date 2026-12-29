<?php if (isset($erreurs['general'])) { ?><div class="alert alert-danger"><?= htmlspecialchars($erreurs['general']) ?></div><?php } ?>
<form method="POST" class="p-4 bg-white rounded shadow-sm" data-valider novalidate style="max-width: 860px;">
    <input type="hidden" name="csrf" value="<?= $_SESSION['admin_csrf'] ?>">
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label" for="prenom">Prénom</label>
            <input type="text" id="prenom" name="prenom" class="form-control <?= isset($erreurs['prenom']) ? 'is-invalid' : '' ?>" data-regles="requis|nom" value="<?= htmlspecialchars((string) $d['prenom']) ?>">
            <?php if (isset($erreurs['prenom'])) { ?><div class="invalid-feedback d-block"><?= htmlspecialchars($erreurs['prenom']) ?></div><?php } ?>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="nom">Nom</label>
            <input type="text" id="nom" name="nom" class="form-control <?= isset($erreurs['nom']) ? 'is-invalid' : '' ?>" data-regles="requis|nom" value="<?= htmlspecialchars((string) $d['nom']) ?>">
            <?php if (isset($erreurs['nom'])) { ?><div class="invalid-feedback d-block"><?= htmlspecialchars($erreurs['nom']) ?></div><?php } ?>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="email">Email</label>
            <input type="email" id="email" name="email" class="form-control <?= isset($erreurs['email']) ? 'is-invalid' : '' ?>" data-regles="requis|email" value="<?= htmlspecialchars((string) $d['email']) ?>">
            <?php if (isset($erreurs['email'])) { ?><div class="invalid-feedback d-block"><?= htmlspecialchars($erreurs['email']) ?></div><?php } ?>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="telephone">Téléphone (facultatif)</label>
            <input type="tel" id="telephone" name="telephone" class="form-control <?= isset($erreurs['telephone']) ? 'is-invalid' : '' ?>" data-regles="telephone" value="<?= htmlspecialchars((string) $d['telephone']) ?>">
            <?php if (isset($erreurs['telephone'])) { ?><div class="invalid-feedback d-block"><?= htmlspecialchars($erreurs['telephone']) ?></div><?php } ?>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="role_id">Rôle</label>
            <select id="role_id" name="role_id" class="form-select <?= isset($erreurs['role_id']) ? 'is-invalid' : '' ?>" data-regles="requis">
                <option value="">-- Choisir --</option>
                <?php foreach ($roles as $r) { ?>
                    <option value="<?= (int) $r['id'] ?>" <?= (int) $d['role_id'] === (int) $r['id'] ? 'selected' : '' ?>><?= htmlspecialchars($r['nom']) ?></option>
                <?php } ?>
            </select>
            <?php if (isset($erreurs['role_id'])) { ?><div class="invalid-feedback d-block"><?= htmlspecialchars($erreurs['role_id']) ?></div><?php } ?>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="statut">Statut</label>
            <select id="statut" name="statut" class="form-select">
                <option value="actif">Actif</option>
                <option value="bloque" <?= $d['statut'] === 'bloque' ? 'selected' : '' ?>>Bloqué</option>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="mot_de_passe"><?= $id ? 'Nouveau mot de passe (vide = inchangé)' : 'Mot de passe' ?></label>
            <input type="password" id="mot_de_passe" name="mot_de_passe" autocomplete="new-password" class="form-control <?= isset($erreurs['mot_de_passe']) ? 'is-invalid' : '' ?>" data-regles="<?= $id ? 'mdp' : 'requis|mdp' ?>">
            <?php if (isset($erreurs['mot_de_passe'])) { ?><div class="invalid-feedback d-block"><?= htmlspecialchars($erreurs['mot_de_passe']) ?></div><?php } ?>
        </div>
    </div>
    <div class="mt-4">
        <button type="submit" class="btn btn-success">Enregistrer</button>
        <a href="admin_utilisateurs.php" class="btn btn-secondary">Annuler</a>
    </div>
</form>
