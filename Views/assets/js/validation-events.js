function afficher(champ, message) {
    document.getElementById('erreur_' + champ).innerHTML = message;
    if (message != '') {
        return false;
    }
    return true;
}

function validerLieu() {
    var ok = true;
    var message;

    message = '';
    if (document.getElementById('nom').value.trim().length < 2) {
        message = 'Le nom doit contenir au moins 2 caractères.';
    }
    if (!afficher('nom', message)) { ok = false; }

    message = '';
    if (document.getElementById('adresse').value.trim().length < 3) {
        message = "L'adresse doit contenir au moins 3 caractères.";
    }
    if (!afficher('adresse', message)) { ok = false; }

    message = '';
    if (document.getElementById('ville').value.trim().length < 2) {
        message = 'La ville doit contenir au moins 2 caractères.';
    }
    if (!afficher('ville', message)) { ok = false; }

    message = '';
    var capacite = document.getElementById('capacite').value;
    if (isNaN(capacite) || capacite < 1) {
        message = 'La capacité doit être un nombre supérieur à 0.';
    }
    if (!afficher('capacite', message)) { ok = false; }

    message = '';
    var latitude = document.getElementById('latitude').value;
    var longitude = document.getElementById('longitude').value;
    if (latitude == '' || longitude == '' || isNaN(latitude) || isNaN(longitude)) {
        message = 'Cliquez sur la carte pour choisir la position du lieu.';
    } else if (latitude < 30.2 || latitude > 37.6 || longitude < 7.5 || longitude > 11.7) {
        message = 'Le lieu doit se trouver en Tunisie.';
    }
    if (!afficher('position', message)) { ok = false; }

    return ok;
}

function validerEvenement(verifierDate) {
    var ok = true;
    var message;

    message = '';
    if (document.getElementById('titre').value.trim().length < 3) {
        message = 'Le titre doit contenir au moins 3 caractères.';
    }
    if (!afficher('titre', message)) { ok = false; }

    message = '';
    var description = document.getElementById('description').value.trim();
    if (description.length > 0 && description.length < 10) {
        message = 'La description doit contenir au moins 10 caractères.';
    }
    if (!afficher('description', message)) { ok = false; }

    message = '';
    var date = document.getElementById('date_evenement').value;
    if (date == '') {
        message = 'La date est obligatoire.';
    } else if (verifierDate && new Date(date) <= new Date()) {
        message = 'La date doit être dans le futur.';
    }
    if (!afficher('date_evenement', message)) { ok = false; }

    message = '';
    if (document.getElementById('lieu_id').value == '') {
        message = 'Veuillez choisir un lieu.';
    }
    if (!afficher('lieu_id', message)) { ok = false; }

    message = '';
    var capacite = document.getElementById('capacite').value;
    if (isNaN(capacite) || capacite < 1) {
        message = 'La capacité doit être un nombre supérieur à 0.';
    }
    if (!afficher('capacite', message)) { ok = false; }

    message = '';
    var prix = document.getElementById('prix').value;
    if (prix == '' || isNaN(prix) || prix < 0) {
        message = 'Le prix doit être un nombre positif (0 = gratuit).';
    } else if (prix > 1000) {
        message = 'Le prix ne peut pas dépasser 1000 DT.';
    }
    if (!afficher('prix', message)) { ok = false; }

    return ok;
}

function validerInscription() {
    var ok = true;
    var message;

    message = '';
    if (document.getElementById('nom').value.trim().length < 3) {
        message = 'Le nom doit contenir au moins 3 caractères.';
    }
    if (!afficher('nom', message)) { ok = false; }

    message = '';
    var email = document.getElementById('email').value.trim();
    if (email.indexOf('@') == -1 || email.indexOf('.') == -1) {
        message = "L'adresse email est invalide.";
    }
    if (!afficher('email', message)) { ok = false; }

    return ok;
}
