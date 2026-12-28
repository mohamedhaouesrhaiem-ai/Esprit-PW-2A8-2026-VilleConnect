<?php
require_once __DIR__ . '/../../includes/back/admin_guard.php';
require_once __DIR__ . '/../../includes/csrf.php';
exigerCsrf();
require_once __DIR__ . '/../../config/database.php';
$pdo = config::getConnexion();

$day_names = ['', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];

// Message affiché une seule fois sur la page suivante ($type : success ou error)
function set_flash($text, $type = 'success')
{
    $_SESSION['flash_resa'] = [$type === 'error' ? 'danger' : 'success', $text];
}

// Is $t a time written like 09:30 ?
function valid_time($t)
{
    return $t !== '' && date('H:i', strtotime($t)) === $t;
}

// ---------- Actions (forms) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['venue_id'])) {
    $venue_id = (int) $_POST['venue_id'];
    $action = $_POST['action'];

    // Check that the establishment exists.
    $check = $pdo->prepare('SELECT COUNT(*) FROM venues WHERE id = ?');
    $check->execute([$venue_id]);

    if ($check->fetchColumn() == 0) {
        set_flash('Établissement introuvable.', 'error');
        header('Location: admin_horaires.php');
        exit;
    }

    // Save the weekly schedule.
    if ($action === 'save_schedule') {
        $errors = [];
        $days = [];

        for ($d = 1; $d <= 7; $d++) {
            $is_open = isset($_POST['open_' . $d]) ? 1 : 0;
            $from = isset($_POST['from_' . $d]) ? trim($_POST['from_' . $d]) : '';
            $to = isset($_POST['to_' . $d]) ? trim($_POST['to_' . $d]) : '';

            if ($is_open) {
                if (!valid_time($from) || !valid_time($to) || $from >= $to) {
                    $errors[] = $day_names[$d] . ' : l\'heure de fermeture doit être après l\'heure d\'ouverture.';
                }
            }

            // A closed day keeps its hours if they are valid, otherwise 00:00.
            if (!valid_time($from)) {
                $from = '00:00';
            }
            if (!valid_time($to)) {
                $to = '00:00';
            }

            $days[$d] = [$is_open, $from . ':00', $to . ':00'];
        }

        if ($errors) {
            set_flash(implode(' ', $errors), 'error');
        } else {
            // Replace the 7 rows of this establishment.
            $del = $pdo->prepare('DELETE FROM venue_schedules WHERE venue_id = ?');
            $del->execute([$venue_id]);

            $ins = $pdo->prepare('INSERT INTO venue_schedules (venue_id, day_of_week, is_open, open_time, close_time) VALUES (?, ?, ?, ?, ?)');
            for ($d = 1; $d <= 7; $d++) {
                $ins->execute([$venue_id, $d, $days[$d][0], $days[$d][1], $days[$d][2]]);
            }

            set_flash('Horaires enregistrés.');
        }
    }

    // Add an exceptional closing date.
    if ($action === 'add_closure') {
        $date = isset($_POST['closure_date']) ? trim($_POST['closure_date']) : '';
        $reason = isset($_POST['reason']) ? trim($_POST['reason']) : '';

        if ($date === '' || date('Y-m-d', strtotime($date)) !== $date || $date < date('Y-m-d')) {
            set_flash('Date de fermeture invalide.', 'error');
        } elseif (mb_strlen($reason) > 150) {
            set_flash('La raison est trop longue (150 caractères maximum).', 'error');
        } else {
            // INSERT IGNORE: adding the same date twice does nothing.
            $ins = $pdo->prepare('INSERT IGNORE INTO venue_closures (venue_id, closure_date, reason) VALUES (?, ?, ?)');
            $ins->execute([$venue_id, $date, $reason]);
            set_flash('Fermeture exceptionnelle ajoutée.');
        }
    }

    // Delete an exceptional closing date.
    if ($action === 'delete_closure' && isset($_POST['closure_id'])) {
        $del = $pdo->prepare('DELETE FROM venue_closures WHERE id = ? AND venue_id = ?');
        $del->execute([(int) $_POST['closure_id'], $venue_id]);
        set_flash('Fermeture exceptionnelle supprimée.');
    }

    header('Location: admin_horaires.php?venue_id=' . $venue_id);
    exit;
}

// ---------- Display ----------
$venues = $pdo->query('SELECT id, name FROM venues ORDER BY name')->fetchAll();

$venue_id = isset($_GET['venue_id']) ? (int) $_GET['venue_id'] : 0;
$venue = null;
$by_day = [];
$closures = [];

if ($venue_id > 0) {
    $s = $pdo->prepare('SELECT * FROM venues WHERE id = ?');
    $s->execute([$venue_id]);
    $venue = $s->fetch();
}

if ($venue) {
    $s = $pdo->prepare('SELECT * FROM venue_schedules WHERE venue_id = ?');
    $s->execute([$venue_id]);
    foreach ($s->fetchAll() as $row) {
        $by_day[$row['day_of_week']] = $row;
    }

    $s = $pdo->prepare('SELECT * FROM venue_closures WHERE venue_id = ? ORDER BY closure_date');
    $s->execute([$venue_id]);
    $closures = $s->fetchAll();
}

$flash = null;
if (isset($_SESSION['flash_resa'])) {
    $flash = $_SESSION['flash_resa'];
    unset($_SESSION['flash_resa']);
}

$currentPage = 'reservations';
$title = 'Horaires des établissements | VilleConnect Admin';
ob_start();
?>
<a href="admin_reservations.php" class="btn btn-link px-0 mb-2"><i class="fa fa-arrow-left me-1"></i>Retour aux réservations</a>
<h2 class="mb-2">Horaires des établissements</h2>
<p class="text-muted mb-4">Choisissez un établissement pour modifier ses jours et heures d'ouverture.</p>

<?php if ($flash): ?>
    <div class="alert alert-<?= $flash[0] ?>"><?= htmlspecialchars($flash[1]) ?></div>
<?php endif; ?>

<div class="d-flex flex-wrap gap-2 mb-4">
    <?php foreach ($venues as $v): ?>
        <a class="btn btn-sm <?= $venue_id === (int) $v['id'] ? 'btn-primary' : 'btn-outline-primary' ?>" href="?venue_id=<?= (int) $v['id'] ?>"><?= htmlspecialchars($v['name']) ?></a>
    <?php endforeach; ?>
</div>

<?php if ($venue): ?>
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <h4 class="mb-3"><i class="fa fa-clock me-2 text-primary"></i>Ouverture hebdomadaire — <?= htmlspecialchars($venue['name']) ?></h4>
        <form method="POST" data-valider><?= champCsrf() ?>
            <input type="hidden" name="venue_id" value="<?= (int) $venue['id'] ?>">
            <input type="hidden" name="action" value="save_schedule">
            <table class="table table-bordered align-middle">
                <thead class="table-dark"><tr><th>Jour</th><th>Ouvert</th><th>Ouverture</th><th>Fermeture</th></tr></thead>
                <tbody>
                <?php for ($d = 1; $d <= 7; $d++): ?>
                    <?php
                    $row = isset($by_day[$d]) ? $by_day[$d] : null;
                    $is_open = $row ? $row['is_open'] : 0;
                    $from = $row ? substr($row['open_time'], 0, 5) : '09:00';
                    $to = $row ? substr($row['close_time'], 0, 5) : '18:00';
                    ?>
                    <tr>
                        <td><strong><?= $day_names[$d] ?></strong></td>
                        <td><input class="form-check-input" type="checkbox" name="open_<?= $d ?>" value="1" <?= $is_open ? 'checked' : '' ?>></td>
                        <td><input class="form-control" type="time" name="from_<?= $d ?>" value="<?= $from ?>"></td>
                        <td><input class="form-control" type="time" name="to_<?= $d ?>" data-regles="ouverture:<?= $d ?>" value="<?= $to ?>"></td>
                    </tr>
                <?php endfor; ?>
                </tbody>
            </table>
            <p class="text-muted small">Décochez « Ouvert » pour un jour de repos.</p>
            <button class="btn btn-primary" type="submit">Enregistrer les horaires</button>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <h4 class="mb-3"><i class="fa fa-calendar-times me-2 text-danger"></i>Fermetures exceptionnelles</h4>
        <form method="POST" class="row g-2 align-items-start mb-3" data-valider><?= champCsrf() ?>
            <input type="hidden" name="venue_id" value="<?= (int) $venue['id'] ?>">
            <input type="hidden" name="action" value="add_closure">
            <div class="col-md-4">
                <label class="form-label" for="closure_date">Date</label>
                <input class="form-control" type="date" id="closure_date" name="closure_date" data-regles="requis|futur" required>
            </div>
            <div class="col-md-5">
                <label class="form-label" for="reason">Raison (facultatif)</label>
                <input class="form-control" id="reason" name="reason" data-regles="max:150" placeholder="Jour férié, travaux...">
            </div>
            <div class="col-md-3">
                <label class="form-label d-none d-md-block">&nbsp;</label><button class="btn btn-success w-100" type="submit">Ajouter</button>
            </div>
        </form>
        <table class="table table-bordered align-middle mb-0">
            <thead class="table-light"><tr><th>Date</th><th>Raison</th><th>Action</th></tr></thead>
            <tbody>
            <?php if (!$closures): ?>
                <tr><td colspan="3" class="text-center text-muted">Aucune fermeture exceptionnelle.</td></tr>
            <?php endif; ?>
            <?php foreach ($closures as $c): ?>
                <tr>
                    <td><?= htmlspecialchars(date('d/m/Y', strtotime($c['closure_date']))) ?></td>
                    <td><?= htmlspecialchars($c['reason']) ?></td>
                    <td>
                        <form method="POST"><?= champCsrf() ?>
                            <input type="hidden" name="venue_id" value="<?= (int) $venue['id'] ?>">
                            <input type="hidden" name="action" value="delete_closure">
                            <input type="hidden" name="closure_id" value="<?= (int) $c['id'] ?>">
                            <button class="btn btn-sm btn-danger" type="submit" data-confirm="Supprimer cette fermeture ?">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/layout.php';
?>
