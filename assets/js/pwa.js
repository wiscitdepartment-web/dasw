(function () {
  var base = (document.documentElement.getAttribute('data-base') || '').replace(/\/$/, '');

  if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
      navigator.serviceWorker.register(base + '/sw.js', { scope: base + '/' }).catch(function () {});
    });
  }

  var deferredPrompt = null;
  var btn = document.getElementById('pwa-install-btn');

  window.addEventListener('beforeinstallprompt', function (e) {
    e.preventDefault();
    deferredPrompt = e;
    if (btn) btn.classList.remove('hidden');
  });

  if (btn) {
    btn.addEventListener('click', async function () {
      if (!deferredPrompt) return;
      deferredPrompt.prompt();
      try { await deferredPrompt.userChoice; } catch (err) {}
      deferredPrompt = null;
      btn.classList.add('hidden');
    });
  }

  window.addEventListener('appinstalled', function () {
    if (btn) btn.classList.add('hidden');
    deferredPrompt = null;
  });
})();
