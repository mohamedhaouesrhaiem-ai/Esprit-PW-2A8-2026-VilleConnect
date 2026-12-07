<?php
require 'config.php';

// Only administrators can open this page.
require_admin();

$page_title = 'Horaires des établissements';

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
        header('Location: admin_schedule.php');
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

        if ($date === '' || date('Y-m-d', strtotime($date)) !== $date) {
            set_flash('Date de fermeture invalide.', 'error');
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

    header('Location: admin_schedule.php?venue_id=' . $venue_id);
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

include 'includes/header.php';
?>
<section class="page-intro"><span class="eyebrow">TABLEAU DE BORD</span><h1>Horaires des <em>établissements</em></h1><p>Choisissez un établissement pour modifier ses jours et heures d'ouverture.</p></section>
<div class="filters"><?php foreach ($venues as $v): ?><a class="chip <?= $venue_id === (int) $v['id'] ? 'active' : '' ?>" href="?venue_id=<?= (int) $v['id'] ?>"><?= htmlspecialchars($v['name']) ?></a><?php endforeach; ?></div>

<?php if ($venue): ?>
<section class="section-head"><div><span class="eyebrow">OUVERTURE HEBDOMADAIRE</span><h2><?= htmlspecialchars($venue['name']) ?></h2></div></section>
<form method="post">
    <input type="hidden" name="venue_id" value="<?= (int) $venue['id'] ?>">
    <input type="hidden" name="action" value="save_schedule">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Jour</th><th>Ouvert</th><th>Ouverture</th><th>Fermeture</th></tr></thead>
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
                    <td><input type="checkbox" name="open_<?= $d ?>" value="1" <?= $is_open ? 'checked' : '' ?>></td>
                    <td><input type="time" name="from_<?= $d ?>" value="<?= $from ?>"></td>
                    <td><input type="time" name="to_<?= $d ?>" value="<?= $to ?>"></td>
                </tr>
            <?php endfor; ?>
            </tbody>
        </table>
    </div>
    <p class="muted">Décochez « Ouvert » pour un jour de repos.</p>
    <button class="btn" type="submit">Enregistrer les horaires</button>
</form>

<section class="section-head"><div><span class="eyebrow">JOURS EXCEPTIONNELS</span><h2>Fermetures exceptionnelles</h2></div></section>
<form method="post" class="lookup-form">
    <input type="hidden" name="venue_id" value="<?= (int) $venue['id'] ?>">
    <input type="hidden" name="action" value="add_closure">
    <label>Date<input type="date" name="closure_date" required></label>
    <label>Raison (facultatif)<input name="reason" placeholder="Jour férié, travaux..."></label>
    <button class="btn" type="submit">Ajouter</button>
</form>
<?php if ($closures): ?>
<div class="table-wrap table-space">
    <table>
        <thead><tr><th>Date</th><th>Raison</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach ($closures as $c): ?>
            <tr>
                <td><?= htmlspecialchars(date('d/m/Y', strtotime($c['closure_date']))) ?></td>
                <td><?= htmlspecialchars($c['reason']) ?></td>
                <td><form method="post"><input type="hidden" name="venue_id" value="<?= (int) $venue['id'] ?>"><input type="hidden" name="action" value="delete_closure"><input type="hidden" name="closure_id" value="<?= (int) $c['id'] ?>"><button class="text-btn" type="submit" data-confirm="Supprimer cette fermeture ?">Supprimer</button></form></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php else: ?><div class="empty">Aucune fermeture exceptionnelle.</div><?php endif; ?>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
