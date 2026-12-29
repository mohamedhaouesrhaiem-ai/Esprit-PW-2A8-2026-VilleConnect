<?php
require_once __DIR__ . '/../../includes/back/admin_guard.php';
require_once __DIR__ . '/../../controllers/SignalementC.php';

$controller = new SignalementC();
$data = $controller->adminExportData();
$signalements = $data['signalements'];
$compteurs = $data['compteurs'];
$format = strtolower((string) ($_GET['format'] ?? 'csv'));

if ($format === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="signalements_' . date('Ymd_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // BOM UTF-8 pour Excel
    fputcsv($out, [
        'ID', 'Titre', 'Description', 'Catégorie', 'Priorité', 'Statut',
        'Adresse', 'Latitude', 'Longitude', 'Auteur', 'Soutiens',
        'Réponse municipale', 'Date signalement', 'Date résolution'
    ], ';');
    foreach ($signalements as $s) {
        fputcsv($out, [
            $s['id'],
            $s['titre'],
            $s['description'],
            $s['categorie_nom'],
            $s['priorite'] ?? 'Normale',
            $s['statut_nom'],
            $s['adresse'] ?? '',
            $s['latitude'] ?? '',
            $s['longitude'] ?? '',
            $s['auteur'] ?? 'Anonyme',
            $s['nb_soutiens'] ?? 0,
            $s['reponse_admin'] ?? '',
            $s['date_signalement'],
            $s['date_resolution'] ?? '',
        ], ';');
    }
    fclose($out);
    exit;
}

// Format PDF (rapport imprimable prêt pour Enregistrer en PDF)
$h = function ($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); };
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Rapport des Signalements | VilleConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: Arial, sans-serif; color: #2C3E50; padding: 24px; }
        .report-header { border-bottom: 3px solid #0B3C5D; padding-bottom: 12px; margin-bottom: 20px; }
        .report-title { color: #0B3C5D; font-weight: 800; }
        @media print {
            .no-print { display: none !important; }
            body { padding: 0; }
        }
    </style>
</head>
<body>
    <div class="no-print d-flex justify-content-between align-items-center mb-3 p-3 bg-light rounded border">
        <span>Utilisez le bouton ci-contre puis choisissez <strong>Enregistrer au format PDF</strong>.</span>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">Imprimer / Enregistrer en PDF</button>
            <a href="admin_signalements.php" class="btn btn-outline-secondary btn-sm">Retour</a>
        </div>
    </div>

    <div class="report-header d-flex justify-content-between align-items-end">
        <div>
            <h2 class="report-title mb-1">VilleConnect — Rapport des signalements urbains</h2>
            <div class="text-muted small">Généré le <?= date('d/m/Y à H:i') ?></div>
        </div>
        <div class="small text-end">
            <?php foreach ($compteurs as $c): ?>
                <span class="me-3"><strong><?= $h($c['nom']) ?> :</strong> <?= (int) $c['total'] ?></span>
            <?php endforeach; ?>
        </div>
    </div>

    <table class="table table-bordered table-sm align-middle">
        <thead class="table-light">
            <tr>
                <th>#</th>
                <th>Titre</th>
                <th>Catégorie</th>
                <th>Priorité</th>
                <th>Statut</th>
                <th>Adresse</th>
                <th>Auteur</th>
                <th>Soutiens</th>
                <th>Date</th>
                <th>Réponse municipale</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($signalements)): ?>
                <tr><td colspan="10" class="text-center text-muted py-3">Aucun signalement.</td></tr>
            <?php endif; ?>
            <?php foreach ($signalements as $s): ?>
                <tr>
                    <td><?= (int) $s['id'] ?></td>
                    <td><strong><?= $h($s['titre']) ?></strong></td>
                    <td><?= $h($s['categorie_nom']) ?></td>
                    <td><?= $h($s['priorite'] ?? 'Normale') ?></td>
                    <td><?= $h($s['statut_nom']) ?></td>
                    <td><?= $h($s['adresse'] ?? '-') ?></td>
                    <td><?= $h($s['auteur'] ?? 'Anonyme') ?></td>
                    <td><?= (int) ($s['nb_soutiens'] ?? 0) ?></td>
                    <td><?= $h(date('d/m/Y', strtotime($s['date_signalement']))) ?></td>
                    <td><?= $h($s['reponse_admin'] ?? '-') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <script>
        window.addEventListener('load', function () {
            window.print();
        });
    </script>
</body>
</html>
