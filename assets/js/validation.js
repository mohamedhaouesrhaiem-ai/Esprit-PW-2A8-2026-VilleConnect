/* Contrôle de saisie côté client, le même pour tous les formulaires qui ont l'attribut data-valider.
   Chaque champ dit ses règles : data-regles="requis|min:3|max:255". Le PHP refait toujours les mêmes contrôles. */
(function () {
  var REGLES = {
    requis: function (v) { return v === '' ? 'Ce champ est obligatoire.' : ''; },
    min: function (v, n) { return v.length < +n ? 'Au moins ' + n + ' caractères.' : ''; },
    max: function (v, n) { return v.length > +n ? 'Au plus ' + n + ' caractères.' : ''; },
    email: function (v) { return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v) ? '' : "L'adresse email n'est pas valide."; },
    nom: function (v) { return /^[\p{L} '\-]{2,50}$/u.test(v) ? '' : 'Entre 2 et 50 lettres.'; },
    mdp: function (v) { return /^(?=.*[A-Za-z])(?=.*[0-9]).{8,}$/.test(v) ? '' : 'Au moins 8 caractères, avec une lettre et un chiffre.'; },
    telephone: function (v) { return /^[0-9 +]{8,20}$/.test(v) ? '' : "Le numéro de téléphone n'est pas valide."; },
    tel8: function (v) { return /^[0-9]{8}$/.test(v.replace(/ /g, '')) ? '' : 'Le téléphone doit contenir 8 chiffres.'; },
    entre: function (v, bornes) { var b = bornes.split(','); return /^[0-9]+$/.test(v) && +v >= +b[0] && +v <= +b[1] ? '' : 'Un nombre entre ' + b[0] + ' et ' + b[1] + '.'; },
    egal: function (v, autre, f) { return v === f.elements[autre].value ? '' : 'Les mots de passe ne sont pas identiques.'; },
    futur: function (v) { var d = new Date(), j = d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); return v >= j ? '' : 'La date ne peut pas être passée.'; },
    apres: function (v, autre, f) { return v >= f.elements[autre].value ? '' : 'La date de fin doit être après la date de début.'; },
    ouverture: function (v, jour, f) { return !f.elements['open_' + jour].checked || v > f.elements['from_' + jour].value ? '' : "Après l'heure d'ouverture."; },
    pdf: function (v, _, f, c) { var x = c.files && c.files[0]; if (!x) return ''; if (!/\.pdf$/i.test(x.name)) return 'La pièce jointe doit être un fichier PDF.'; return x.size > 2 * 1024 * 1024 ? 'Le PDF ne doit pas dépasser 2 Mo.' : ''; }
  };

  function erreur(champ, message) {
    var parent = champ.parentNode, boite = parent.querySelector('.invalid-feedback');
    if (!boite) { boite = document.createElement('div'); boite.className = 'invalid-feedback'; boite.setAttribute('role', 'alert'); parent.appendChild(boite); }
    boite.textContent = message; boite.classList.toggle('d-block', message !== ''); boite.style.display = message ? 'block' : 'none';
    champ.classList.toggle('is-invalid', message !== ''); champ.setAttribute('aria-invalid', message !== '');
    return message === '';
  }

  function verifier(champ) {
    var v = champ.value.trim(), liste = champ.getAttribute('data-regles').split('|');
    if (v === '' && liste.indexOf('requis') === -1) return erreur(champ, '');   // champ facultatif laissé vide
    for (var i = 0; i < liste.length; i++) {
      var p = liste[i].indexOf(':'), nom = p < 0 ? liste[i] : liste[i].slice(0, p), option = p < 0 ? '' : liste[i].slice(p + 1);
      var m = REGLES[nom](champ.type === 'password' ? champ.value : v, option, champ.form, champ);
      if (m) return erreur(champ, m);
    }
    return erreur(champ, '');
  }

  document.querySelectorAll('form[data-valider]').forEach(function (f) {
    f.noValidate = true;   // nos messages remplacent ceux du navigateur
    var champs = [].slice.call(f.querySelectorAll('[data-regles]'));
    champs.forEach(function (c) {
      c.addEventListener('change', function () { verifier(c); });
      c.addEventListener('input', function () { if (c.classList.contains('is-invalid')) verifier(c); });
    });
    f.addEventListener('submit', function (e) {
      var faux = champs.filter(function (c) { return !verifier(c); });
      if (faux.length) { e.preventDefault(); faux[0].focus(); }
    });
  });
})();
