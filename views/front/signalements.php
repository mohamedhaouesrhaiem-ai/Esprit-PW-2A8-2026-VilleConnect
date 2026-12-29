<?php
require_once __DIR__ . '/../../includes/front/session.php';
require_once __DIR__ . '/../../controllers/SignalementC.php';

$controller = new SignalementC();
extract($controller->front($utilisateurConnecte));

$pageTitle = 'Signalements urbains | VilleConnect';
$currentPage = 'signalements';
$h = function ($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); };

$prioClass = function ($p) {
    if ($p === 'Urgente') return 'sig-prio-urgente';
    if ($p === 'Faible') return 'sig-prio-faible';
    return 'sig-prio-normale';
};

$catIcon = function ($nom) {
    $n = mb_strtolower((string) $nom, 'UTF-8');
    if (strpos($n, 'éclair') !== false || strpos($n, 'eclair') !== false) return 'fa-lightbulb';
    if (strpos($n, 'voirie') !== false) return 'fa-road';
    if (strpos($n, 'propret') !== false) return 'fa-trash-alt';
    if (strpos($n, 'espace') !== false || strpos($n, 'vert') !== false) return 'fa-tree';
    return 'fa-tag';
};

$buildQuery = function (array $overrides = []) use ($mine, $filters, $sort, $page) {
    $params = [];
    if ($mine) $params['mine'] = '1';
    if (!empty($filters['q'])) $params['q'] = $filters['q'];
    if (!empty($filters['categorie_id'])) $params['categorie'] = (int) $filters['categorie_id'];
    if (!empty($filters['statut_id'])) $params['statut'] = (int) $filters['statut_id'];
    if (!empty($filters['priorite'])) $params['priorite'] = $filters['priorite'];
    if ($sort !== 'recent') $params['sort'] = $sort;
    $params['page'] = $page;
    foreach ($overrides as $k => $v) {
        if ($v === null || $v === '' || $v === 0) {
            unset($params[$k]);
        } else {
            $params[$k] = $v;
        }
    }
    $qs = http_build_query($params);
    return 'signalements.php' . ($qs !== '' ? '?' . $qs : '');
};
$currentReturnUrl = $buildQuery();
$quotaPct = $maxPerDay > 0 ? min(100, round(($todayCount / $maxPerDay) * 100)) : 0;
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <?php require_once __DIR__ . '/../../includes/front/head.php'; ?>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&family=Open+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <link href="../../assets/css/signalements.css" rel="stylesheet">
</head>

<body>
    <?php require_once __DIR__ . '/../../includes/front/spinner.php'; ?>
    <?php require_once __DIR__ . '/../../includes/front/navbar.php'; ?>

    <!-- Hero Smart City -->
    <section class="sig-hero">
        <div class="container">
            <div class="row align-items-center g-4">
                <div class="col-lg-7">
                    <div class="sig-hero-pill mb-3">
                        <span class="sig-hero-dot"></span>
                        <span>VilleConnect &bull; Smart City &amp; ODD 11</span>
                    </div>
                    <h1 class="display-5 mb-3">Signalements urbains</h1>
                    <p class="sig-hero-sub mb-4">
                        Participez à l'amélioration de votre ville : signalez un incident en quelques secondes, localisez-le sur la carte et suivez son traitement en temps réel.
                    </p>
                    <div class="d-flex flex-wrap gap-2 sig-hero-cta">
                        <a href="#form-signalement" class="btn sig-btn-emerald">
                            <i class="fa fa-plus-circle me-2"></i>Signaler un problème
                        </a>
                        <button type="button" class="btn btn-outline-light" data-bs-toggle="collapse" data-bs-target="#publicMapCollapse"
                                onclick="document.getElementById('liste-signalements').scrollIntoView({behavior:'smooth'});">
                            <i class="fa fa-map-marked-alt me-2"></i>Carte de la ville (<?= count($mapPoints) ?>)
                        </button>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="sig-hero-kpi">
                                <div class="sig-hero-kpi-val"><?= (int) ($heroStats['total'] ?? 0) ?></div>
                                <div class="sig-hero-kpi-lbl"><i class="fa fa-bullhorn me-1"></i>Signalements</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="sig-hero-kpi">
                                <div class="sig-hero-kpi-val" style="color:#F39C12;"><?= (int) ($heroStats['en_cours'] ?? 0) ?></div>
                                <div class="sig-hero-kpi-lbl"><i class="fa fa-tools me-1"></i>En cours</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="sig-hero-kpi">
                                <div class="sig-hero-kpi-val" style="color:#2ECC71;"><?= (int) ($heroStats['resolus'] ?? 0) ?></div>
                                <div class="sig-hero-kpi-lbl"><i class="fa fa-check-circle me-1"></i>Résolus</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="sig-hero-kpi">
                                <div class="sig-hero-kpi-val"><?= (int) ($heroStats['soutiens'] ?? 0) ?></div>
                                <div class="sig-hero-kpi-lbl"><i class="fa fa-thumbs-up me-1"></i>Soutiens citoyens</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="sig-page py-5">
        <div class="container">

            <!-- Barre citoyen : quota journalier + cloche notifications -->
            <?php if ($utilisateurConnecte !== null): ?>
                <div class="sig-toolbar d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
                    <div class="d-flex align-items-center gap-3 flex-wrap">
                        <span class="small text-muted">
                            <i class="fa fa-shield-alt text-primary me-1"></i>
                            Quota du jour : <strong><?= (int) $todayCount ?> / <?= (int) $maxPerDay ?></strong>
                        </span>
                        <div class="sig-quota-bar" title="Anti-spam : maximum <?= (int) $maxPerDay ?> par jour">
                            <div class="sig-quota-fill" style="width: <?= (int) $quotaPct ?>%;"></div>
                        </div>
                    </div>
                    <div class="dropdown">
                        <button class="btn btn-outline-primary btn-sm sig-notif-btn dropdown-toggle" type="button" id="notifDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fa fa-bell me-1"></i> Notifications
                            <?php if ($unreadNotifs > 0): ?>
                                <span class="sig-notif-count"><?= (int) $unreadNotifs ?></span>
                            <?php endif; ?>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end p-3 shadow sig-notif-panel" style="min-width: 330px;" aria-labelledby="notifDropdown">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <strong class="small">Mes notifications</strong>
                                <?php if ($unreadNotifs > 0): ?>
                                    <form method="POST" action="signalements.php">
                                        <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
                                        <input type="hidden" name="action" value="mark_notifications_read">
                                        <input type="hidden" name="return_to" value="<?= $h($currentReturnUrl) ?>">
                                        <button type="submit" class="btn btn-link btn-sm p-0 text-decoration-none">Tout marquer comme lu</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                            <?php if (empty($notifications)): ?>
                                <div class="text-muted small py-2">Aucune notification pour le moment.</div>
                            <?php else: ?>
                                <?php foreach ($notifications as $n): ?>
                                    <div class="border-top py-2 small <?= (int) $n['est_lu'] === 0 ? 'fw-bold' : 'text-muted' ?>">
                                        <div><?= $h($n['message']) ?></div>
                                        <div class="text-muted" style="font-size: .72rem;">
                                            <?= $h(date('d/m/Y H:i', strtotime($n['date_creation']))) ?>
                                            <?php if ((int) $n['est_lu'] === 0): ?>
                                                <span class="badge bg-danger ms-1">Nouveau</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($flash)): ?>
                <div class="alert alert-<?= $h($flash['type']) ?> alert-dismissible fade show rounded-3 shadow-sm" role="alert">
                    <?= $h($flash['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                </div>
            <?php endif; ?>

            <div class="row g-4">
                <!-- Colonne gauche : Formulaire -->
                <div class="col-lg-5">
                    <div class="sig-card sig-form-card p-4" id="form-signalement">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="sig-form-icon"><i class="fa fa-bullhorn"></i></div>
                            <div>
                                <h4 class="mb-0">Nouveau signalement</h4>
                                <small class="text-muted">Décrivez l'incident avec précision</small>
                            </div>
                        </div>

                        <?php if ($utilisateurConnecte == null): ?>
                            <div class="alert alert-light border rounded-3 mb-0">
                                <i class="fa fa-user-lock text-primary me-1"></i>
                                Vous devez être connecté pour envoyer un signalement.<br>
                                <a href="<?= $h($urlUtilisateurs) ?>?page=signin" class="btn btn-primary btn-sm mt-3">Se connecter</a>
                            </div>
                        <?php else: ?>
                            <?php if (isset($errors['general'])): ?>
                                <div class="alert alert-danger"><?= $h($errors['general']) ?></div>
                            <?php endif; ?>

                            <form id="sig-create-form" method="POST" action="signalements.php" enctype="multipart/form-data" novalidate>
                                <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
                                <input type="hidden" name="action" value="create">
                                <input type="hidden" id="sig_lat" name="latitude" value="<?= $h($old['latitude']) ?>">
                                <input type="hidden" id="sig_lng" name="longitude" value="<?= $h($old['longitude']) ?>">

                                <div class="sig-section-title">1. Informations générales</div>

                                <div class="mb-3">
                                    <label for="titre" class="form-label fw-semibold small">Titre du problème</label>
                                    <input type="text" id="titre" name="titre" maxlength="255"
                                           class="form-control <?= isset($errors['titre']) ? 'is-invalid' : '' ?>"
                                           value="<?= $h($old['titre']) ?>" placeholder="Ex : Lampadaire cassé rue de la Liberté">
                                    <?php if (isset($errors['titre'])): ?>
                                        <div class="invalid-feedback"><?= $h($errors['titre']) ?></div>
                                    <?php endif; ?>
                                    <div id="sig-suggest-hint" class="sig-suggest-box"></div>
                                </div>

                                <div class="mb-3">
                                    <label for="categorie_id" class="form-label fw-semibold small">Catégorie</label>
                                    <select id="categorie_id" name="categorie_id"
                                            class="form-select <?= isset($errors['categorie_id']) ? 'is-invalid' : '' ?>">
                                        <option value="">-- Choisir une catégorie --</option>
                                        <?php foreach ($categories as $c): ?>
                                            <option value="<?= $h($c['id']) ?>" <?= (string) $old['categorie_id'] === (string) $c['id'] ? 'selected' : '' ?>>
                                                <?= $h($c['nom']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if (isset($errors['categorie_id'])): ?>
                                        <div class="invalid-feedback"><?= $h($errors['categorie_id']) ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="mb-3">
                                    <label for="priorite" class="form-label fw-semibold small">Niveau d'urgence</label>
                                    <div id="prio-pills" class="sig-prio-pills mb-1">
                                        <button type="button" class="sig-prio-pill-btn" data-val="Faible">Faible</button>
                                        <button type="button" class="sig-prio-pill-btn" data-val="Normale">Normale</button>
                                        <button type="button" class="sig-prio-pill-btn" data-val="Urgente">Urgente</button>
                                    </div>
                                    <select id="priorite" name="priorite"
                                            class="form-select d-none <?= isset($errors['priorite']) ? 'is-invalid' : '' ?>">
                                        <?php foreach ($priorities as $p): ?>
                                            <option value="<?= $h($p) ?>" <?= $old['priorite'] === $p ? 'selected' : '' ?>><?= $h($p) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if (isset($errors['priorite'])): ?>
                                        <div class="invalid-feedback d-block"><?= $h($errors['priorite']) ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="mb-3">
                                    <label for="description" class="form-label fw-semibold small">Description</label>
                                    <textarea id="description" name="description" rows="3"
                                              class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>"
                                              placeholder="Décrivez le problème (au moins 10 caractères)"><?= $h($old['description']) ?></textarea>
                                    <?php if (isset($errors['description'])): ?>
                                        <div class="invalid-feedback"><?= $h($errors['description']) ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="sig-section-title">2. Localisation &amp; Photo</div>

                                <div class="mb-3">
                                    <label for="adresse" class="form-label fw-semibold small">Adresse</label>
                                    <input type="text" id="adresse" name="adresse" maxlength="255"
                                           class="form-control <?= isset($errors['adresse']) ? 'is-invalid' : '' ?>"
                                           value="<?= $h($old['adresse']) ?>" placeholder="Ex : Rue de la Liberté, Tunis">
                                    <?php if (isset($errors['adresse'])): ?>
                                        <div class="invalid-feedback"><?= $h($errors['adresse']) ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="mb-3">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label class="form-label fw-semibold small mb-0">Carte interactive</label>
                                        <div class="d-flex gap-1">
                                            <button type="button" id="btn-geo" class="btn btn-outline-primary btn-sm py-0 px-2">
                                                <i class="fa fa-crosshairs me-1"></i>Ma position
                                            </button>
                                            <button type="button" id="btn-clear-geo" class="btn btn-outline-secondary btn-sm py-0 px-2">Effacer</button>
                                        </div>
                                    </div>
                                    <div id="sig-map-picker" class="sig-map-picker"></div>
                                    <small id="sig-coords-label" class="text-muted d-block mt-1">
                                        Cliquez sur la carte pour placer un repère (optionnel).
                                    </small>
                                    <?php if (isset($errors['coords'])): ?>
                                        <div class="text-danger small mt-1"><?= $h($errors['coords']) ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="mb-4">
                                    <label for="photo" class="form-label fw-semibold small">Photo justificative (JPG/PNG, max 2 Mo)</label>
                                    <div class="sig-upload-zone">
                                        <input type="file" id="photo" name="photo" accept="image/jpeg,image/png"
                                               class="form-control form-control-sm <?= isset($errors['photo']) ? 'is-invalid' : '' ?>">
                                        <?php if (isset($errors['photo'])): ?>
                                            <div class="invalid-feedback"><?= $h($errors['photo']) ?></div>
                                        <?php endif; ?>
                                        <div id="photo-client-error" class="text-danger small mt-1" style="display:none;"></div>
                                        <div id="photo-preview-wrap" class="mt-2" style="display:none;">
                                            <img id="photo-preview-img" src="" alt="Aperçu" class="sig-photo-thumb" style="max-height:140px;">
                                        </div>
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-primary w-100 py-3 fw-bold">
                                    <i class="fa fa-paper-plane me-2"></i>Envoyer le signalement
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Colonne droite : Liste, filtres, carte publique et pagination -->
                <div class="col-lg-7" id="liste-signalements">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                        <ul class="nav nav-pills sig-tabs">
                            <li class="nav-item">
                                <a class="nav-link <?= !$mine ? 'active' : '' ?>" href="signalements.php">Tous les signalements</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?= $mine ? 'active' : '' ?>" href="signalements.php?mine=1">Mes signalements</a>
                            </li>
                        </ul>
                        <button class="btn btn-outline-primary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#publicMapCollapse">
                            <i class="fa fa-map-marked-alt me-1"></i> Carte (<?= count($mapPoints) ?>)
                        </button>
                    </div>

                    <!-- Carte publique collapsible -->
                    <div class="collapse mb-4" id="publicMapCollapse">
                        <div class="sig-card p-3">
                            <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                                <strong class="small"><i class="fa fa-globe-africa me-1 text-primary"></i>Carte interactive OpenStreetMap</strong>
                                <div class="d-flex gap-1">
                                    <span class="sig-badge sig-st-1">En attente</span>
                                    <span class="sig-badge sig-st-2">En cours</span>
                                    <span class="sig-badge sig-st-3">Résolu</span>
                                </div>
                            </div>
                            <div id="sig-public-map" class="sig-map-viewer"></div>
                        </div>
                    </div>

                    <!-- Filtres et tri -->
                    <form method="GET" action="signalements.php" class="sig-filter-box mb-4">
                        <?php if ($mine): ?>
                            <input type="hidden" name="mine" value="1">
                        <?php endif; ?>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <input type="text" name="q" class="form-control form-control-sm" placeholder="Rechercher..." value="<?= $h($filters['q']) ?>">
                            </div>
                            <div class="col-md-3">
                                <select name="categorie" class="form-select form-select-sm">
                                    <option value="0">Catégorie</option>
                                    <?php foreach ($categories as $c): ?>
                                        <option value="<?= $h($c['id']) ?>" <?= (int) $filters['categorie_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= $h($c['nom']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <select name="statut" class="form-select form-select-sm">
                                    <option value="0">Statut</option>
                                    <?php foreach ($statuts as $st): ?>
                                        <option value="<?= $h($st['id']) ?>" <?= (int) $filters['statut_id'] === (int) $st['id'] ? 'selected' : '' ?>><?= $h($st['nom']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select name="sort" class="form-select form-select-sm">
                                    <option value="recent" <?= $sort === 'recent' ? 'selected' : '' ?>>Plus récents</option>
                                    <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Plus soutenus</option>
                                    <option value="priorite" <?= $sort === 'priorite' ? 'selected' : '' ?>>Par priorité</option>
                                    <option value="categorie" <?= $sort === 'categorie' ? 'selected' : '' ?>>Par catégorie</option>
                                </select>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top">
                            <small class="text-muted"><strong><?= (int) $totalItems ?></strong> signalement(s) trouvé(s)</small>
                            <div class="d-flex gap-2">
                                <a href="<?= $mine ? 'signalements.php?mine=1' : 'signalements.php' ?>" class="btn btn-outline-secondary btn-sm">Réinitialiser</a>
                                <button type="submit" class="btn btn-primary btn-sm px-3">Filtrer</button>
                            </div>
                        </div>
                    </form>

                    <?php if ($needLogin): ?>
                        <div class="sig-card p-4 text-center">
                            <p class="mb-3 text-muted">Connectez-vous pour consulter vos signalements personnels.</p>
                            <a href="<?= $h($urlUtilisateurs) ?>?page=signin" class="btn btn-primary btn-sm">Se connecter</a>
                        </div>
                    <?php elseif (empty($signalements)): ?>
                        <div class="sig-card p-4 text-center text-muted">
                            <i class="fa fa-inbox fa-2x mb-2 d-block"></i>
                            <?= $mine ? "Vous n'avez pas encore envoyé de signalement." : 'Aucun signalement trouvé pour ces critères.' ?>
                        </div>
                    <?php endif; ?>

                    <?php foreach ($signalements as $s):
                        $isOwner = $utilisateurConnecte !== null && (int) $s['utilisateur_id'] === (int) $utilisateurConnecte['id'];
                        $canEditDelete = $isOwner && ((int) $s['statut_id'] === (int) $enAttenteId);
                        $statutId = (int) $s['statut_id'];
                        $historique = $s['historique'] ?? [];
                    ?>
                        <article class="sig-report-card status-<?= $statutId ?> p-4 mb-3">
                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                                <div>
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <span class="text-muted small fw-bold">#<?= (int) $s['id'] ?></span>
                                        <h5 class="mb-0"><?= $h($s['titre']) ?></h5>
                                    </div>
                                    <div class="d-flex flex-wrap gap-1 mt-2">
                                        <span class="sig-badge sig-cat">
                                            <i class="fa <?= $h($catIcon($s['categorie_nom'])) ?>"></i>
                                            <?= $h($s['categorie_nom']) ?>
                                        </span>
                                        <span class="sig-badge <?= $prioClass($s['priorite'] ?? 'Normale') ?>">
                                            <i class="fa fa-flag"></i> <?= $h($s['priorite'] ?? 'Normale') ?>
                                        </span>
                                    </div>
                                </div>
                                <span class="sig-badge sig-st-<?= $statutId ?>"><?= $h($s['statut_nom']) ?></span>
                            </div>

                            <?php if (!empty($s['photo'])): ?>
                                <div class="sig-photo-wrap my-3">
                                    <img src="../../uploads/signalements/<?= $h($s['photo']) ?>"
                                         alt="Photo du signalement"
                                         class="sig-photo-thumb"
                                         data-bs-toggle="modal"
                                         data-bs-target="#photoModal"
                                         onclick="document.getElementById('photoModalImg').src=this.src;">
                                </div>
                            <?php endif; ?>

                            <p class="mb-2 mt-2"><?= nl2br($h($s['description'])) ?></p>

                            <div class="small text-muted d-flex flex-wrap gap-3 mb-2">
                                <?php if (!empty($s['adresse'])): ?>
                                    <span><i class="fa fa-map-marker-alt text-danger me-1"></i><?= $h($s['adresse']) ?></span>
                                <?php endif; ?>
                                <span><i class="fa fa-calendar-alt me-1"></i><?= $h(date('d/m/Y H:i', strtotime($s['date_signalement']))) ?></span>
                                <?php if (!empty($s['auteur'])): ?>
                                    <span><i class="fa fa-user me-1"></i><?= $h($s['auteur']) ?></span>
                                <?php endif; ?>
                            </div>

                            <!-- Stepper Timeline -->
                            <div class="sig-timeline">
                                <div class="sig-step <?= $statutId >= 1 ? 'done' : '' ?>">
                                    <div class="sig-step-dot"><i class="fa fa-check"></i></div>
                                    <div>Reçu</div>
                                </div>
                                <div class="sig-step <?= $statutId > 2 ? 'done' : ($statutId === 2 ? 'active' : '') ?>">
                                    <div class="sig-step-dot"><i class="fa fa-tools"></i></div>
                                    <div>En cours</div>
                                </div>
                                <div class="sig-step <?= $statutId === 3 ? 'done' : '' ?>">
                                    <div class="sig-step-dot"><i class="fa fa-flag-checkered"></i></div>
                                    <div>Résolu</div>
                                </div>
                            </div>

                            <?php if (!empty($historique)): ?>
                                <div class="mt-2">
                                    <a class="small text-decoration-none fw-semibold" data-bs-toggle="collapse" href="#hist-<?= (int) $s['id'] ?>" role="button">
                                        <i class="fa fa-history me-1"></i>Historique détaillé (<?= count($historique) ?>)
                                    </a>
                                    <div class="collapse mt-2" id="hist-<?= (int) $s['id'] ?>">
                                        <ul class="list-unstyled small bg-light rounded-3 p-2 mb-0 border">
                                            <?php foreach ($historique as $hRow): ?>
                                                <li class="mb-1">
                                                    <strong><?= $h(date('d/m/Y H:i', strtotime($hRow['date_changement']))) ?></strong> :
                                                    <?= $hRow['ancien_statut_nom'] ? $h($hRow['ancien_statut_nom']) . ' &rarr; ' : '' ?>
                                                    <strong><?= $h($hRow['nouveau_statut_nom']) ?></strong>
                                                    <?php if (!empty($hRow['commentaire'])): ?>
                                                        <span class="text-muted">(<?= $h($hRow['commentaire']) ?>)</span>
                                                    <?php endif; ?>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- Réponse de la municipalité -->
                            <?php if (!empty($s['reponse_admin'])): ?>
                                <div class="sig-admin-reply">
                                    <div class="fw-bold text-success mb-1">
                                        <i class="fa fa-landmark me-1"></i>Réponse de la municipalité
                                        <?php if (!empty($s['date_reponse'])): ?>
                                            <span class="fw-normal text-muted small"> &middot; <?= $h(date('d/m/Y', strtotime($s['date_reponse']))) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div><?= nl2br($h($s['reponse_admin'])) ?></div>
                                </div>
                            <?php endif; ?>

                            <!-- Actions -->
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3 pt-3 border-top">
                                <?php if ($utilisateurConnecte !== null): ?>
                                    <form method="POST" action="signalements.php" class="m-0">
                                        <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
                                        <input type="hidden" name="action" value="toggle_soutien">
                                        <input type="hidden" name="signalement_id" value="<?= (int) $s['id'] ?>">
                                        <input type="hidden" name="return_to" value="<?= $h($currentReturnUrl) ?>">
                                        <button type="submit" class="sig-soutien-btn <?= (int) ($s['deja_soutenu'] ?? 0) > 0 ? 'active' : '' ?>">
                                            <i class="fa fa-thumbs-up"></i>
                                            <span>Moi aussi</span>
                                            <span class="badge bg-light text-dark rounded-pill"><?= (int) ($s['nb_soutiens'] ?? 0) ?></span>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <a href="<?= $h($urlUtilisateurs) ?>?page=signin" class="sig-soutien-btn text-decoration-none">
                                        <i class="fa fa-thumbs-up"></i>
                                        <span>Moi aussi</span>
                                        <span class="badge bg-light text-dark rounded-pill"><?= (int) ($s['nb_soutiens'] ?? 0) ?></span>
                                    </a>
                                <?php endif; ?>

                                <?php if ($canEditDelete): ?>
                                    <div class="d-flex gap-2">
                                        <a href="modifier_signalement.php?id=<?= (int) $s['id'] ?>" class="btn btn-outline-primary btn-sm">
                                            <i class="fa fa-edit me-1"></i>Modifier
                                        </a>
                                        <form method="POST" action="signalements.php" class="m-0" onsubmit="return confirm('Supprimer ce signalement ?');">
                                            <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
                                            <input type="hidden" name="action" value="delete_own">
                                            <input type="hidden" name="signalement_id" value="<?= (int) $s['id'] ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                                <i class="fa fa-trash me-1"></i>Supprimer
                                            </button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>

                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                        <nav aria-label="Pagination des signalements" class="mt-4">
                            <ul class="pagination justify-content-center">
                                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                    <a class="page-link" href="<?= $h($buildQuery(['page' => max(1, $page - 1)])) ?>">Précédent</a>
                                </li>
                                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                        <a class="page-link" href="<?= $h($buildQuery(['page' => $i])) ?>"><?= $i ?></a>
                                    </li>
                                <?php endfor; ?>
                                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                    <a class="page-link" href="<?= $h($buildQuery(['page' => min($totalPages, $page + 1)])) ?>">Suivant</a>
                                </li>
                            </ul>
                        </nav>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal photo -->
    <div class="modal fade" id="photoModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content rounded-3 overflow-hidden">
                <div class="modal-body p-2 text-center bg-dark">
                    <img id="photoModalImg" src="" alt="Photo agrandie" class="img-fluid rounded">
                </div>
            </div>
        </div>
    </div>

    <?php require_once __DIR__ . '/../../includes/front/footer.php'; ?>

    <?php
    $mapPointsJson = json_encode($mapPoints, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
    $extraScripts = <<<HTML
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script src="../../assets/js/signalements.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    SigModule.initCategorySuggester('titre', 'description', 'categorie_id', 'sig-suggest-hint');
    SigModule.initPhotoPreview('photo', 'photo-preview-wrap', 'photo-preview-img', 'photo-client-error');
    SigModule.initLeafletPicker('sig-map-picker', 'sig_lat', 'sig_lng', 'sig-coords-label', 'btn-geo', 'btn-clear-geo');
    SigModule.initPriorityPills('priorite', 'prio-pills');
    SigModule.initSignalementFormValidation('#sig-create-form');

    var publicMapInstance = null;
    var mapPoints = $mapPointsJson;
    var collapseEl = document.getElementById('publicMapCollapse');
    if (collapseEl) {
        collapseEl.addEventListener('shown.bs.collapse', function () {
            if (!publicMapInstance) {
                publicMapInstance = SigModule.initLeafletViewer('sig-public-map', mapPoints);
            } else {
                publicMapInstance.invalidateSize();
            }
        });
    }
});
</script>
HTML;
    ?>
    <?php require_once __DIR__ . '/../../includes/front/scripts.php'; ?>
