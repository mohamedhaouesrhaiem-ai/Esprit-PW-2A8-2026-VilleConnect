<?php
require_once __DIR__ . '/../../includes/back/admin_guard.php';
require_once __DIR__ . '/../../includes/csrf.php';
exigerCsrf();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/mail.php';
$db = config::getConnexion();

$status_labels = ['pending' => 'En attente', 'confirmed' => 'Confirmée', 'rejected' => 'Refusée', 'cancelled' => 'Annulée'];
$status_colors = ['pending' => 'warning text-dark', 'confirmed' => 'success', 'rejected' => 'danger', 'cancelled' => 'secondary'];

// Confirmer ou refuser une réservation en attente
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_id'], $_POST['action'])) {
    $booking_id = (int) $_POST['booking_id'];

    $find = $db->prepare("SELECT b.*, v.name AS venue_name FROM bookings b JOIN venues v ON v.id = b.venue_id
                          WHERE b.id = ? AND b.status = 'pending'");
    $find->execute([$booking_id]);
    $booking = $find->fetch();

    if (!$booking) {
        $_SESSION['flash_resa'] = ['danger', 'Réservation introuvable ou déjà traitée.'];
    } elseif ($_POST['action'] === 'confirm') {
        $q = $db->prepare("UPDATE bookings SET status = 'confirmed' WHERE id = ?");
        $q->execute([$booking_id]);

        // L'e-mail est envoyé seulement à la confirmation
        $mail_error = send_confirmation_email($booking['customer_email'], $booking['customer_name'],
                                              $booking['venue_name'], $booking['booking_date']);
        if ($mail_error === '') {
            $_SESSION['flash_resa'] = ['success', 'Réservation confirmée. Un e-mail a été envoyé à ' . $booking['customer_email'] . '.'];
        } else {
            $_SESSION['flash_resa'] = ['warning', 'Réservation confirmée, mais l\'e-mail n\'a pas pu être envoyé : ' . $mail_error];
        }
    } elseif ($_POST['action'] === 'reject') {
        $q = $db->prepare("UPDATE bookings SET status = 'rejected' WHERE id = ?");
        $q->execute([$booking_id]);
        $_SESSION['flash_resa'] = ['success', 'Réservation refusée.'];
    }

    header('Location: admin_reservations.php');
    exit;
}

// Filtre par statut
$filtre = isset($_GET['statut']) ? $_GET['statut'] : '';
if (!isset($status_labels[$filtre])) {
    $filtre = '';
}
$sql = 'SELECT b.*, v.name AS venue_name, v.city, c.name AS category_name
        FROM bookings b
        JOIN venues v ON v.id = b.venue_id
        JOIN categories c ON c.id = v.category_id';
$args = [];
if ($filtre !== '') {
    $sql .= ' WHERE b.status = ?';
    $args[] = $filtre;
}
$sql .= ' ORDER BY b.booking_date DESC';
$q = $db->prepare($sql);
$q->execute($args);
$reservations = $q->fetchAll();

$stats = $db->query("SELECT COUNT(*) AS total,
                            COALESCE(SUM(status = 'pending'), 0) AS pending,
                            COALESCE(SUM(status = 'confirmed'), 0) AS confirmed,
                            COALESCE(SUM(status = 'rejected'), 0) AS rejected,
                            COALESCE(SUM(status = 'cancelled'), 0) AS cancelled
                     FROM bookings")->fetch();

$flash = null;
if (isset($_SESSION['flash_resa'])) {
    $flash = $_SESSION['flash_resa'];
    unset($_SESSION['flash_resa']);
}

$currentPage = 'reservations';
$title = 'Réservations | VilleConnect Admin';
ob_start();
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0">Gestion des réservations</h2>
    <a href="admin_horaires.php" class="btn btn-outline-primary"><i class="fa fa-clock me-1"></i>Horaires des établissements</a>
</div>

<?php if ($flash): ?>
    <div class="alert alert-<?= $flash[0] ?>"><?= htmlspecialchars($flash[1]) ?></div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-md"><div class="card border-primary h-100"><div class="card-body text-center">
        <p class="text-muted small mb-1">Total</p><p class="fs-2 fw-bold text-primary mb-0"><?= (int)$stats['total'] ?></p>
    </div></div></div>
    <div class="col-md"><div class="card border-warning h-100"><div class="card-body text-center">
        <p class="text-muted small mb-1">En attente</p><p class="fs-2 fw-bold text-warning mb-0"><?= (int)$stats['pending'] ?></p>
    </div></div></div>
    <div class="col-md"><div class="card border-success h-100"><div class="card-body text-center">
        <p class="text-muted small mb-1">Confirmées</p><p class="fs-2 fw-bold text-success mb-0"><?= (int)$stats['confirmed'] ?></p>
    </div></div></div>
    <div class="col-md"><div class="card border-danger h-100"><div class="card-body text-center">
        <p class="text-muted small mb-1">Refusées</p><p class="fs-2 fw-bold text-danger mb-0"><?= (int)$stats['rejected'] ?></p>
    </div></div></div>
    <div class="col-md"><div class="card border-secondary h-100"><div class="card-body text-center">
        <p class="text-muted small mb-1">Annulées</p><p class="fs-2 fw-bold text-secondary mb-0"><?= (int)$stats['cancelled'] ?></p>
    </div></div></div>
</div>

<form method="GET" class="d-flex gap-2 mb-3 p-3 bg-white rounded shadow-sm">
    <label for="statut" class="visually-hidden">Statut</label>
    <select name="statut" id="statut" class="form-select w-auto">
        <option value="">Toutes les réservations</option>
        <?php foreach ($status_labels as $key => $label): ?>
            <option value="<?= $key ?>" <?= $filtre === $key ? 'selected' : '' ?>><?= $label ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary">Filtrer</button>
</form>

<table class="table table-bordered bg-white align-middle">
    <thead class="table-dark">
        <tr><th>Date</th><th>Établissement</th><th>Client</th><th>Personnes</th><th>Statut</th><th>Actions</th></tr>
    </thead>
    <tbody>
        <?php if (empty($reservations)): ?>
            <tr><td colspan="6" class="text-center text-muted">Aucune réservation.</td></tr>
        <?php endif; ?>
        <?php foreach ($reservations as $r): ?>
        <tr>
            <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($r['booking_date']))) ?></td>
            <td><?= htmlspecialchars($r['venue_name']) ?><br><small class="text-muted"><?= htmlspecialchars($r['category_name']) ?> · <?= htmlspecialchars($r['city']) ?></small></td>
            <td><?= htmlspecialchars($r['customer_name']) ?><br><small class="text-muted"><?= htmlspecialchars($r['customer_email']) ?></small></td>
            <td><?= (int)$r['people'] ?></td>
            <td><span class="badge bg-<?= $status_colors[$r['status']] ?>"><?= $status_labels[$r['status']] ?></span></td>
            <td>
                <div class="d-flex gap-1 flex-wrap">
                    <a href="admin_reservation_details.php?id=<?= (int)$r['id'] ?>" class="btn btn-sm btn-outline-primary">Détails</a>
                    <?php if ($r['status'] === 'pending'): ?>
                        <form method="POST"><?= champCsrf() ?>
                            <input type="hidden" name="booking_id" value="<?= (int)$r['id'] ?>">
                            <input type="hidden" name="action" value="confirm">
                            <button type="submit" class="btn btn-sm btn-success">Confirmer</button>
                        </form>
                        <form method="POST"><?= champCsrf() ?>
                            <input type="hidden" name="booking_id" value="<?= (int)$r['id'] ?>">
                            <input type="hidden" name="action" value="reject">
                            <button type="submit" class="btn btn-sm btn-danger">Refuser</button>
                        </form>
                    <?php endif; ?>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/layout.php';
?>
