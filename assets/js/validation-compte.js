(function () {
  var rules = {
    signin: {
      email: ['required', 'email'],
      password: ['required']
    },
    signup: {
      prenom: ['required', 'nom'],
      nom: ['required', 'nom'],
      email: ['required', 'email'],
      password: ['required', 'mdp'],
      password_confirm: ['required', 'match:password'],
      captcha: ['required'],
      accept_terms: ['checked']
    },
    forgot: {
      email: ['required', 'email'],
      captcha: ['required']
    },
    reset: {
      password: ['required', 'mdp'],
      password_confirm: ['required', 'match:password']
    },
    profile: {
      prenom: ['required', 'nom'],
      nom: ['required', 'nom'],
      telephone: ['phone'],
      photo: ['image']
    },
    password: {
      current_password: ['required'],
      new_password: ['required', 'mdp'],
      new_password_confirm: ['required', 'match:new_password']
    }
  };

  function checkRule(rule, field, form) {
    var value = field.type === 'file' ? '' : field.value.trim();

    if (rule === 'required') {
      return value === '' ? 'Ce champ est obligatoire.' : '';
    }
    if (rule === 'checked') {
      return field.checked ? '' : "Vous devez accepter les conditions d'utilisation et la politique de confidentialité.";
    }
    if (rule === 'email') {
      return value !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value) ? "L'adresse email n'est pas valide." : '';
    }
    if (rule === 'mdp') {
      return field.value !== '' && !/^(?=.*[A-Za-z])(?=.*[0-9]).{8,}$/.test(field.value) ? 'Au moins 8 caractères, avec une lettre et un chiffre.' : '';
    }
    if (rule === 'nom') {
      return value !== '' && !/^[\p{L} '\-]{2,50}$/u.test(value) ? 'Entre 2 et 50 lettres.' : '';
    }
    if (rule === 'phone') {
      return value !== '' && !/^[0-9 +]{8,20}$/.test(value) ? 'Numéro de téléphone invalide.' : '';
    }
    if (rule === 'image') {
      var file = field.files && field.files[0];
      if (!file) return '';
      if (['image/jpeg', 'image/png', 'image/webp'].indexOf(file.type) === -1) return 'Format JPG, PNG ou WEBP uniquement.';
      if (file.size > 2 * 1024 * 1024) return 'La photo ne doit pas dépasser 2 Mo.';
      return '';
    }
    if (rule.indexOf('match:') === 0) {
      var other = form.elements[rule.split(':')[1]];
      return field.value !== '' && field.value !== other.value ? 'Les mots de passe ne sont pas identiques.' : '';
    }
    return '';
  }

  function showError(field, message) {
    // pour une case à cocher, le message va sous la ligne (et non à côté dans le label flex)
    var host = field.type === 'checkbox' && field.closest('label') ? field.closest('label').parentNode : field.parentNode;
    var box = host.querySelector('.js-error');
    if (!box) {
      box = document.createElement('p');
      box.className = 'js-error mt-1 text-sm text-red-600';
      host.appendChild(box);
    }
    box.textContent = message;
    field.classList.toggle('border-red-500', message !== '');
  }

  function validateField(form, name, list) {
    var field = form.elements[name];
    if (!field || field.disabled) return true;
    for (var i = 0; i < list.length; i++) {
      var message = checkRule(list[i], field, form);
      if (message) {
        showError(field, message);
        return false;
      }
    }
    showError(field, '');
    return true;
  }

  document.querySelectorAll('form[data-validate]').forEach(function (form) {
    var set = rules[form.getAttribute('data-validate')];
    if (!set) return;

    Object.keys(set).forEach(function (name) {
      var field = form.elements[name];
      if (!field) return;
      field.addEventListener('blur', function () {
        validateField(form, name, set[name]);
      });
      field.addEventListener('change', function () {
        validateField(form, name, set[name]);
      });
    });

    form.addEventListener('submit', function (event) {
      var ok = true;
      Object.keys(set).forEach(function (name) {
        if (!validateField(form, name, set[name])) ok = false;
      });
      // Case anti-robot affichée mais pas encore validée
      var zone = document.getElementById('turnstile');
      if (zone && !zone.hidden && form.contains(zone)) {
        var jeton = form.elements['cf-turnstile-response'];
        var vide = !jeton || jeton.value === '';
        showError(document.getElementById('turnstile-case'), vide ? "Cochez la case de vérification anti-robot." : '');
        if (vide) ok = false;
      }
      if (!ok) event.preventDefault();
    });
  });
})();
