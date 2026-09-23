(function () {
  function bindToggles(root) {
    (root || document).querySelectorAll('.password-toggle').forEach(function (btn) {
      if (btn.dataset.bound === '1') return;
      btn.dataset.bound = '1';
      btn.addEventListener('click', function () {
        var input = document.getElementById(btn.getAttribute('data-target') || '');
        if (!input) return;
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        var eye = btn.querySelector('[data-eye]');
        var eyeOff = btn.querySelector('[data-eye-off]');
        if (eye) eye.classList.toggle('hidden', show);
        if (eyeOff) eyeOff.classList.toggle('hidden', !show);
      });
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { bindToggles(document); });
  } else {
    bindToggles(document);
  }
})();
