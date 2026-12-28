<?php
require __DIR__ . '/../../../includes/front/reservations/init.php';
require_once __DIR__ . '/../../../includes/csrf.php';
exigerCsrf();

// Only logged-in users can see their reservations.
require_login();

$user_id = (int) $vcUser['id'];
$page_title = 'Mes réservations';

// Cancel one of MY reservations (future, pending or confirmed).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_id'])) {
    $booking_id = (int) $_POST['cancel_id'];

    // "user_id = ?" guarantees a user can only cancel his own reservations.
    $cancel_sql = "UPDATE bookings
                   SET status = 'cancelled'
                   WHERE id = ?
                   AND user_id = ?
                   AND booking_date > ?
                   AND status IN ('pending', 'confirmed')";
    $cancel = $pdo->prepare($cancel_sql);
    $cancel->execute([$booking_id, $user_id, date('Y-m-d H:i:s')]);

    if ($cancel->rowCount() > 0) {
        set_flash('Votre réservation a été annulée.');
    } else {
        set_flash('Cette réservation ne peut pas être annulée.', 'error');
    }

    header('Location: my_bookings.php');
    exit;
}

// Find all reservations of the logged-in user.
$sql = 'SELECT b.*, v.name venue_name, v.city
        FROM bookings b
        JOIN venues v ON v.id = b.venue_id
        WHERE b.user_id = ?
        ORDER BY b.booking_date DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$bookings = $stmt->fetchAll();

include __DIR__ . '/../../../includes/front/reservations/header.php';
?>
<section class="page-intro"><span class="eyebrow">ESPACE CITOYEN</span><h1>Mes <em>réservations</em></h1><p>Suivez le statut de vos réservations : en attente, confirmée ou refusée.</p></section>
<div class="booking-list"><?php if (!$bookings): ?><div class="empty">Vous n'avez encore aucune réservation. <a href="index.php"><strong>Explorer les établissements</strong></a></div><?php endif; ?><?php foreach ($bookings as $b): ?><article class="booking-row"><div class="booking-date"><strong><?= date('d', strtotime($b['booking_date'])) ?></strong><span><?= date('M', strtotime($b['booking_date'])) ?></span></div><div class="booking-info"><h3><?= htmlspecialchars($b['venue_name']) ?></h3><p><?= htmlspecialchars($b['city']) ?> · <?= date('H:i', strtotime($b['booking_date'])) ?> · <?= (int) $b['people'] ?> personne(s)</p><span class="status status-<?= htmlspecialchars($b['status']) ?>"><?= htmlspecialchars($status_labels[$b['status']]) ?></span></div><?php if (($b['status'] === 'pending' || $b['status'] === 'confirmed') && strtotime($b['booking_date']) > time()): ?><form method="post" class="cancel-link"><?= champCsrf() ?><input type="hidden" name="cancel_id" value="<?= (int) $b['id'] ?>"><button class="text-btn" type="submit" data-confirm="Annuler cette réservation ?">Annuler</button></form><?php endif; ?></article><?php endforeach; ?></div>
<?php include __DIR__ . '/../../../includes/front/reservations/footer.php'; ?>
