
function trajetAfficherErreur(champ, message) {
    trajetEffacerErreur(champ);
    champ.classList.add('is-invalid');
    var div = document.createElement('div');
    div.className = 'invalid-feedback';
    div.textContent = message;
    champ.parentNode.appendChild(div);
}
function trajetEffacerErreur(champ) {
    champ.classList.remove('is-invalid');
    var ancien = champ.parentNode.querySelector('.invalid-feedback');
    if (ancien) {
        ancien.remove();
    }
}
function trajetEstEntier(valeur) {
    return /^[0-9]+$/.test(valeur);
}

function trajetVerifierChamp(form, nom, regle) {
    var champ = form.elements[nom];
    if (!champ) {
        return true;            // ce champ n'existe pas dans ce formulaire : on l'ignore
    }
    var message = regle(champ.value.trim(), form);
    if (message !== '') {
        trajetAfficherErreur(champ, message);
        return false;
    }
    trajetEffacerErreur(champ);
    return true;
}




function regleConducteur(v) {
    if (v === '') {
        return "Veuillez choisir un conducteur.";
    }
    return '';
}

function regleDepart(v) {
    if (v === '') {
        return "Veuillez choisir un lieu de départ.";
    }
    return '';
}

function regleArrivee(v, form) {
    if (v === '') {
        return "Veuillez choisir un lieu d'arrivée.";
    }
    if (v === form.elements['depart'].value) {
        return "Le départ et l'arrivée doivent être différents.";
    }
    return '';
}

function regleDate(v, form) {
    if (v === '') {
        return "La date de départ est obligatoire.";
    }
    var date = new Date(v);
    if (isNaN(date.getTime())) {
        return "Date de départ invalide.";
    }

    var dateInitiale = form.getAttribute('data-date-initiale');
    if (date <= new Date() && v !== dateInitiale) {
        return "La date de départ doit être dans le futur.";
    }
    return '';
}

function reglePlaces(v, form) {
    if (!trajetEstEntier(v) || v < 1 || v > 8) {
        return "Le nombre de places doit être compris entre 1 et 8.";
    }

    var reservees = form.getAttribute('data-reservees');
    if (reservees !== null && Number(v) < Number(reservees)) {
        return "Impossible de descendre sous " + reservees + " place(s) : elles sont déjà réservées.";
    }
    return '';
}

function reglePrix(v) {
    if (v === '') {
        return "Le prix est obligatoire.";
    }

    if (!/^[0-9]+([.,][0-9]{1,2})?$/.test(v)) {
        return "Le prix doit être un nombre (exemple : 2,50).";
    }
    var prix = parseFloat(v.replace(',', '.'));
    if (prix > 999.99) {
        return "Le prix ne peut pas dépasser 999,99 DT.";
    }
    return '';
}

function reglePassager(v) {
    if (v === '') {
        return "Veuillez choisir un passager.";
    }
    return '';
}


function regleNbPlaces(v, form) {
    var max = parseInt(form.elements['nb_places'].getAttribute('max'), 10);
    if (isNaN(max)) {
        max = 8;
    }
    if (!trajetEstEntier(v) || v < 1 || v > max) {
        return "Le nombre de places doit être compris entre 1 et " + max + ".";
    }
    return '';
}


function regleDateRecherche(v) {
    if (v !== '' && isNaN(new Date(v).getTime())) {
        return "Date invalide.";
    }
    return '';
}


function regleArriveeRecherche(v, form) {
    if (v !== '' && v === form.elements['depart'].value) {
        return "Le départ et l'arrivée doivent être différents.";
    }
    return '';
}





var reglesFormulaires = {

    formTrajet: {
        conducteur_id: regleConducteur,
        depart: regleDepart,
        arrivee: regleArrivee,
        date_depart: regleDate,
        places: reglePlaces,
        prix: reglePrix
    },

    formReservation: {
        passager_id: reglePassager,
        nb_places: regleNbPlaces
    },

    formRecherche: {
        arrivee: regleArriveeRecherche,
        date: regleDateRecherche
    }
};






function trajetSurveillerChamp(form, nom, regle) {
    var champ = form.elements[nom];
    if (champ) {
        champ.addEventListener('change', function () {
            trajetVerifierChamp(form, nom, regle);
        });
    }
}

function trajetBrancherFormulaire(form, regles) {

    form.setAttribute('novalidate', 'novalidate');

    form.addEventListener('submit', function (e) {
        var tout_est_valide = true;
        var premierChampInvalide = null;

        for (var nom in regles) {
            if (!trajetVerifierChamp(form, nom, regles[nom])) {
                tout_est_valide = false;
                if (premierChampInvalide === null) {
                    premierChampInvalide = form.elements[nom];
                }
            }
        }

        if (!tout_est_valide) {
            e.preventDefault();             // on bloque l'envoi
            premierChampInvalide.focus();   // on place le curseur sur la première erreur
        }
    });

    for (var nom in regles) {
        trajetSurveillerChamp(form, nom, regles[nom]);
    }
}

document.addEventListener('DOMContentLoaded', function () {
    for (var idFormulaire in reglesFormulaires) {
        var form = document.getElementById(idFormulaire);
        if (form) {
            trajetBrancherFormulaire(form, reglesFormulaires[idFormulaire]);
        }
    }
});