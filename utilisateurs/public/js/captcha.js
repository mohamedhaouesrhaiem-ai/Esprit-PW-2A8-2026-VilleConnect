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
