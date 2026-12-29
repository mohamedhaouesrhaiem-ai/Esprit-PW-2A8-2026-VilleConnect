<?php foreach ($erreurs as $erreur) { ?>
    <div class="alert alert-danger"><?= htmlspecialchars($erreur) ?></div>
<?php } ?>
<form method="POST" novalidate onsubmit="return validerLieu();" class="p-4 bg-white rounded shadow-sm"><?= champCsrf() ?>
    <div class="mb-3">
        <label>Nom du lieu</label>
        <input type="text" id="nom" name="nom" class="form-control" value="<?= htmlspecialchars($nom) ?>">
        <span class="text-danger" id="erreur_nom"></span>
    </div>
    <div class="mb-3">
        <label>Adresse</label>
        <input type="text" id="adresse" name="adresse" class="form-control" value="<?= htmlspecialchars($adresse) ?>">
        <span class="text-danger" id="erreur_adresse"></span>
    </div>
    <div class="mb-3">
        <label>Ville</label>
        <input type="text" id="ville" name="ville" class="form-control" value="<?= htmlspecialchars($ville) ?>">
        <span class="text-danger" id="erreur_ville"></span>
    </div>
    <div class="mb-3">
        <label>Capacité (nombre de places)</label>
        <input type="text" id="capacite" name="capacite" class="form-control" value="<?= htmlspecialchars($capacite) ?>">
        <span class="text-danger" id="erreur_capacite"></span>
    </div>
    <div class="mb-3">
        <label>Position du lieu en Tunisie (cliquez sur la carte)</label>
        <div id="carte" style="height: 400px;"></div>
        <div class="row mt-2">
            <div class="col"><input type="text" id="latitude" name="latitude" class="form-control" placeholder="Latitude" value="<?= htmlspecialchars($latitude) ?>"></div>
            <div class="col"><input type="text" id="longitude" name="longitude" class="form-control" placeholder="Longitude" value="<?= htmlspecialchars($longitude) ?>"></div>
        </div>
        <span class="text-danger" id="erreur_position"></span>
    </div>
    <button type="submit" name="enregistrer" class="btn btn-success">Enregistrer</button>
    <a href="admin_lieux.php" class="btn btn-secondary">Annuler</a>
</form>
<link rel="stylesheet" href="../../assets/lib/leaflet/leaflet.css">
<script src="../../assets/lib/leaflet/leaflet.js"></script>
<script src="../../assets/js/carte.js"></script>
<script src="../../assets/js/validation-events.js"></script>
<script>choisirPosition();</script>
