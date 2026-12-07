<?php

function mobiliteFlash($code) {
    $map = [
        'cree'         => ['success', 'Trajet publié.'],
        'modifie'      => ['success', 'Trajet modifié.'],
        'annule'       => ['success', 'Trajet annulé (les réservations associées sont annulées).'],
        'reserve'      => ['success', 'Réservation confirmée.'],
        'resa_modifiee' => ['success', 'Réservation modifiée.'],
        'resa_annulee' => ['success', 'Réservation annulée.'],
        'refuse'       => ['danger',  'Action non autorisée ou impossible.'],
        'resa_tardive' => ['danger', "Annulation impossible à moins de 2 heures du départ."],
    ];
    if (!isset($map[$code])) { return ''; }
    return "<div class='alert alert-{$map[$code][0]}'>" . htmlspecialchars($map[$code][1]) . "</div>";
}

function mobiliteUserSelect($users, $selected, $name = 'uid', $autoSubmit = false) {
    $html = "<select name='" . htmlspecialchars($name) . "' class='form-select'" . ($autoSubmit ? " onchange='this.form.submit()'" : "") . " required>";
    $html .= "<option value=''>-- Choisir --</option>";
    foreach ($users as $u) {
        $sel = ((int)$u['id'] === (int)$selected) ? ' selected' : '';
        $html .= "<option value='" . (int)$u['id'] . "'$sel>" . htmlspecialchars($u['nom']) . "</option>";
    }
    return $html . "</select>";
}
function mobiliteLieuSelect($selected, $name, $tous = false) {
    $html = "<select name='" . htmlspecialchars($name) . "' class='form-select'" . ($tous ? "" : " required") . ">";
    $html .= "<option value=''>" . ($tous ? ($name === 'depart' ? 'Tous les départs' : 'Toutes les arrivées') : '-- Choisir --') . "</option>";
    foreach (TrajetC::LIEUX as $l) {
        $sel = ($l === $selected) ? ' selected' : '';
        $html .= "<option value='" . htmlspecialchars($l) . "'$sel>" . htmlspecialchars($l) . "</option>";
    }
    return $html . "</select>";
}

function mobiliteDate($d) { return date('d/m/Y H:i', strtotime($d)); }

// shows a venir,complet,terminé,annulé
function mobiliteStatut($t) {
    if ($t['statut'] == 'annule') {
        return array('Annulé', 'bg-secondary');
    }
    if (strtotime($t['date_depart']) <= time()) {
        return array('Terminé', 'bg-dark');
    }
    if ((int) $t['places_restantes'] <= 0) {
        return array('Complet', 'bg-warning text-dark');
    }
    return array('À venir', 'bg-success');
}


function mobiliteCarte($depart, $arrivee) {
    $d=urlencode($depart . ', Tunisie');
    $a=urlencode($arrivee . ', Tunisie');
    $src='https://maps.google.com/maps?saddr=' . $d . '&daddr=' . $a . '&output=embed';
    $lien='https://www.google.com/maps/dir/?api=1&origin=' . $d . '&destination=' . $a;

    $html  = "<div class='mb-4'>";
    $html .= "<div class='ratio ratio-16x9 rounded overflow-hidden border'>";
    $html .= "<iframe src='" . htmlspecialchars($src) . "' title='Itinéraire' loading='lazy' style='border:0;'></iframe>";
    $html .= "</div>";
    $html .= "<p class='text-center mt-2 mb-0'><a href='" . htmlspecialchars($lien) . "' target='_blank' rel='noopener'>Ouvrir dans Google Maps</a></p>";
    $html .= "</div>";
    return $html;
}
?>
