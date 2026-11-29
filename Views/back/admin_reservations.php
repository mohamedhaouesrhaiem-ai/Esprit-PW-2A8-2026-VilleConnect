<?php
require_once __DIR__ . '/admin_guard.php';
require_once __DIR__ . '/../../config.php';
$db = config::getConnexion();

// Annuler ou rétablir une réservation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_id'], $_POST['status'])) {
    $status = $_POST['status'] === 'cancelled' ? 'cancelled' : 'confirmed';
    $q = $db->prepare('UPDATE bookings SET status = ? WHERE id = ?');
    $q->execute([$status, (int)$_POST['booking_id']]);
    header('Location: admin_reservations.php');
    exit;
}

// Filtre par statut
$filtre = $_GET['statut'] ?? '';
$sql = 'SELECT b.*, v.name AS venue_name, v.city, c.name AS category_name
        FROM bookings b
        JOIN venues v ON v.id = b.venue_id
        JOIN categories c ON c.id = v.category_id';
$args = [];
if ($filtre === 'confirmed' || $filtre === 'cancelled') { $sql .= ' WHERE b.status = ?'; $args[] = $filtre; }
$sql .= ' ORDER BY b.booking_date DESC';
$q = $db->prepare($sql);
$q->execute($args);
$reservations = $q->fetchAll();

$stats = $db->query("SELECT COUNT(*) AS total,
                            COALESCE(SUM(status = 'confirmed'), 0) AS confirmed,
                            COALESCE(SUM(status = 'cancelled'), 0) AS cancelled,
                            COALESCE(SUM(CASE WHEN status = 'confirmed' THEN people ELSE 0 END), 0) AS personnes
                     FROM bookings")->fetch();

$currentPage = 'reservations';
$title = 'Réservations | VilleConnect Admin';
ob_start();
?>
<h2 class="mb-4">Gestion des réservations</h2>

<div class="row g-3 mb-4">
    <div class="col-md"><div class="card border-primary h-100"><div class="card-body text-center">
        <p class="text-muted small mb-1">Total</p><p class="fs-2 fw-bold text-primary mb-0"><?= (int)$stats['total'] ?></p>
    </div></div></div>
    <div class="col-md"><div class="card border-success h-100"><div class="card-body text-center">
        <p class="text-muted small mb-1">Confirmées</p><p class="fs-2 fw-bold text-success mb-0"><?= (int)$stats['confirmed'] ?></p>
    </div></div></div>
    <div class="col-md"><div class="card border-danger h-100"><div class="card-body text-center">
        <p class="text-muted small mb-1">Annulées</p><p class="fs-2 fw-bold text-danger mb-0"><?= (int)$stats['cancelled'] ?></p>
    </div></div></div>
    <div class="col-md"><div class="card border-secondary h-100"><div class="card-body text-center">
        <p class="text-muted small mb-1">Personnes attendues</p><p class="fs-2 fw-bold text-secondary mb-0"><?= (int)$stats['personnes'] ?></p>
    </div></div></div>
</div>

<form method="GET" class="d-flex gap-2 mb-3 p-3 bg-white rounded shadow-sm">
    <label for="statut" class="visually-hidden">Statut</label>
    <select name="statut" id="statut" class="form-select w-auto">
        <option value="">Toutes les réservations</option>
        <option value="confirmed" <?= $filtre === 'confirmed' ? 'selected' : '' ?>>Confirmées</option>
        <option value="cancelled" <?= $filtre === 'cancelled' ? 'selected' : '' ?>>Annulées</option>
    </select>
    <button type="submit" class="btn btn-primary">Filtrer</button>
</form>

<table class="table table-bordered bg-white align-middle">
    <thead class="table-dark">
        <tr><th>Date</th><th>Établissement</th><th>Client</th><th>Personnes</th><th>Notes</th><th>Statut</th><th>Action</th></tr>
    </thead>
    <tbody>
        <?php if (empty($reservations)): ?>
            <tr><td colspan="7" class="text-center text-muted">Aucune réservation.</td></tr>
        <?php endif; ?>
        <?php foreach ($reservations as $r): ?>
        <tr>
            <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($r['booking_date']))) ?></td>
            <td><?= htmlspecialchars($r['venue_name']) ?><br><small class="text-muted"><?= htmlspecialchars($r['category_name']) ?> · <?= htmlspecialchars($r['city']) ?></small></td>
            <td><?= htmlspecialchars($r['customer_name']) ?><br><small class="text-muted"><?= htmlspecialchars($r['customer_email']) ?><?= $r['customer_phone'] ? ' · ' . htmlspecialchars($r['customer_phone']) : '' ?></small></td>
            <td><?= (int)$r['people'] ?></td>
            <td><small><?= htmlspecialchars((string)$r['notes']) ?></small></td>
            <td>
                <?php if ($r['status'] === 'confirmed'): ?>
                    <span class="badge bg-success">Confirmée</span>
                <?php else: ?>
                    <span class="badge bg-danger">Annulée</span>
                <?php endif; ?>
            </td>
            <td>
                <form method="POST">
                    <input type="hidden" name="booking_id" value="<?= (int)$r['id'] ?>">
                    <?php if ($r['status'] === 'confirmed'): ?>
                        <input type="hidden" name="status" value="cancelled">
                        <button type="submit" class="btn btn-sm btn-danger">Annuler</button>
                    <?php else: ?>
                        <input type="hidden" name="status" value="confirmed">
                        <button type="submit" class="btn btn-sm btn-outline-success">Rétablir</button>
                    <?php endif; ?>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/layout.php';
?>
