<?php
require __DIR__ . '/../../../includes/front/reservations/init.php';
require_once __DIR__ . '/../../../includes/csrf.php';
exigerCsrf();

// Only logged-in users can book.
require_login();

// Get the establishment ID from the URL.
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Find the selected active establishment.
$sql = 'SELECT v.*, c.name category_name
        FROM venues v
        JOIN categories c ON c.id = v.category_id
        WHERE v.id = ? AND v.is_active = 1';
$s = $pdo->prepare($sql);
$s->execute([$id]);
$venue = $s->fetch();

if (!$venue) {
    http_response_code(404);
    exit('Établissement introuvable.');
}

// Weekly opening schedule (shown on the page and used for the check).
$sch = $pdo->prepare('SELECT * FROM venue_schedules WHERE venue_id = ? ORDER BY day_of_week');
$sch->execute([$id]);
$schedule = $sch->fetchAll();

$errors = [];
$success = false;

// Process the form only when the visitor submits it.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Name and e-mail come from the logged-in account.
    $name = $vcUser['prenom'] . ' ' . $vcUser['nom'];
    $email = $vcUser['email'];
    $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    $date = isset($_POST['date']) ? trim($_POST['date']) : '';
    $time = isset($_POST['time']) ? trim($_POST['time']) : '';
    $people = isset($_POST['people']) ? (int) $_POST['people'] : 1;
    $notes = isset($_POST['notes']) ? trim($_POST['notes']) : '';

    if ($people < 1 || $people > 20) {
        $errors[] = 'Nombre de personnes invalide.';
    }

    if ($phone !== '' && !preg_match('/^[0-9 +]{8,20}$/', $phone)) {
        $errors[] = 'Le numéro de téléphone n\'est pas valide.';
    }

    if (mb_strlen($notes) > 500) {
        $errors[] = 'Les notes ne doivent pas dépasser 500 caractères.';
    }

    // Combine the selected date and time.
    $dt = $date . ' ' . $time . ':00';

    // The date must look like 2027-01-31 and the time like 14:00.
    $valid_format = (
        $date !== '' && $time !== '' &&
        date('Y-m-d', strtotime($date)) === $date &&
        date('H:i', strtotime($time)) === $time
    );

    if (!$valid_format || strtotime($dt) <= time()) {
        $errors[] = 'Choisissez une date et une heure futures.';
    }

    // Check that the establishment is open at this date and time.
    if (!$errors) {
        // 1) Exceptional closing date?
        $closed = $pdo->prepare('SELECT COUNT(*) FROM venue_closures WHERE venue_id = ? AND closure_date = ?');
        $closed->execute([$id, $date]);

        if ($closed->fetchColumn() > 0) {
            $errors[] = 'L\'établissement est fermé à cette date (fermeture exceptionnelle).';
        } else {
            // 2) Opening day and hours (1 = Monday ... 7 = Sunday).
            $week_day = date('N', strtotime($date));
            $open = $pdo->prepare('SELECT * FROM venue_schedules WHERE venue_id = ? AND day_of_week = ?');
            $open->execute([$id, $week_day]);
            $day = $open->fetch();

            if (!$day || $day['is_open'] == 0) {
                $errors[] = 'L\'établissement est fermé ce jour-là (' . $day_names[$week_day] . ').';
            } else {
                $open_time = substr($day['open_time'], 0, 5);
                $close_time = substr($day['close_time'], 0, 5);

                if ($time < $open_time || $time >= $close_time) {
                    $errors[] = 'Horaire hors ouverture : ce jour-là, l\'établissement est ouvert de ' . $open_time . ' à ' . $close_time . '.';
                }
            }
        }
    }

    // Save the reservation with the status "pending" if there are no errors.
    // There is no limit on the number of reservations per time slot.
    if (!$errors) {
        $insert_sql = "INSERT INTO bookings
            (user_id, venue_id, customer_name, customer_email, customer_phone,
             booking_date, people, notes, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')";
        $ins = $pdo->prepare($insert_sql);

        try {
            $ins->execute([$vcUser['id'], $id, $name, $email, $phone, $dt, $people, $notes]);
            $success = true;
        } catch (PDOException $e) {
            // The database trigger refuses a booking outside the opening schedule.
            $errors[] = 'Réservation refusée : l\'établissement est fermé à ce créneau.';
        }
    }
}

$page_title = 'Réserver · ' . $venue['name'];
include __DIR__ . '/../../../includes/front/reservations/header.php';
?>
<div class="booking-layout"><div class="booking-main"><a class="back" href="index.php">← Retour à l'exploration</a><span class="eyebrow">RÉSERVATION</span><h1>Réserver chez<br><em><?= htmlspecialchars($venue['name']) ?></em></h1><p class="muted"><?= htmlspecialchars($venue['description']) ?></p>
<?php if ($success): ?><div class="success"><div class="success-icon">✓</div><h2>Demande enregistrée !</h2><p>Votre réservation est <strong>en attente</strong> de validation par l'administrateur. Vous recevrez un e-mail dès qu'elle sera confirmée. Suivez son statut dans Mes réservations.</p><a class="btn" href="my_bookings.php">Mes réservations</a><a class="btn btn-outline" href="index.php">Explorer d'autres lieux</a></div><?php else: ?>
<?php if ($errors): ?><div class="alert"><?php foreach ($errors as $e): ?><p><?= htmlspecialchars($e) ?></p><?php endforeach; ?></div><?php endif; ?>
<form data-valider method="post" class="booking-form"><?= champCsrf() ?><div class="form-grid"><label>Nom complet<input name="name" readonly value="<?= htmlspecialchars($vcUser['prenom'] . ' ' . $vcUser['nom']) ?>"></label><label>E-mail<input name="email" type="email" readonly value="<?= htmlspecialchars($vcUser['email']) ?>"></label><label>Téléphone <span class="muted">(facultatif)</span><input name="phone" data-regles="telephone" value="<?= htmlspecialchars(isset($_POST['phone']) ? $_POST['phone'] : '') ?>" placeholder="+216"></label><label>Nombre de personnes<select name="people"><?php for ($i = 1; $i <= 20; $i++): ?><option value="<?= $i ?>" <?= ((int) (isset($_POST['people']) ? $_POST['people'] : 2) === $i) ? 'selected' : '' ?>><?= $i ?></option><?php endfor; ?></select></label><label>Date<input type="date" name="date" data-regles="requis|futur" required min="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars(isset($_POST['date']) ? $_POST['date'] : '') ?>"></label><label>Heure<select name="time" data-regles="requis" required><option value="">Choisir</option><?php foreach (explode(',', $venue['opening_slots']) as $slot): ?><option <?= (isset($_POST['time']) ? $_POST['time'] : '') === $slot ? 'selected' : '' ?> value="<?= htmlspecialchars($slot) ?>"><?= htmlspecialchars($slot) ?></option><?php endforeach; ?></select></label></div><label>Notes ou demandes <span class="muted">(facultatif)</span><textarea name="notes" data-regles="max:500" rows="3" placeholder="Une précision pour l'établissement..."><?= htmlspecialchars(isset($_POST['notes']) ? $_POST['notes'] : '') ?></textarea></label><button class="btn btn-wide" type="submit">Envoyer la demande ↗</button><small class="muted">Votre demande sera vérifiée puis confirmée par l'administrateur. Aucun paiement en ligne.</small></form><?php endif; ?></div><aside class="booking-aside"><div class="aside-cover cover-<?= (int) $venue['id'] % 5 ?>"><span class="cover-icon"><?= htmlspecialchars($venue['icon']) ?></span></div><div class="aside-details"><span class="tag"><?= htmlspecialchars($venue['category_name']) ?></span><h3><?= htmlspecialchars($venue['name']) ?></h3><p>📍 <?= htmlspecialchars($venue['address']) ?>, <?= htmlspecialchars($venue['city']) ?></p><p>🕐 Horaires d'ouverture :</p>
<ul class="schedule-list"><?php foreach ($schedule as $d): ?><li><span><?= $day_names[$d['day_of_week']] ?></span><span><?php if ($d['is_open']): ?><?= substr($d['open_time'], 0, 5) ?> – <?= substr($d['close_time'], 0, 5) ?><?php else: ?>Fermé<?php endif; ?></span></li><?php endforeach; ?></ul></div></aside></div>
<?php include __DIR__ . '/../../../includes/front/reservations/footer.php'; ?>
