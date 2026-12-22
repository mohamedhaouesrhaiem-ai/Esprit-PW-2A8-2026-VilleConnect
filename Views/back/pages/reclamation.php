<p><a href="index.php?page=reclamations">&larr; Retour à la liste</a></p>

<?php if (!$data['reclamation']) { ?>
    <div class="alert alert-danger">Réclamation introuvable.</div>
<?php } else { ?>
    <?php $r = $data['reclamation']; ?>

    <h2 class="mb-3"><?= $r['sujet']; ?></h2>

    <?php if (!empty($data['message'])) { ?>
        <div class="alert alert-success"><?= $data['message']; ?></div>
    <?php } ?>
    <?php if (!empty($data['erreur'])) { ?>
        <div class="alert alert-danger"><?= $data['erreur']; ?></div>
    <?php } ?>

    <div class="row g-4">
        <section class="col-lg-7">
            <div class="card mb-3">
                <div class="card-body">
                    <table class="table table-sm mb-3">
                        <tr><th>Utilisateur</th><td><?= $r['utilisateur_nom']; ?></td></tr>
                        <tr><th>Type</th><td><?= $r['type']; ?></td></tr>
                        <tr><th>Date</th><td><?= $r['date_creation']; ?></td></tr>
                        <tr><th>Statut</th><td><?= $r['statut']; ?></td></tr>
                    </table>
                    <h3 class="h6">Description</h3>
                    <p class="mb-0"><?= $r['description']; ?></p>
                    <?php if (!empty($r['fichier'])) { ?>
                        <p class="mt-3 mb-0">
                            <a href="../../uploads/<?= $r['fichier']; ?>" target="_blank" class="btn btn-sm btn-outline-secondary">Voir le PDF joint</a>
                        </p>
                    <?php } ?>
                </div>
            </div>

            <h3 class="h5">Réponses envoyées</h3>
            <?php if (empty($data['reponses'])) { ?>
                <p class="text-muted">Aucune réponse pour le moment.</p>
            <?php } ?>
            <?php foreach ($data['reponses'] as $rep) { ?>
                <div class="p-3 mb-2 bg-white rounded border d-flex justify-content-between align-items-start gap-3">
                    <div>
                        <p class="small text-muted mb-1"><?= $rep['date_reponse']; ?></p>
                        <p class="mb-0"><?= $rep['message']; ?></p>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="index.php?page=reponse&id=<?= $rep['id']; ?>" class="btn btn-sm btn-outline-primary">Modifier</a>
                        <form method="POST" action="index.php?page=reclamation&id=<?= $r['id']; ?>">
                            <input type="hidden" name="supprimer_reponse_id" value="<?= $rep['id']; ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button>
                        </form>
                    </div>
                </div>
            <?php } ?>
        </section>

        <section class="col-lg-5">
            <form method="POST" action="index.php?page=reclamation&id=<?= $r['id']; ?>" class="p-4 bg-white rounded shadow-sm">
                <h3 class="h5 mb-3">Traiter la réclamation</h3>
                <div class="mb-3">
                    <label for="statut" class="form-label">Statut</label>
                    <select name="statut" id="statut" class="form-select">
                        <?php foreach ($data['statuts'] as $s) { ?>
                            <?php if ($s == $r['statut']) { ?>
                                <option value="<?= $s; ?>" selected><?= $s; ?></option>
                            <?php } else { ?>
                                <option value="<?= $s; ?>"><?= $s; ?></option>
                            <?php } ?>
                        <?php } ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="message" class="form-label">Réponse à l'utilisateur (facultative)</label>
                    <textarea name="message" id="message" class="form-control" rows="5" minlength="10" placeholder="Votre réponse..."></textarea>
                </div>
                <button type="submit" name="traiter" class="btn btn-success w-100">Enregistrer</button>
            </form>
        </section>
    </div>
<?php } ?>
