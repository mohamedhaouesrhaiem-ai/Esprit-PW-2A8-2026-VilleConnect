// Module Trajets : estimation, QR code de la carte d'embarquement et scan par le conducteur.

// 1. Proposer un trajet : distance et prix conseillé, calculés en PHP par estimation.php
var estimation = document.getElementById('estimation');
if (estimation) {
    var formTrajet = document.getElementById('formTrajet');
    var prixConseille = '';

    function estimer() {
        var depart = formTrajet.elements['depart'].value;
        var arrivee = formTrajet.elements['arrivee'].value;
        if (depart == '' || arrivee == '' || depart == arrivee) { estimation.hidden = true; return; }

        fetch('estimation.php?depart=' + encodeURIComponent(depart) + '&arrivee=' + encodeURIComponent(arrivee))
            .then(function (r) { return r.json(); })
            .then(function (e) {
                // Le choix a changé pendant l'attente : cette réponse ne sert plus.
                if (formTrajet.elements['depart'].value != depart || formTrajet.elements['arrivee'].value != arrivee) return;
                prixConseille = e.prix;
                estimation.querySelector('[data-e=km]').textContent = e.km + ' km';
                estimation.querySelector('[data-e=duree]').textContent = e.duree;
                estimation.querySelector('[data-e=co2]').textContent = e.co2 + ' kg';
                estimation.querySelector('[data-e=prix]').textContent = e.prix + ' DT';
                estimation.hidden = e.km == 0;
            })
            .catch(function () { estimation.hidden = true; });
    }
    formTrajet.elements['depart'].addEventListener('change', estimer);
    formTrajet.elements['arrivee'].addEventListener('change', estimer);
    estimation.querySelector('button').addEventListener('click', function () {
        formTrajet.elements['prix'].value = prixConseille;
        formTrajet.elements['prix'].dispatchEvent(new Event('change'));
    });
    estimer();
}

// 2. Carte d'embarquement : dessine le QR code, puis attend la validation du conducteur
var carte = document.getElementById('carte');
if (carte) {
    var zone = carte.querySelector('.tr-qr');
    var qr = qrcode(0, 'M'); // 0 : la taille est choisie toute seule
    qr.addData(zone.getAttribute('data-qr'));
    qr.make();
    zone.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 8, scalable: true });

    var attente = setInterval(function () {
        if (carte.getAttribute('data-valide') == '1') { clearInterval(attente); return; }
        fetch('carte_embarquement.php?etat=1&id=' + carte.getAttribute('data-id'))
            .then(function (r) { return r.json(); })
            .then(function (e) { if (e.valide) carte.setAttribute('data-valide', '1'); })
            .catch(function () {});
    }, 4000);
}

// 3. Conducteur : lit le QR code avec la caméra ou dans une photo, puis envoie le formulaire
var formCode = document.getElementById('formCode');
if (formCode) {
    var video = document.getElementById('camera');
    var bouton = document.getElementById('scanner');
    var message = document.getElementById('messageScan');
    var toile = document.createElement('canvas');
    var dessin = toile.getContext('2d', { willReadFrequently: true });
    var flux = null;

    function dire(fr) { message.textContent = fr; }

    // Cherche un QR code VilleConnect dans une image ; renvoie true s'il est trouvé
    function lire(image, largeur, hauteur) {
        var taille = Math.min(1, 900 / Math.max(largeur, hauteur));
        toile.width = Math.round(largeur * taille);
        toile.height = Math.round(hauteur * taille);
        dessin.drawImage(image, 0, 0, toile.width, toile.height);
        var pixels = dessin.getImageData(0, 0, toile.width, toile.height);
        var resultat = jsQR(pixels.data, pixels.width, pixels.height);
        var code = resultat && resultat.data.match(/^VC-([A-Z0-9]{6})$/);
        if (!code) return false;
        arreter();
        formCode.elements['code'].value = code[1];
        formCode.submit();
        return true;
    }
    function arreter() {
        if (flux) flux.getTracks().forEach(function (piste) { piste.stop(); });
        flux = null;
        video.hidden = true;
    }
    function chercher() {
        if (!flux) return;
        if (video.readyState >= 2 && lire(video, video.videoWidth, video.videoHeight)) return;
        setTimeout(chercher, 200); // 5 essais par seconde
    }
    bouton.addEventListener('click', function () {
        if (flux) { arreter(); dire(''); return; }
        // La caméra n'existe que sur localhost ou en HTTPS
        if (!navigator.mediaDevices) { dire('Caméra indisponible : tapez le code ou choisissez une photo.'); return; }
        navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } }).then(function (f) {
            flux = f;
            video.srcObject = f;
            video.hidden = false;
            video.play();
            dire('Placez le QR code devant la caméra.');
            chercher();
        }).catch(function () { dire('Caméra indisponible : tapez le code ou choisissez une photo.'); });
    });
    document.getElementById('photoQr').addEventListener('change', function () {
        if (!this.files[0]) return;
        var image = new Image();
        image.onload = function () {
            if (!lire(image, image.naturalWidth, image.naturalHeight)) dire('Aucun QR code VilleConnect dans cette photo.');
            URL.revokeObjectURL(image.src);
        };
        image.onerror = function () { dire('Aucun QR code VilleConnect dans cette photo.'); };
        image.src = URL.createObjectURL(this.files[0]);
    });
}

// 4. Avis : il faut choisir une étoile
var formAvis = document.getElementById('formAvis');
if (formAvis) {
    formAvis.addEventListener('change', function () {
        var erreur = formAvis.querySelector('.tr-erreur');
        if (erreur) erreur.remove();
    });
    formAvis.addEventListener('submit', function (e) {
        var ancien = formAvis.querySelector('.tr-erreur');
        if (ancien) ancien.remove();
        if (!formAvis.querySelector('[name=note]:checked')) {
            e.preventDefault();
            var p = document.createElement('p');
            p.className = 'tr-erreur';
            p.setAttribute('role', 'alert');
            p.textContent = 'Choisissez une note de 1 à 5 étoiles.';
            formAvis.querySelector('.tr-choix').appendChild(p);
        }
    });
}
