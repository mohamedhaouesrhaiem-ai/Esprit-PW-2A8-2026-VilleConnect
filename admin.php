<?php
require 'config.php';
require 'includes/mail.php';

// Only administrators can open this page.
require_admin();

$page_title = 'Gestion des réservations';

// When the admin clicks Confirm or Reject on a pending reservation.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['booking_id'])) {
    $booking_id = (int) $_POST['booking_id'];
    $action = $_POST['action'];

    // Only a pending reservation can be confirmed or rejected.
    $find_sql = "SELECT b.*, v.name venue_name
                 FROM bookings b
                 JOIN venues v ON v.id = b.venue_id
                 WHERE b.id = ? AND b.status = 'pending'";
    $find = $pdo->prepare($find_sql);
    $find->execute([$booking_id]);
    $booking = $find->fetch();

    if (!$booking) {
        set_flash('Réservation introuvable ou déjà traitée.', 'error');
    } elseif ($action === 'confirm') {
        $update = $pdo->prepare("UPDATE bookings SET status = 'confirmed' WHERE id = ?");
        $update->execute([$booking_id]);

        // The confirmation e-mail is sent only when the reservation is confirmed.
        $mail_error = send_confirmation_email(
            $booking['customer_email'],
            $booking['customer_name'],
            $booking['venue_name'],
            $booking['booking_date']
        );

        if ($mail_error === '') {
            set_flash('Réservation confirmée. Un e-mail a été envoyé à ' . $booking['customer_email'] . '.');
        } else {
            set_flash('Réservation confirmée, mais l\'e-mail n\'a pas pu être envoyé : ' . $mail_error, 'error');
        }
    } elseif ($action === 'reject') {
        $update = $pdo->prepare("UPDATE bookings SET status = 'rejected' WHERE id = ?");
        $update->execute([$booking_id]);

        set_flash('Réservation refusée.');
    }

    header('Location: admin.php');
    exit;
}

// Count all bookings and count each status.
$stats_sql = "SELECT COUNT(*) total,
                     SUM(status = 'pending') pending,
                     SUM(status = 'confirmed') confirmed,
                     SUM(status = 'rejected') rejected,
                     SUM(status = 'cancelled') cancelled
              FROM bookings";
$stats_query = $pdo->query($stats_sql);
$stats = $stats_query->fetch();

// Filter by status (all, pending, confirmed, rejected, cancelled).
$filter = isset($_GET['status']) ? $_GET['status'] : 'all';
if ($filter !== 'pending' && $filter !== 'confirmed' && $filter !== 'rejected' && $filter !== 'cancelled') {
    $filter = 'all';
}

// Get the bookings with the establishment name.
$rows_sql = 'SELECT b.*, v.name venue_name
             FROM bookings b
             JOIN venues v ON v.id = b.venue_id';
$args = [];

if ($filter !== 'all') {
    $rows_sql .= ' WHERE b.status = ?';
    $args[] = $filter;
}

$rows_sql .= ' ORDER BY b.booking_date DESC';
$rows_query = $pdo->prepare($rows_sql);
$rows_query->execute($args);
$rows = $rows_query->fetchAll();

$filters = [
    'all' => 'Toutes',
    'pending' => 'En attente',
    'confirmed' => 'Confirmées',
    'rejected' => 'Refusées',
    'cancelled' => 'Annulées'
];

include 'includes/header.php';
?>
<section class="page-intro"><span class="eyebrow">TABLEAU DE BORD</span><h1>Gestion des <em>réservations</em></h1><p>Vérifiez les demandes, puis confirmez ou refusez-les.</p></section>
<div class="stats stats-5">
    <div class="stat"><span>Total</span><strong><?= (int) $stats['total'] ?></strong></div>
    <div class="stat"><span>En attente</span><strong><?= (int) $stats['pending'] ?></strong></div>
    <div class="stat"><span>Confirmées</span><strong><?= (int) $stats['confirmed'] ?></strong></div>
    <div class="stat"><span>Refusées</span><strong><?= (int) $stats['rejected'] ?></strong></div>
    <div class="stat"><span>Annulées</span><strong><?= (int) $stats['cancelled'] ?></strong></div>
</div>
<div class="filters"><?php foreach ($filters as $key => $label): ?><a class="chip <?= $filter === $key ? 'active' : '' ?>" href="?status=<?= $key ?>"><?= $label ?></a><?php endforeach; ?></div>
<div class="table-wrap table-space">
    <table>
        <thead><tr><th>Établissement</th><th>Client</th><th>Date</th><th>Personnes</th><th>Statut</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= htmlspecialchars($r['venue_name']) ?></td>
                <td><?= htmlspecialchars($r['customer_name']) ?><small><?= htmlspecialchars($r['customer_email']) ?></small></td>
                <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($r['booking_date']))) ?></td>
                <td><?= (int) $r['people'] ?></td>
                <td><span class="status status-<?= htmlspecialchars($r['status']) ?>"><?= htmlspecialchars($status_labels[$r['status']]) ?></span></td>
                <td>
                    <div class="table-actions">
                        <a class="link-btn" href="admin_booking.php?id=<?= (int) $r['id'] ?>">Détails</a>
                        <?php if ($r['status'] === 'pending'): ?>
                            <form method="post"><input type="hidden" name="booking_id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="action" value="confirm"><button class="text-btn text-ok" type="submit">Confirmer</button></form>
                            <form method="post"><input type="hidden" name="booking_id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="action" value="reject"><button class="text-btn" type="submit" data-confirm="Refuser cette réservation ?">Refuser</button></form>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php if (!$rows): ?><div class="empty">Aucune réservation dans cette catégorie.</div><?php endif; ?>
<?php include 'includes/footer.php'; ?>
