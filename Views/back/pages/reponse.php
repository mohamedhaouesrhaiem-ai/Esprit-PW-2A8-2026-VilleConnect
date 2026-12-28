<?php if (!$data['reponse'] || !$data['reclamation']) { ?>
    <p><a href="index.php?page=reclamations">&larr; Retour à la liste</a></p>
    <div class="alert alert-danger">Réponse introuvable.</div>
<?php } else { ?>
    <p><a href="index.php?page=reclamation&id=<?= $data['reclamation']['id']; ?>">&larr; Retour à la réclamation</a></p>
    <h2 class="mb-3">Modifier la réponse</h2>
    <p class="text-muted">Réclamation : <?= htmlspecialchars((string) $data['reclamation']['sujet']) ?> (<?= htmlspecialchars((string) $data['reclamation']['utilisateur_nom']) ?>)</p>

    <?php if (!empty($data['message'])) { ?>
        <div class="alert alert-success"><?= htmlspecialchars((string) $data['message']) ?></div>
    <?php } ?>
    <?php if (!empty($data['erreurs'])) { ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($data['erreurs'] as $e) { ?>
                    <li><?= htmlspecialchars((string) $e) ?></li>
                <?php } ?>
            </ul>
        </div>
    <?php } ?>

    <form data-valider method="POST" action="index.php?page=reponse&id=<?= $data['reponse']['id']; ?>" class="p-4 bg-white rounded shadow-sm" style="max-width: 700px;"><?= champCsrf() ?>
        <div class="mb-3">
            <label for="message" class="form-label">Message</label>
            <textarea name="message" data-regles="requis|min:10|max:2000" id="message" class="form-control" rows="5" minlength="10"><?= htmlspecialchars((string) $data['reponse']['message']) ?></textarea>
        </div>
        <button type="submit" name="enregistrer" class="btn btn-primary">Enregistrer</button>
    </form>
<?php } ?>
