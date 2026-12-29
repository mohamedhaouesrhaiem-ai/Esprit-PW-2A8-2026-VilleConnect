

<?php if (count($errors) > 0) { ?>
    <div class="alert alert-danger">
        <?php foreach ($errors as $erreur) { ?>
            <?php echo htmlspecialchars($erreur); ?><br>
        <?php } ?>
    </div>
<?php } ?>

<form method="POST" id="formTrajet" class="p-4 bg-white rounded shadow-sm"
    <?php if (isset($ancienneDate)) { echo 'data-date-initiale="' . htmlspecialchars($ancienneDate) . '"'; } ?>
    <?php if (isset($reservees)) { echo 'data-reservees="' . (int) $reservees . '"'; } ?>>
    <?php echo mobiliteChampCsrf(); ?>
    <div class="mb-3">
        <label for="conducteur_id">Conducteur</label>
        <?php echo mobiliteUserSelect($users, $in['conducteur_id'], 'conducteur_id'); ?>
    </div>

    <div class="row">
        <div class="col-md-6 mb-3">
            <label for="depart">Départ</label>
            <?php echo mobiliteLieuSelect($in['depart'], 'depart'); ?>
        </div>
        <div class="col-md-6 mb-3">
            <label for="arrivee">Arrivée</label>
            <?php echo mobiliteLieuSelect($in['arrivee'], 'arrivee'); ?>
        </div>
    </div>

    <div class="mb-3">
        <label for="date_depart">Date et heure de départ</label>
        <input type="datetime-local" id="date_depart" name="date_depart" class="form-control"
               value="<?php echo htmlspecialchars($in['date_depart']); ?>">
    </div>

    <div class="row">
        <div class="col-md-6 mb-3">
            <label for="places">
                Places
                <?php if (isset($reservees)) { ?>
                    (<?php echo (int) $reservees; ?> déjà réservée(s))
                <?php } ?>
            </label>
            <input type="number" id="places" name="places" class="form-control" min="1" max="8"
                   value="<?php echo htmlspecialchars($in['places']); ?>">
        </div>
        <div class="col-md-6 mb-3">
            <label for="prix">Prix par place (DT)</label>
            <input type="text" id="prix" name="prix" class="form-control"
                   value="<?php echo htmlspecialchars($in['prix']); ?>">
        </div>
    </div>

    <button type="submit" class="btn btn-success">Enregistrer</button>
    <a href="admin_trajets.php" class="btn btn-secondary">Annuler</a>
</form>
<script src="../../assets/js/validation-trajets.js"></script>