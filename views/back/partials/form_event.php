<?php foreach ($erreurs as $erreur) { ?>
    <div class="alert alert-danger"><?= htmlspecialchars($erreur) ?></div>
<?php } ?>
<form method="POST" enctype="multipart/form-data" novalidate onsubmit="return validerEvenement(<?= $verifierDate ?>);" class="p-4 bg-white rounded shadow-sm"><?= champCsrf() ?>
    <div class="mb-3">
        <label>Titre</label>
        <input type="text" id="titre" name="titre" class="form-control" value="<?= htmlspecialchars($titre) ?>">
        <span class="text-danger" id="erreur_titre"></span>
    </div>
    <div class="mb-3">
        <label>Description</label>
        <textarea id="description" name="description" class="form-control"><?= htmlspecialchars($description) ?></textarea>
        <span class="text-danger" id="erreur_description"></span>
    </div>
    <div class="mb-3">
        <label>Date et heure</label>
        <input type="datetime-local" id="date_evenement" name="date_evenement" class="form-control" value="<?= htmlspecialchars($date) ?>">
        <span class="text-danger" id="erreur_date_evenement"></span>
    </div>
    <div class="mb-3">
        <label>Lieu</label>
        <select id="lieu_id" name="lieu_id" class="form-control">
            <option value="">-- Choisir un lieu --</option>
            <?php foreach ($lieux as $l) { ?>
                <option value="<?= $l['id'] ?>" <?php if ($lieu_id == $l['id']) { echo 'selected'; } ?>>
                    <?= htmlspecialchars($l['nom']) ?> (<?= htmlspecialchars($l['ville']) ?>, <?= $l['capacite'] ?> places)
                </option>
            <?php } ?>
        </select>
        <span class="text-danger" id="erreur_lieu_id"></span>
    </div>
    <div class="mb-3">
        <label>Capacité de l'événement</label>
        <input type="text" id="capacite" name="capacite" class="form-control" value="<?= htmlspecialchars($capacite) ?>">
        <span class="text-danger" id="erreur_capacite"></span>
    </div>
    <div class="mb-3">
        <label>Prix en DT (0 = gratuit)</label>
        <input type="text" id="prix" name="prix" class="form-control" value="<?= htmlspecialchars($prix) ?>">
        <span class="text-danger" id="erreur_prix"></span>
    </div>
    <div class="mb-3">
        <label for="image">Photo de l'événement (jpg, png ou webp, 2 Mo maximum)</label>
        <?php if (!empty($imageActuelle)) { ?>
            <div class="mb-2"><img src="../../uploads/evenements/<?= rawurlencode($imageActuelle) ?>" style="height: 90px; border-radius: 10px;" alt="Photo actuelle"></div>
        <?php } ?>
        <input type="file" id="image" name="image" class="form-control" accept="image/jpeg,image/png,image/webp">
        <small class="text-muted">Sans photo, une illustration est choisie d'après le titre.</small>
    </div>
    <button type="submit" name="enregistrer" class="btn btn-success">Enregistrer</button>
    <a href="admin_events.php" class="btn btn-secondary">Annuler</a>
</form>
<script src="../../assets/js/validation-events.js"></script>
