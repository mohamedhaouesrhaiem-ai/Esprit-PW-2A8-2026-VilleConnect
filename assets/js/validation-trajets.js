
function afficherErreur(champ, message) {
    effacerErreur(champ);
    champ.classList.add('is-invalid');

    var div = document.createElement('div');
    div.className = 'invalid-feedback';
    div.textContent = message;
    champ.parentNode.appendChild(div);
}

function effacerErreur(champ) {
    champ.classList.remove('is-invalid');
    var erreur = champ.parentNode.querySelector('.invalid-feedback');

    if (erreur) {
        erreur.remove();
    }
}

function verifierEntier(v) {
    return /^[0-9]+$/.test(v);
}

function verifierChamp(form, nom, regle) {
    var champ = form.elements[nom];

    if (!champ) {
        return true;
    }

    var message = regle(champ.value.trim(), form);

    if (message != '') {
        afficherErreur(champ, message);
        return false;
    }

    effacerErreur(champ);
    return true;
}


function regleConducteur(v) {
    if (v == '') return "Veuillez choisir un conducteur.";
    return '';
}


function regleDepart(v) {
    if (v == '') return "Veuillez choisir un lieu de départ.";
    return '';
}


function regleArrivee(v, form) {
    if (v == '') return "Veuillez choisir un lieu d'arrivée.";
    if (v == form.elements['depart'].value) {
        return "Le départ et l'arrivée doivent être différents.";
    }
    return '';
}


function regleDate(v, form) {
    if (v == '') return "La date de départ est obligatoire.";

    var date = new Date(v);
    if (isNaN(date.getTime())) return "Date de départ invalide.";

    var ancienneDate = form.getAttribute('data-date-initiale');

    if (date <= new Date() && v != ancienneDate) {
        return "La date de départ doit être dans le futur.";
    }
    return '';
}


function reglePlaces(v, form) {
    if (!verifierEntier(v) || v < 1 || v > 8) {
        return "Le nombre de places doit être compris entre 1 et 8.";
    }

    var reservees = form.getAttribute('data-reservees');

    if (reservees != null && Number(v) < Number(reservees)) {
        return "Impossible de descendre sous " + reservees + " place(s) : elles sont déjà réservées.";
    }
    return '';
}


function reglePrix(v) {
    if (v == '') return "Le prix est obligatoire.";

    if (!/^[0-9]+([.,][0-9]{1,2})?$/.test(v)) {
        return "Le prix doit être un nombre (exemple : 2,50).";
    }

    var prix = parseFloat(v.replace(',', '.'));

    if (prix > 999.99) return "Le prix ne peut pas dépasser 999,99 DT.";
    return '';
}


function reglePassager(v) {
    if (v == '') return "Veuillez choisir un passager.";
    return '';
}


function regleNbPlaces(v, form) {
    var max = Number(form.elements['nb_places'].getAttribute('max'));

    if (isNaN(max)) max = 8;

    if (!verifierEntier(v) || v < 1 || v > max) {
        return "Le nombre de places doit être compris entre 1 et " + max + ".";
    }
    return '';
}


function regleDateRecherche(v) {
    if (v != '' && isNaN(new Date(v).getTime())) {
        return "Date invalide.";
    }
    return '';
}


function regleArriveeRecherche(v, form) {
    if (v != '' && v == form.elements['depart'].value) {
        return "Le départ et l'arrivée doivent être différents.";
    }
    return '';
}


var regles = {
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
    formAlerte: {
        depart: regleDepart,
        arrivee: regleArrivee
    },
    formRecherche: {
        arrivee: regleArriveeRecherche,
        date: regleDateRecherche
    }
};


function surveillerChamp(form, nom,regle) {
    var champ = form.elements[nom];

    if (champ){
        champ.addEventListener('change', function() {
            verifierChamp(form, nom, regle);
        });
        // Si le champ est déjà en rouge, on le revérifie pendant la saisie :
        // le message disparaît avant le clic sur le bouton, qui ne bouge donc plus sous la souris.
        champ.addEventListener('input', function() {
            if (champ.classList.contains('is-invalid')) {
                verifierChamp(form, nom, regle);
            }
        });
    }
}


function verifierFormulaire(form, reglesFormulaire) {
    form.setAttribute('novalidate', 'novalidate');

    form.addEventListener('submit', function(e) {
        var valide = true;
        var premierErreur = null;

        for (var nom in reglesFormulaire) {
            if (!verifierChamp(form, nom, reglesFormulaire[nom])) {
                valide = false;

                if (premierErreur == null) {
                    premierErreur = form.elements[nom];
                }
            }
        }

        if (!valide) {
            e.preventDefault();
            premierErreur.focus();
        }
    });

    for (var nom in reglesFormulaire) {
        surveillerChamp(form, nom, reglesFormulaire[nom]);
    }
}


document.addEventListener('DOMContentLoaded', function() {
    for (var id in regles) {
        var form = document.getElementById(id);

        if (form) {
            verifierFormulaire(form, regles[id]);
        }
    }
});
