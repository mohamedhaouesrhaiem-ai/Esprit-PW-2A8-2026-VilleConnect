(function () {
  var btn = document.querySelector('[data-captcha-refresh]');
  var img = document.getElementById('captcha-img');
  if (!btn || !img) return;

  btn.addEventListener('click', function () {
    img.src = img.getAttribute('data-base') + 'index.php?page=captcha&refresh=1&t=' + Date.now();
    var input = document.getElementById('captcha');
    if (input) {
      input.value = '';
      input.focus();
    }
  });
})();

// Case Turnstile de Cloudflare. Sans Internet, le code image reste affiché.
(function () {
  var zone = document.getElementById('turnstile');
  var secours = document.getElementById('captcha-image');
  if (!zone || !secours) return;
  var champ = document.getElementById('captcha');

  function afficherImage() {
    if (window.turnstile) turnstile.remove('#turnstile-case');
    zone.hidden = true;
    secours.hidden = false;
    champ.disabled = false;
  }
  document.getElementById('turnstile-secours').addEventListener('click', afficherImage);

  window.turnstilePret = function () {
    try {
      turnstile.render('#turnstile-case', {
        sitekey: zone.getAttribute('data-cle'),
        theme: document.documentElement.classList.contains('jour') ? 'light' : 'dark',
        language: window.vcLangue ? vcLangue.active() : 'fr',
        'error-callback': function () { afficherImage(); return true; }
      });
      zone.hidden = false;
      secours.hidden = true;
      champ.disabled = true; // un champ désactivé n'est ni obligatoire ni envoyé
    } catch (e) { afficherImage(); }
  };
  var script = document.createElement('script');
  script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=turnstilePret';
  script.async = true;
  document.head.appendChild(script);
})();
