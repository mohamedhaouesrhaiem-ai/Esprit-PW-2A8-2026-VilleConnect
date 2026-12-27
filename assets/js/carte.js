function creerCarte() {
    var carte = L.map('carte', { minZoom: 6, maxBounds: [[30.2, 7.5], [37.6, 11.7]] });
    carte.setView([34.0, 9.5], 6);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap', referrerPolicy: 'strict-origin-when-cross-origin' }).addTo(carte);
    return carte;
}

function afficherLieux(lieux) {
    var carte = creerCarte();
    for (var i = 0; i < lieux.length; i++) {
        var l = lieux[i];
        var texte = '<b>' + l.nom + '</b><br>' + l.adresse + ', ' + l.ville;
        texte = texte + '<br>' + l.nb_evenements + ' événement(s)';
        texte = texte + '<br><a href="events.php?lieu=' + l.id + '">Voir les événements</a>';
        L.marker([l.latitude, l.longitude]).addTo(carte).bindPopup(texte);
    }
}

var marqueur = null;

function choisirPosition() {
    var carte = creerCarte();
    var latitude = document.getElementById('latitude').value;
    var longitude = document.getElementById('longitude').value;
    if (latitude != '' && longitude != '') {
        marqueur = L.marker([latitude, longitude]).addTo(carte);
        carte.setView([latitude, longitude], 11);
    }
    carte.on('click', function (e) {
        document.getElementById('latitude').value = e.latlng.lat.toFixed(6);
        document.getElementById('longitude').value = e.latlng.lng.toFixed(6);
        if (marqueur == null) {
            marqueur = L.marker(e.latlng).addTo(carte);
        } else {
            marqueur.setLatLng(e.latlng);
        }
    });
}
