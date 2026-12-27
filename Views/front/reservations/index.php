<?php
require __DIR__ . '/../../../includes/front/reservations/init.php';

$page_title = 'Explorer';
$categories = ['Tous', 'Sport', 'Restaurant', 'Loisir', 'Bien-être'];

// Read the search and category values from the URL.
$cat = isset($_GET['category']) ? trim($_GET['category']) : 'Tous';
$q = isset($_GET['q']) ? trim($_GET['q']) : '';

// Start with the query that displays active establishments.
$sql = "SELECT v.*, c.name AS category_name
        FROM venues v
        JOIN categories c ON c.id = v.category_id
        WHERE v.is_active = 1";
$args = [];

// Add a category condition when a valid category is selected.
$valid_category = (
    $cat === 'Tous' ||
    $cat === 'Sport' ||
    $cat === 'Restaurant' ||
    $cat === 'Loisir' ||
    $cat === 'Bien-être'
);

if ($cat !== 'Tous' && $valid_category) {
    $sql .= ' AND c.name = ?';
    $args[] = $cat;
}

// Search in the name, description and city.
if ($q !== '') {
    $sql .= ' AND (v.name LIKE ? OR v.description LIKE ? OR v.city LIKE ?)';
    $args[] = "%$q%";
    $args[] = "%$q%";
    $args[] = "%$q%";
}

// Featured establishments appear first, then sort by name.
$sql .= ' ORDER BY v.is_featured DESC, v.name';
$stmt = $pdo->prepare($sql);
$stmt->execute($args);
$venues = $stmt->fetchAll();

include __DIR__ . '/../../../includes/front/reservations/header.php';
?>
<section class="hero"><div class="hero-copy"><span class="eyebrow">VOTRE VILLE, VOS ACTIVITÉS</span><h1>Réservez votre<br><em>prochain moment.</em></h1><p>Sport, restaurants et activités locales — trouvez une place et réservez en quelques clics.</p></div><div class="hero-art"><div class="hero-orbit">✦</div><div class="hero-card"><span>VILLECONNECT</span><strong>Votre temps.<br>Votre choix.</strong><div class="hero-dots"><i></i><i></i><i></i></div></div></div></section>
<section class="search-section"><form class="search" method="get"><label class="searchbox"><span>⌕</span><input name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Un lieu, une activité, une ville..."></label><button class="btn" type="submit">Rechercher</button></form><div class="filters"><?php foreach ($categories as $c): ?><a class="chip <?= $cat === $c ? 'active' : '' ?>" href="?category=<?= urlencode($c) ?>&q=<?= urlencode($q) ?>"><?= htmlspecialchars($c) ?></a><?php endforeach; ?></div></section>
<section class="section-head"><div><span class="eyebrow">À DÉCOUVRIR</span><h2>Les adresses à réserver</h2></div><span class="muted"><?= count($venues) ?> établissement(s)</span></section>
<div class="cards"><?php foreach ($venues as $v): ?><article class="venue-card"><div class="venue-cover cover-<?= (int) $v['id'] % 5 ?>"><span class="cover-icon"><?= htmlspecialchars($v['icon']) ?></span><span class="tag"><?= htmlspecialchars($v['category_name']) ?></span><?php if ($v['is_featured']): ?><span class="featured">À la une</span><?php endif; ?></div><div class="venue-body"><div class="venue-meta"><span>📍 <?= htmlspecialchars($v['city']) ?></span><span><?= htmlspecialchars($v['price_label']) ?></span></div><h3><?= htmlspecialchars($v['name']) ?></h3><p><?= htmlspecialchars($v['description']) ?></p><div class="card-bottom"><span class="muted">Réservation en ligne</span><a class="btn btn-small" href="book.php?id=<?= (int) $v['id'] ?>">Réserver <span>↗</span></a></div></div></article><?php endforeach; ?></div>
<?php if (!$venues): ?><div class="empty">Aucun établissement trouvé. Essayez une autre recherche.</div><?php endif; ?>
<?php include __DIR__ . '/../../../includes/front/reservations/footer.php'; ?>
