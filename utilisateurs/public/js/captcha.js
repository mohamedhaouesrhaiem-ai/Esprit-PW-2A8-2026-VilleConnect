(function () {
  var widget = document.getElementById('vc-widget');
  var boite = document.getElementById('vc-widget-box');
  var texte = document.getElementById('vc-widget-text');
  var champ = document.getElementById('captcha');
  if (!widget || !boite || !champ) return;

  var enCours = false;

  function demander(essai) {
    fetch(widget.getAttribute('data-base') + 'index.php?page=captcha', { credentials: 'same-origin' })
      .then(function (reponse) { return reponse.json(); })
      .then(function (donnees) {
        if (donnees.ok) {
          champ.value = donnees.token;
          widget.className = 'vc-widget vc-ok';
          texte.textContent = 'Succès !';
          champ.dispatchEvent(new Event('change'));
          return;
        }
        if (essai < 5) {
          setTimeout(function () { demander(essai + 1); }, 700);
        } else {
          widget.className = 'vc-widget';
          texte.textContent = 'Échec, réessayez';
          enCours = false;
        }
      })
      .catch(function () {
        widget.className = 'vc-widget';
        texte.textContent = 'Erreur réseau, réessayez';
        enCours = false;
      });
  }

  boite.addEventListener('click', function () {
    if (enCours || champ.value !== '') return;
    enCours = true;
    widget.className = 'vc-widget vc-load';
    texte.textContent = 'Vérification...';
    setTimeout(function () { demander(0); }, 800);
  });
})();
