<?php if ($errors): ?>
    <div class="alert alert-danger"><?= implode('<br>', array_map('htmlspecialchars', $errors)) ?></div>
<?php endif; ?>
<form data-valider method="POST" class="p-4 bg-white rounded shadow-sm"><?= champCsrf() ?>
    <div class="mb-3"><label>Nom</label><input type="text" name="nom" data-regles="requis|min:2|max:255" class="form-control" maxlength="255" value="<?= htmlspecialchars($d['nom']) ?>" required></div>
    <div class="mb-3"><label>Description</label><textarea name="description" data-regles="min:10" class="form-control"><?= htmlspecialchars($d['description'] ?? '') ?></textarea></div>
    <div class="mb-3"><label>Adresse</label><input type="text" name="adresse" data-regles="requis|min:3|max:255" class="form-control" maxlength="255" value="<?= htmlspecialchars($d['adresse']) ?>" required></div>
    <div class="mb-3"><label>Téléphone</label><input type="text" name="telephone" data-regles="requis|tel8" class="form-control" maxlength="20" value="<?= htmlspecialchars($d['telephone']) ?>" required></div>
    <div class="mb-3">
        <label>Catégorie</label>
        <select name="categorie_id" data-regles="requis" class="form-control" required>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= (int)$d['categorie_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['nom']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="mb-3">
        <label for="proprietaire_id">Propriétaire (compte Commerçant)</label>
        <select id="proprietaire_id" name="proprietaire_id" class="form-control">
            <option value="">Aucun</option>
            <?php foreach ($controller->getCommercants() as $u): ?>
                <option value="<?= (int)$u['id'] ?>" <?= (int)($d['proprietaire_id'] ?? 0) === (int)$u['id'] ? 'selected' : '' ?>><?= htmlspecialchars($u['prenom'] . ' ' . $u['nom'] . ' (' . $u['email'] . ')') ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn btn-success">Enregistrer</button>
    <a href="admin_commerces.php" class="btn btn-secondary">Annuler</a>
</form>
