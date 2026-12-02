import './bootstrap';
import 'flowbite';

// Installed PWA should open the dashboard, not the public homepage.
(function () {
    var isStandalone = window.matchMedia('(display-mode: standalone)').matches
        || window.navigator.standalone === true;
    if (isStandalone && window.location.pathname === '/') {
        window.location.replace('/dashboard');
    }
})();

/*
 * Simple light/dark theme switch.
 * Blade renders the saved class from the `user_theme` cookie before first
 * paint; this handles clicks, saving the choice, and tab sync.
 */
(function () {
    var root = document.documentElement;

    // Only the authenticated app layout renders data-theme. Public pages
    // (homepage, login) stay light even if a theme cookie is present.
    if (!root.dataset.theme) {
        return;
    }

    var cookieName = 'user_theme';
    var themeColor = document.querySelector('meta[name="theme-color"]');
    var channel = 'BroadcastChannel' in window
        ? new BroadcastChannel('user_theme')
        : null;

    function readCookie() {
        var match = document.cookie.match(
            new RegExp('(?:^|;\\s*)' + cookieName + '=(dark|light)(?:;|$)')
        );

        return match ? match[1] : null;
    }

    function saveTheme(theme) {
        var secure = window.location.protocol === 'https:' ? '; Secure' : '';

        document.cookie = cookieName + '=' + theme
            + '; Path=/; Max-Age=31536000; SameSite=Lax' + secure;
    }

    function currentTheme() {
        return root.classList.contains('dark') ? 'dark' : 'light';
    }

    function syncControls(theme) {
        var isDark = theme === 'dark';

        root.classList.toggle('dark', isDark);
        root.dataset.theme = theme;

        if (themeColor) {
            themeColor.setAttribute('content', isDark ? '#020617' : '#ffffff');
        }

        document.querySelectorAll('[data-theme-toggle]').forEach(function (toggle) {
            toggle.setAttribute('aria-pressed', isDark ? 'true' : 'false');
            toggle.setAttribute('title', isDark ? 'Switch to light mode' : 'Switch to dark mode');

            var label = toggle.querySelector('[data-theme-label]');

            if (label) {
                label.textContent = isDark ? 'Light mode' : 'Dark mode';
            }
        });
    }

    function applyTheme(theme, persist) {
        if (theme !== 'dark' && theme !== 'light') {
            theme = 'light';
        }

        syncControls(theme);

        if (persist) {
            saveTheme(theme);

            if (channel) {
                channel.postMessage(theme);
            }
        }

        window.dispatchEvent(new CustomEvent('themechange', {
            detail: { theme: theme }
        }));
    }

    document.addEventListener('click', function (event) {
        var toggle = event.target && event.target.closest
            ? event.target.closest('[data-theme-toggle]')
            : null;

        if (!toggle) {
            return;
        }

        event.preventDefault();
        applyTheme(currentTheme() === 'dark' ? 'light' : 'dark', true);
    });

    if (channel) {
        channel.addEventListener('message', function (event) {
            if (event.data === 'dark' || event.data === 'light') {
                applyTheme(event.data, false);
            }
        });
    }

    // Fallback for browsers without BroadcastChannel: re-read on tab focus.
    window.addEventListener('focus', function () {
        var saved = readCookie();

        if (saved && saved !== currentTheme()) {
            applyTheme(saved, false);
        }
    });

    syncControls(readCookie() || currentTheme());
})();

/*
 * Register the minimal service worker required for "Install app".
 * It only passes requests through to the network — nothing is cached.
 * Browsers require HTTPS or localhost; on a plain HTTP LAN address this
 * silently does nothing, and the in-app install guide is shown instead.
 */
if ('serviceWorker' in navigator && window.isSecureContext) {
    window.addEventListener('load', function () {
        navigator.serviceWorker.register('/sw.js').catch(function () {
            // Install prompt simply will not appear; the app still works.
        });
    });
}

// Lightweight mobile/perceived-performance loading bar for normal navigations.
(function () {
    var bar = null;
    var timer = null;

    function ensureBar() {
        if (bar) return bar;
        bar = document.createElement('div');
        bar.id = 'app-loading-bar';
        bar.style.cssText = 'position:fixed;top:0;left:0;height:3px;width:0;opacity:0;z-index:9999;background:#2563eb;box-shadow:0 0 8px rgba(37,99,235,.45);transition:width .25s ease,opacity .15s ease;pointer-events:none;';
        document.body.appendChild(bar);
        return bar;
    }

    function showBar() {
        var el = ensureBar();
        clearTimeout(timer);
        el.style.opacity = '1';
        el.style.width = '18%';
        requestAnimationFrame(function () {
            el.style.width = '72%';
        });
        timer = setTimeout(function () {
            el.style.width = '88%';
        }, 800);
    }

    function hideBar() {
        if (!bar) return;
        clearTimeout(timer);
        bar.style.width = '100%';
        bar.style.opacity = '0';
        setTimeout(function () {
            if (bar) bar.style.width = '0';
        }, 180);
    }

    window.addEventListener('pageshow', hideBar);
    window.addEventListener('beforeunload', function () {
        // Keep visible during real page unload; pageshow handles bfcache restore.
    });

    document.addEventListener('click', function (e) {
        var a = e.target && e.target.closest ? e.target.closest('a[href]') : null;
        if (!a) return;
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        if (a.target && a.target !== '_self') return;
        if (a.hasAttribute('download') || a.dataset.noLoadingBar !== undefined) return;
        var href = a.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) return;
        var url;
        try { url = new URL(a.href, window.location.href); } catch (_) { return; }
        if (url.origin !== window.location.origin) return;
        if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return;
        showBar();
    }, true);

    document.addEventListener('submit', function (e) {
        if (e.defaultPrevented) return;
        var form = e.target;
        if (form && form.dataset.noLoadingBar !== undefined) return;
        showBar();
    }, true);
})();
