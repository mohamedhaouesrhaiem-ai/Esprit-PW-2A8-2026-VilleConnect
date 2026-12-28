<?php
require_once __DIR__ . '/../../includes/back/admin_guard.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../config/database.php';
$db = config::getConnexion();

$status_labels = ['pending' => 'En attente', 'confirmed' => 'Confirmée', 'rejected' => 'Refusée', 'cancelled' => 'Annulée'];
$status_colors = ['pending' => 'warning text-dark', 'confirmed' => 'success', 'rejected' => 'danger', 'cancelled' => 'secondary'];

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$q = $db->prepare('SELECT b.*, v.name AS venue_name, v.address, v.city
                   FROM bookings b JOIN venues v ON v.id = b.venue_id
                   WHERE b.id = ?');
$q->execute([$id]);
$b = $q->fetch();

if (!$b) {
    header('Location: admin_reservations.php');
    exit;
}

$currentPage = 'reservations';
$title = 'Détails de la réservation | VilleConnect Admin';
ob_start();
?>
<a href="admin_reservations.php" class="btn btn-link px-0 mb-2"><i class="fa fa-arrow-left me-1"></i>Retour aux réservations</a>
<h2 class="mb-4">Réservation n° <?= (int)$b['id'] ?></h2>

<div class="card shadow-sm">
    <div class="card-body">
        <table class="table mb-4">
            <tr><th style="width:220px;">Statut</th><td><span class="badge bg-<?= $status_colors[$b['status']] ?>"><?= $status_labels[$b['status']] ?></span></td></tr>
            <tr><th>Établissement</th><td><?= htmlspecialchars($b['venue_name']) ?> — <?= htmlspecialchars($b['address']) ?>, <?= htmlspecialchars($b['city']) ?></td></tr>
            <tr><th>Date et heure</th><td><?= htmlspecialchars(date('d/m/Y à H:i', strtotime($b['booking_date']))) ?></td></tr>
            <tr><th>Personnes</th><td><?= (int)$b['people'] ?></td></tr>
            <tr><th>Client</th><td><?= htmlspecialchars($b['customer_name']) ?></td></tr>
            <tr><th>E-mail</th><td><?= htmlspecialchars($b['customer_email']) ?></td></tr>
            <tr><th>Téléphone</th><td><?= $b['customer_phone'] ? htmlspecialchars($b['customer_phone']) : '—' ?></td></tr>
            <tr><th>Notes</th><td><?= $b['notes'] ? nl2br(htmlspecialchars($b['notes'])) : '—' ?></td></tr>
            <tr><th>Demande faite le</th><td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($b['created_at']))) ?></td></tr>
        </table>

        <?php if ($b['status'] === 'pending'): ?>
        <div class="d-flex gap-2">
            <form method="POST" action="admin_reservations.php"><?= champCsrf() ?>
                <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                <input type="hidden" name="action" value="confirm">
                <button type="submit" class="btn btn-success">Confirmer</button>
            </form>
            <form method="POST" action="admin_reservations.php"><?= champCsrf() ?>
                <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                <input type="hidden" name="action" value="reject">
                <button type="submit" class="btn btn-danger">Refuser</button>
            </form>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/layout.php';
?>
