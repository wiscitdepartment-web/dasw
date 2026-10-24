/* Light / dark mode toggle. The initial class is set in <head> (theme_head_script) to avoid a flash. */
(function () {
    var KEY = 'dasw-theme';
    var root = document.documentElement;
    var meta = document.querySelector('meta[name="theme-color"]');
    var lightThemeColor = meta ? meta.getAttribute('content') : null;

    function saved() {
        try {
            var t = localStorage.getItem(KEY);
            return t === 'light' || t === 'dark' ? t : null;
        } catch (e) {
            return null;
        }
    }

    function current() {
        return root.classList.contains('dark') ? 'dark' : 'light';
    }

    function apply(theme) {
        var dark = theme === 'dark';
        root.classList.toggle('dark', dark);
        if (meta) {
            meta.setAttribute('content', dark ? '#0b1120' : lightThemeColor);
        }
        var label = dark ? 'Switch to light mode' : 'Switch to dark mode';
        document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
            btn.setAttribute('aria-pressed', dark ? 'true' : 'false');
            btn.setAttribute('aria-label', label);
            btn.setAttribute('title', label);
        });
    }

    document.addEventListener('click', function (event) {
        var btn = event.target.closest('[data-theme-toggle]');
        if (!btn) return;
        var next = current() === 'dark' ? 'light' : 'dark';
        try {
            localStorage.setItem(KEY, next);
        } catch (e) {}
        apply(next);
    });

    var media = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
    if (media && media.addEventListener) {
        media.addEventListener('change', function (event) {
            if (!saved()) apply(event.matches ? 'dark' : 'light');
        });
    }

    apply(current());
})();
