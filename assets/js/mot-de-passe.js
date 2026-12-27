// Mots de passe du site des citoyens : billes, force, rejet animé et transition de réussite.
// L'œil (assets/js/vc.js) crée la boîte .vc-mdp autour du champ ; ce fichier dessine dedans.
document.addEventListener('DOMContentLoaded', function () {
  var calme = matchMedia('(prefers-reduced-motion: reduce)').matches;
  function dire(fr) { return window.vcLangue ? vcLangue.traduire(fr) : fr; }

  var communs = ['12345678', 'password', 'motdepasse', 'azerty123', 'qwerty123', '123456789', 'admin123'];

  function force(mdp) {
    // même règle que le PHP : 8 caractères, avec une lettre et un chiffre
    if (!/^(?=.*[A-Za-z])(?=.*[0-9]).{8,}$/.test(mdp) || communs.indexOf(mdp.toLowerCase()) !== -1) return 'faible';
    if (mdp.length < 12) return 'moyen';
    return 'fort';
  }

  function ligne(creux) {
    return 'M0 2 Q 150 ' + (2 + creux) + ' 300 2';
  }

  function lancerBilles(billes) {
    var volantes = billes.map(function (bille, i) {
      var r = bille.getBoundingClientRect();
      var v = document.createElement('div');
      v.className = 'pwfx-fly';
      v.style.left = r.left + 'px';
      v.style.top = r.top + 'px';
      document.body.appendChild(v);
      var ecart = billes.length > 1 ? i / (billes.length - 1) - 0.5 : 0;
      return { el: v, x: r.left, y: r.top, vx: ecart * 13 + (Math.random() - 0.5) * 2, vy: -13 - Math.random() * 4 };
    });
    var debut = Date.now();
    function bouger() {
      volantes.forEach(function (b) {
        b.vy += 0.55;
        b.x += b.vx;
        b.y += b.vy;
        b.el.style.left = b.x + 'px';
        b.el.style.top = b.y + 'px';
      });
      if (Date.now() - debut < 1700) {
        requestAnimationFrame(bouger);
      } else {
        volantes.forEach(function (b) { b.el.remove(); });
      }
    }
    bouger();
  }

  function initChamp(champ, creation, confirmation) {
    var boite = champ.closest('.vc-mdp');
    boite.classList.add('pwfx');
    champ.classList.add('pwfx-input');
    // Chaque point du navigateur (transparent) prend 12 px, comme une bille : le curseur reste bien placé.
    var style = getComputedStyle(champ), toile = document.createElement('canvas').getContext('2d');
    toile.font = style.fontSize + ' ' + style.fontFamily;
    boite.style.setProperty('--pas', (12 - toile.measureText('\u2022').width) + 'px');
    boite.insertAdjacentHTML('beforeend',
      '<svg class="pwfx-line" viewBox="0 0 300 4" preserveAspectRatio="none"><path d="' + ligne(0) + '"></path></svg>' +
      '<div class="pwfx-balls"></div>');

    var message = null;
    if (creation) {
      message = document.createElement('p');
      message.className = 'pwfx-msg';
      boite.parentNode.insertBefore(message, boite.nextSibling);
    }

    var chemin = boite.querySelector('.pwfx-line path');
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
        message.textContent = mdp.length < 8 ? 'Faible. Ajoutez ' + (8 - mdp.length) + ' caractère(s).' : communs.indexOf(mdp.toLowerCase()) !== -1 ? 'Faible. Mot de passe trop courant.' : 'Faible. Il faut une lettre et un chiffre.';
      } else if (f === 'moyen') {
        message.textContent = "Moyen. 12 caractères ou plus, c'est mieux.";
      } else {
        message.textContent = 'Fort. Un mot de passe long est solide.';
      }
    }

    function rejeter(texte) {
      if (!message) {
        message = document.createElement('p');
        message.className = 'pwfx-msg';
        boite.parentNode.insertBefore(message, boite.nextSibling);
      }
      var billes = Array.prototype.slice.call(zoneBilles.querySelectorAll('.pwfx-ball'));
      chemin.setAttribute('d', ligne(30));
      boite.classList.add('faible');
      billes.forEach(function (bille, i) {
        var t = billes.length > 1 ? i / (billes.length - 1) : 0.5;
        bille.style.transform = 'translateY(' + (8 + 56 * t * (1 - t)) + 'px)';
      });
      setTimeout(function () {
        chemin.setAttribute('d', ligne(0));
        if (!calme) lancerBilles(billes);
        champ.value = '';
        if (confirmation) {
          confirmation.value = '';
          confirmation.dispatchEvent(new Event('input'));
        }
        afficher();
        message.textContent = texte || 'Mot de passe rejeté. Essayez avec 8 caractères ou plus.';
        message.className = 'pwfx-msg faible';
        boite.classList.add('faible');
        champ.focus();
      }, 350);
    }

    champ.addEventListener('input', afficher);
    afficher();

    if (creation) {
      champ.form.addEventListener('submit', function (event) {
        var erreur = '';
        if (champ.value.length > 0 && force(champ.value) === 'faible') {
          erreur = champ.value.length < 8 ? 'Rejeté : au moins 8 caractères.' : communs.indexOf(champ.value.toLowerCase()) !== -1 ? 'Rejeté : mot de passe trop courant.' : 'Rejeté : il faut une lettre et un chiffre.';
        } else if (champ.value && confirmation && confirmation.value !== champ.value) {
          erreur = 'Rejeté : les deux mots de passe ne sont pas identiques.';
        }
        if (erreur) {
          event.preventDefault();
          event.stopImmediatePropagation();
          rejeter(erreur);
        }
      }, true);
    }

    return { champ: champ, boite: boite, rejeter: rejeter };
  }

  // Transition de réussite : la ligne et les billes quittent le champ, forment un cercle,
  // le ✓ se dessine, puis le cercle s'agrandit avant d'ouvrir la page suivante.
  function transitionSucces(boite, fin) {
    if (calme) { fin(); return; }
    var NS = 'http://www.w3.org/2000/svg';
    var r = boite.getBoundingClientRect();
    var carte = boite.closest('form').getBoundingClientRect();
    var cx = carte.left + carte.width / 2, cy = carte.top + carte.height / 2, rayon = 46;
    var nb = Math.min(Math.max(boite.querySelectorAll('.pwfx-ball').length, 8), 18);
    var fond = document.createElement('div');
    fond.className = 'fx-scene';
    var svg = document.createElementNS(NS, 'svg');
    function creer(nom, classe) {
      var el = document.createElementNS(NS, nom);
      el.setAttribute('class', classe);
      svg.appendChild(el);
      return el;
    }
    var disque = creer('circle', 'fx-disc');
    var trait = creer('path', 'fx-wire');
    var coche = creer('path', 'fx-tick');
    var billes = [];
    for (var i = 0; i < nb; i++) {
      var c = creer('circle', 'fx-bead');
      c.setAttribute('r', 4);
      billes.push(c);
    }
    coche.setAttribute('d', 'M' + (cx - 20) + ' ' + (cy + 1) + ' L' + (cx - 6) + ' ' + (cy + 16) + ' L' + (cx + 22) + ' ' + (cy - 14));
    fond.appendChild(svg);
    document.body.appendChild(fond);
    boite.style.visibility = 'hidden';

    function borne(t) { return Math.max(0, Math.min(1, t)); }
    function doux(t) { return t * t * (3 - 2 * t); }
    function mix(a, b, t) { return a + (b - a) * t; }

    // point u (0 à 1) sur la ligne : a = descente au centre, b = enroulement en cercle
    function point(u, a, b) {
      var lx = mix(r.left + r.width * u, cx - 130 + 260 * u, a);
      var ly = mix(r.bottom, cy, a) + Math.sin(Math.PI * u) * 22 * a;
      var angle = Math.PI / 2 + (0.5 - u) * 2 * Math.PI;
      return [mix(lx, cx + rayon * Math.cos(angle), b), mix(ly, cy + rayon * Math.sin(angle), b)];
    }

    var debut = null, termine = false;
    function image(temps) {
      if (debut === null) debut = temps;
      var t = temps - debut;
      var a = doux(borne(t / 450)), b = doux(borne((t - 450) / 550));
      var d = '';
      for (var k = 0; k <= 60; k++) {
        var p = point(k / 60, a, b);
        d += (k ? ' L' : 'M') + p[0] + ' ' + p[1];
      }
      trait.setAttribute('d', d);
      fond.style.setProperty('--voile', borne(t / 400));
      var disparait = borne((t - 850) / 250);
      billes.forEach(function (c, i) {
        var p = point((i + 0.5) / nb, a, b);
        c.setAttribute('cx', p[0]);
        c.setAttribute('cy', p[1]);
        c.style.opacity = 1 - disparait;
      });
      coche.style.strokeDashoffset = 80 * (1 - doux(borne((t - 1000) / 350)));
      var grand = doux(borne((t - 1650) / 500));
      disque.setAttribute('cx', cx);
      disque.setAttribute('cy', cy);
      disque.setAttribute('r', t < 1000 ? 0 : mix(rayon, Math.hypot(window.innerWidth, window.innerHeight), grand));
      trait.style.opacity = coche.style.opacity = 1 - grand;
      if (t < 2200) requestAnimationFrame(image);
      else if (!termine) { termine = true; fin(); }
    }
    requestAnimationFrame(image);
  }

  // Envoie le formulaire sans recharger la page, pour savoir si le mot de passe est juste.
  function envoyer(form, suivre) {
    return fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin', redirect: suivre ? 'follow' : 'manual' });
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
    html += '<p class="fx-text" role="status">' + dire(texte) + '</p>';
    fond.innerHTML = html;
    document.body.appendChild(fond);
    return fond;
  }

  var parNom = {};
  var champs = document.querySelectorAll('input[type="password"]');
  champs.forEach(function (champ) {
    if (!champ.form || !champ.closest('.vc-mdp')) return;
    // la force ne s'affiche que là où on choisit un nouveau mot de passe
    var creation = (champ.name === 'password' && champ.form.getAttribute('data-validate') !== 'signin') || champ.name === 'new_password';
    var confirmation = champ.form.elements[champ.name + '_confirm'] || null;
    parNom[champ.name] = initChamp(champ, creation, confirmation);
  });

  // Connexion : mot de passe faux -> les billes sont jetées ; juste -> transition ✓
  var formConnexion = document.querySelector('form[data-validate="signin"]');
  if (formConnexion) {
    var enCours = false;
    formConnexion.addEventListener('submit', function (event) {
      if (event.defaultPrevented) return;
      event.preventDefault();
      if (enCours) return;
      enCours = true;
      var mdp = parNom.password;
      envoyer(formConnexion, false).then(function (reponse) {
        if (reponse.type === 'opaqueredirect') {
          transitionSucces(mdp.boite, function () { window.location.href = formConnexion.action; });
          return;
        }
        if (!reponse.ok) { formConnexion.submit(); return; }
        return reponse.text().then(function (html) {
          var boiteErreur = new DOMParser().parseFromString(html, 'text/html').querySelector('form[data-validate="signin"]');
          var avant = boiteErreur && boiteErreur.previousElementSibling;
          var texte = avant && avant.classList.contains('border-red-500') ? avant.textContent.trim() : '';
          enCours = false;
          mdp.rejeter(texte || 'Email ou mot de passe incorrect.');
        });
      }).catch(function () { formConnexion.submit(); });
    });
  }

  // Profil : changement de mot de passe
  var formMdp = document.querySelector('form[data-validate="password"]');
  if (formMdp) {
    formMdp.addEventListener('submit', function (event) {
      if (event.defaultPrevented) return;
      event.preventDefault();
      envoyer(formMdp, true).then(function (reponse) {
        return reponse.text().then(function (html) {
          if (html.indexOf('Votre mot de passe a été changé') !== -1) {
            transitionSucces(parNom.new_password.boite, function () { window.location.reload(); });
          } else if (html.indexOf('Le mot de passe actuel est incorrect') !== -1) {
            parNom.current_password.rejeter('Rejeté : mot de passe actuel incorrect.');
          } else {
            formMdp.submit();
          }
        });
      }).catch(function () { formMdp.submit(); });
    });
  }

  var formInscription = document.querySelector('form[data-validate="signup"]');
  if (formInscription) {
    formInscription.addEventListener('submit', function (event) {
      if (!event.defaultPrevented) faireCercle('fx-spin', 'Création du compte...');
    });
  }

  var succes = document.querySelector('[data-success-fx]');
  if (succes) {
    var fond = faireCercle('fx-ok', succes.textContent.indexOf('Compte') === 0 ? 'Compte créé' : 'Mot de passe modifié');
    setTimeout(function () { fond.remove(); }, 1800);
  }
});
