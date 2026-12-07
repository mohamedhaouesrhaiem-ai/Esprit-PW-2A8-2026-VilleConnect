<?php
require 'config.php';

// Only administrators can open this page.
require_admin();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Get one booking with its establishment.
$sql = 'SELECT b.*, v.name venue_name, v.address, v.city
        FROM bookings b
        JOIN venues v ON v.id = b.venue_id
        WHERE b.id = ?';
$stmt = $pdo->prepare($sql);
$stmt->execute([$id]);
$b = $stmt->fetch();

if (!$b) {
    http_response_code(404);
    exit('Réservation introuvable.');
}

$page_title = 'Détails de la réservation';
include 'includes/header.php';
?>
<section class="page-intro"><span class="eyebrow">TABLEAU DE BORD</span><h1>Réservation <em>n° <?= (int) $b['id'] ?></em></h1><p><a href="admin.php">← Retour aux réservations</a></p></section>
<div class="detail-card">
    <dl class="detail-list">
        <dt>Statut</dt><dd><span class="status status-<?= htmlspecialchars($b['status']) ?>"><?= htmlspecialchars($status_labels[$b['status']]) ?></span></dd>
        <dt>Établissement</dt><dd><?= htmlspecialchars($b['venue_name']) ?> — <?= htmlspecialchars($b['address']) ?>, <?= htmlspecialchars($b['city']) ?></dd>
        <dt>Date et heure</dt><dd><?= htmlspecialchars(date('d/m/Y à H:i', strtotime($b['booking_date']))) ?></dd>
        <dt>Personnes</dt><dd><?= (int) $b['people'] ?></dd>
        <dt>Client</dt><dd><?= htmlspecialchars($b['customer_name']) ?></dd>
        <dt>E-mail</dt><dd><?= htmlspecialchars($b['customer_email']) ?></dd>
        <dt>Téléphone</dt><dd><?= $b['customer_phone'] !== '' && $b['customer_phone'] !== null ? htmlspecialchars($b['customer_phone']) : '—' ?></dd>
        <dt>Notes</dt><dd><?= $b['notes'] !== '' && $b['notes'] !== null ? nl2br(htmlspecialchars($b['notes'])) : '—' ?></dd>
        <dt>Demande faite le</dt><dd><?= htmlspecialchars(date('d/m/Y H:i', strtotime($b['created_at']))) ?></dd>
    </dl>
    <?php if ($b['status'] === 'pending'): ?>
        <div class="action-row">
            <form method="post" action="admin.php"><input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>"><input type="hidden" name="action" value="confirm"><button class="btn" type="submit">Confirmer</button></form>
            <form method="post" action="admin.php"><input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>"><input type="hidden" name="action" value="reject"><button class="btn btn-reject" type="submit" data-confirm="Refuser cette réservation ?">Refuser</button></form>
        </div>
    <?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>
