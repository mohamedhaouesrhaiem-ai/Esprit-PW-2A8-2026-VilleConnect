(function () {
  var communs = ['12345678', 'password', 'motdepasse', 'azerty123', 'qwerty123', '123456789', 'admin123'];

  function force(mdp) {
    if (mdp.length < 8 || communs.indexOf(mdp.toLowerCase()) !== -1) return 'faible';
    if (mdp.length < 12) return 'moyen';
    return 'fort';
  }

  function ligne(creux) {
    return 'M0 2 Q 150 ' + (2 + creux) + ' 300 2';
  }

  function lancerBilles(billes) {
    var volantes = [];
    billes.forEach(function (bille) {
      var r = bille.getBoundingClientRect();
      var v = document.createElement('div');
      v.className = 'pwfx-fly';
      v.style.left = r.left + 'px';
      v.style.top = r.top + 'px';
      document.body.appendChild(v);
      volantes.push({ el: v, x: r.left, y: r.top, vx: (Math.random() - 0.5) * 14, vy: -6 - Math.random() * 10 });
    });
    var debut = Date.now();
    function bouger() {
      volantes.forEach(function (b) {
        b.vy += 0.6;
        b.x += b.vx;
        b.y += b.vy;
        if (b.y > window.innerHeight - 10) {
          b.y = window.innerHeight - 10;
          b.vy = -b.vy * 0.6;
        }
        b.el.style.left = b.x + 'px';
        b.el.style.top = b.y + 'px';
      });
      if (Date.now() - debut < 1800) {
        requestAnimationFrame(bouger);
      } else {
        volantes.forEach(function (b) { b.el.remove(); });
      }
    }
    bouger();
  }

  function initChamp(champ, creation, confirmation) {
    var boite = document.createElement('div');
    boite.className = 'pwfx';
    champ.parentNode.insertBefore(boite, champ);
    boite.appendChild(champ);
    champ.classList.add('pwfx-input');
    champ.removeAttribute('placeholder');
    boite.insertAdjacentHTML('beforeend',
      '<svg class="pwfx-line" viewBox="0 0 300 4" preserveAspectRatio="none"><path d="' + ligne(0) + '"></path></svg>' +
      '<div class="pwfx-balls"></div>');

    var message = null;
    if (creation) {
      message = document.createElement('p');
      message.className = 'pwfx-msg';
      boite.parentNode.insertBefore(message, boite.nextSibling);
    }

    var chemin = boite.querySelector('path');
    var zoneBilles = boite.querySelector('.pwfx-balls');

    function afficher() {
      var mdp = champ.value;
      zoneBilles.innerHTML = '';
      var largeur = zoneBilles.clientWidth || 200;
      var maxi = Math.floor(largeur / 12);
      for (var i = 0; i < Math.min(mdp.length, maxi); i++) {
        var bille = document.createElement('span');
        bille.className = i === mdp.length - 1 ? 'pwfx-ball nouvelle' : 'pwfx-ball';
        bille.style.left = (i * 12 + 6) + 'px';
        zoneBilles.appendChild(bille);
      }
      boite.classList.remove('faible', 'moyen', 'fort');
      if (!creation || mdp.length === 0) {
        if (message) message.textContent = '';
        return;
      }
      var f = force(mdp);
      boite.classList.add(f);
      message.className = 'pwfx-msg ' + f;
      if (f === 'faible') {
        message.textContent = mdp.length < 8 ? 'Faible. Ajoutez ' + (8 - mdp.length) + ' caractère(s).' : 'Faible. Mot de passe trop courant.';
      } else if (f === 'moyen') {
        message.textContent = 'Moyen. 12 caractères ou plus, c\'est mieux.';
      } else {
        message.textContent = 'Fort. Un mot de passe long est solide.';
      }
    }

    function rejeter() {
      var billes = Array.prototype.slice.call(zoneBilles.querySelectorAll('.pwfx-ball'));
      chemin.setAttribute('d', ligne(30));
      setTimeout(function () {
        chemin.setAttribute('d', ligne(0));
        lancerBilles(billes);
        champ.value = '';
        if (confirmation) {
          confirmation.value = '';
          confirmation.dispatchEvent(new Event('input'));
        }
        afficher();
        message.textContent = 'Mot de passe rejeté. Essayez avec 8 caractères ou plus.';
        message.className = 'pwfx-msg faible';
        boite.classList.add('faible');
        champ.focus();
      }, 350);
    }

    champ.addEventListener('input', afficher);
    afficher();

    if (creation) {
      champ.form.addEventListener('submit', function (event) {
        if (champ.value.length > 0 && force(champ.value) === 'faible') {
          event.preventDefault();
          event.stopImmediatePropagation();
          rejeter();
        }
      }, true);
    }
  }

  function faireCercle(classe, texte) {
    var fond = document.createElement('div');
    fond.className = 'fx-overlay ' + classe;
    var html = '<div class="fx-ring">';
    for (var i = 0; i < 12; i++) {
      var angle = i * 30 * Math.PI / 180;
      html += '<span class="fx-dot" style="transform: translate(' + (Math.sin(angle) * 40) + 'px,' + (-Math.cos(angle) * 40) + 'px)"></span>';
    }
    html += '<svg class="fx-check" viewBox="0 0 120 120"><path d="M35 62 L52 80 L86 42"></path></svg></div>';
    html += '<p class="fx-text">' + texte + '</p>';
    fond.innerHTML = html;
    document.body.appendChild(fond);
    return fond;
  }

  var champs = document.querySelectorAll('input[type="password"]');
  champs.forEach(function (champ) {
    var creation = champ.name === 'password' && champ.form.getAttribute('data-validate') !== 'signin' || champ.name === 'new_password';
    var confirmation = champ.form.elements[champ.name + '_confirm'] || null;
    initChamp(champ, creation, confirmation);
  });

  var formInscription = document.querySelector('form[data-validate="signup"]');
  if (formInscription) {
    formInscription.addEventListener('submit', function (event) {
      if (!event.defaultPrevented) faireCercle('fx-spin', 'Création du compte...');
    });
  }

  var succes = document.querySelector('[data-success-fx]');
  if (succes) {
    var fond = faireCercle('fx-ok', 'Compte créé');
    setTimeout(function () { fond.remove(); }, 1800);
  }
})();
