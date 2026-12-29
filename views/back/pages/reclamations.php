<h2 class="mb-4">Gestion des réclamations</h2>

<?php if (!empty($data['message'])) { ?>
    <div class="alert alert-success"><?= htmlspecialchars((string) $data['message']) ?></div>
<?php } ?>

<div class="row g-3 mb-4">
    <div class="col-md">
        <div class="card border-primary h-100"><div class="card-body text-center">
            <p class="text-muted small mb-1">Total</p>
            <p class="fs-2 fw-bold text-primary mb-0"><?= $data['total']; ?></p>
        </div></div>
    </div>
    <div class="col-md">
        <div class="card border-secondary h-100"><div class="card-body text-center">
            <p class="text-muted small mb-1">En attente</p>
            <p class="fs-2 fw-bold text-secondary mb-0"><?= $data['stats']['En attente']; ?></p>
        </div></div>
    </div>
    <div class="col-md">
        <div class="card border-warning h-100"><div class="card-body text-center">
            <p class="text-muted small mb-1">En cours</p>
            <p class="fs-2 fw-bold text-warning mb-0"><?= $data['stats']['En cours']; ?></p>
        </div></div>
    </div>
    <div class="col-md">
        <div class="card border-success h-100"><div class="card-body text-center">
            <p class="text-muted small mb-1">Traitées</p>
            <p class="fs-2 fw-bold text-success mb-0"><?= $data['stats']['Traitée']; ?></p>
        </div></div>
    </div>
    <div class="col-md">
        <div class="card border-danger h-100"><div class="card-body text-center">
            <p class="text-muted small mb-1">Rejetées</p>
            <p class="fs-2 fw-bold text-danger mb-0"><?= $data['stats']['Rejetée']; ?></p>
        </div></div>
    </div>
</div>

<form method="GET" action="index.php" class="d-flex gap-2 mb-3 p-3 bg-white rounded shadow-sm">
    <input type="hidden" name="page" value="reclamations">
    <label for="statut" class="visually-hidden">Statut</label>
    <select name="statut" id="statut" class="form-select">
        <option value="">Tous les statuts</option>
        <?php foreach ($data['statuts'] as $s) { ?>
            <?php if ($s == $data['statut']) { ?>
                <option value="<?= htmlspecialchars((string) $s) ?>" selected><?= htmlspecialchars((string) $s) ?></option>
            <?php } else { ?>
                <option value="<?= htmlspecialchars((string) $s) ?>"><?= htmlspecialchars((string) $s) ?></option>
            <?php } ?>
        <?php } ?>
    </select>
    <label for="type" class="visually-hidden">Type</label>
    <select name="type" id="type" class="form-select">
        <option value="">Tous les types</option>
        <?php foreach ($data['types'] as $t) { ?>
            <?php if ($t == $data['type']) { ?>
                <option value="<?= htmlspecialchars((string) $t) ?>" selected><?= htmlspecialchars((string) $t) ?></option>
            <?php } else { ?>
                <option value="<?= htmlspecialchars((string) $t) ?>"><?= htmlspecialchars((string) $t) ?></option>
            <?php } ?>
        <?php } ?>
    </select>
    <button type="submit" class="btn btn-primary">Filtrer</button>
</form>

<table class="table table-bordered bg-white align-middle">
    <thead class="table-dark">
        <tr><th>Date</th><th>Utilisateur</th><th>Type</th><th>Sujet</th><th>PDF</th><th>Statut</th><th>Actions</th></tr>
    </thead>
    <tbody>
        <?php if (empty($data['reclamations'])) { ?>
        <tr><td colspan="7" class="text-center text-muted">Aucune réclamation.</td></tr>
        <?php } ?>
        <?php foreach ($data['reclamations'] as $r) { ?>
        <tr>
            <td><?= htmlspecialchars((string) $r['date_creation']) ?></td>
            <td><?= htmlspecialchars((string) $r['utilisateur_nom']) ?></td>
            <td><?= htmlspecialchars((string) $r['type']) ?></td>
            <td><?= htmlspecialchars((string) $r['sujet']) ?></td>
            <td>
                <?php if (!empty($r['fichier'])) { ?>
                    <a href="../../uploads/reclamations/<?= htmlspecialchars((string) $r['fichier']) ?>" target="_blank">Voir</a>
                <?php } else { ?>
                    <span class="text-muted">-</span>
                <?php } ?>
            </td>
            <td>
                <span class="badge <?= $r['couleur']; ?>"><?= htmlspecialchars((string) $r['statut']) ?></span>
            </td>
            <td class="d-flex gap-2">
                <a href="index.php?page=reclamation&id=<?= $r['id']; ?>" class="btn btn-sm btn-primary">Traiter</a>
                <form method="POST" action="index.php?page=reclamations"><?= champCsrf() ?>
                    <input type="hidden" name="supprimer_id" value="<?= $r['id']; ?>">
                    <button type="submit" class="btn btn-sm btn-danger" data-confirm="Supprimer cette réclamation ?">Supprimer</button>
                </form>
            </td>
        </tr>
        <?php } ?>
    </tbody>
</table>
