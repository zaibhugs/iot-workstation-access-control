<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#ffffff">
    <meta name="description" content="{{ $message }}">
    <meta name="robots" content="noindex,nofollow">
    <title>{{ $title }} | SLSU Learning Commons</title>
    <link rel="icon" type="image/png" href="{{ asset('image/icon-192.png') }}">
    <style>
        :root {
            --bg: #f8fafc;
            --surface: #ffffff;
            --text: #0f172a;
            --muted: #64748b;
            --border: #e5e7eb;
            --border-soft: #eef2f6;
            --primary: #2563eb;
            --shadow: 0 1px 2px rgba(15, 23, 42, 0.03), 0 12px 32px rgba(15, 23, 42, 0.04);
            --btn-ghost-fg: #334155;
            --btn-ghost-hover: #f8fafc;
            --danger: #dc2626;
            --danger-soft: #fef2f2;
            --danger-border: #fee2e2;
            --code-bg: #f8fafc;
        }
        [data-theme="dark"] {
            --bg: #0b1220;
            --surface: #111827;
            --text: #f3f4f6;
            --muted: #9ca3af;
            --border: #243041;
            --border-soft: #1b2635;
            --primary: #60a5fa;
            --shadow: 0 1px 2px rgba(0,0,0,.22), 0 14px 34px rgba(0,0,0,.20);
            --btn-ghost-fg: #e5e7eb;
            --btn-ghost-hover: #182132;
            --danger: #f87171;
            --danger-soft: rgba(248,113,113,.10);
            --danger-border: rgba(248,113,113,.18);
            --code-bg: #0f172a;
        }
        * { box-sizing: border-box; }
        html { -webkit-text-size-adjust: 100%; }
        body {
            margin: 0;
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.5;
        }
        a { color: inherit; text-decoration: none; }
        img { display: block; max-width: 100%; }
        button { font: inherit; }
        .page {
            width: min(1120px, calc(100% - 40px));
            margin: 0 auto;
            padding: 20px 0 16px;
            min-height: 100svh;
            display: flex;
            flex-direction: column;
        }
        .site-header { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 2px 0; }
        .brand { display: inline-flex; align-items: center; gap: 12px; min-width: 0; }
        .brand-logo { width: 42px; height: 42px; flex-shrink: 0; border-radius: 12px; overflow: hidden; background: #fff; box-shadow: 0 1px 2px rgba(15,23,42,.04); }
        .brand-logo img { width: 100%; height: 100%; object-fit: cover; }
        .brand-text { min-width: 0; line-height: 1.15; }
        .brand-kicker { margin: 0; font-size: 10px; font-weight: 600; letter-spacing: .04em; color: var(--muted); }
        .brand-title { margin: 2px 0 0; font-size: 10px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: var(--text); }
        .icon-btn {
            display: inline-flex; align-items: center; justify-content: center;
            width: 40px; height: 40px; padding: 0; border-radius: 12px;
            color: var(--btn-ghost-fg); background: transparent; border: 1px solid transparent;
            cursor: pointer; transition: background .15s ease, border-color .15s ease, color .15s ease;
        }
        .icon-btn:hover { background: var(--btn-ghost-hover); border-color: var(--border); }
        .icon-btn:focus-visible { outline: 2px solid var(--primary); outline-offset: 2px; }
        .icon-btn svg { width: 18px; height: 18px; flex-shrink: 0; }
        .theme-icon-sun { display: none; }
        [data-theme="dark"] .theme-icon-sun { display: block; }
        [data-theme="dark"] .theme-icon-moon { display: none; }

        main { flex: 1; display: flex; align-items: center; justify-content: center; padding: 20px 0; }
        .card {
            width: min(760px, 100%);
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 24px;
            box-shadow: var(--shadow);
            padding: 32px;
        }
        .hero { display: flex; align-items: flex-start; gap: 18px; }
        .status-icon {
            width: 52px; height: 52px; flex-shrink: 0;
            border-radius: 16px; display: grid; place-items: center;
            background: #fff7f7; color: #dc2626;
            border: 1px solid #f6dede;
            box-shadow: 0 1px 2px rgba(220, 38, 38, 0.04);
            margin-top: 2px;
        }
        [data-theme="dark"] .status-icon {
            background: rgba(248,113,113,.10);
            color: #f87171;
            border-color: rgba(248,113,113,.18);
            box-shadow: none;
        }
        .status-icon svg { width: 24px; height: 24px; }
        .hero-copy { min-width: 0; padding-top: 1px; }
        .eyebrow {
            display: inline-flex; align-items: center; gap: 8px;
            font-size: 11px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase;
            color: #c24141; margin: 0;
        }
        [data-theme="dark"] .eyebrow { color: #f87171; }
        .eyebrow-dot { width: 6px; height: 6px; border-radius: 999px; background: currentColor; flex: 0 0 auto; opacity: .9; }
        h1 { margin: 5px 0 0; font-size: clamp(1.9rem, 4.2vw, 2.75rem); line-height: 1.06; letter-spacing: -0.04em; font-weight: 800; color: var(--text); }
        .lead { margin: 8px 0 0; font-size: 15px; line-height: 1.7; color: var(--muted); max-width: 520px; }

        .domain-card {
            margin-top: 22px;
            padding: 18px 20px;
            background: var(--bg);
            border: 1px solid var(--border-soft);
            border-radius: 16px;
            position: relative;
            overflow: hidden;
        }
        [data-theme="dark"] .domain-card { background: #0f172a; border-color: #223047; }
        .domain-card::after {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: inherit;
            border: 1px solid rgba(37, 99, 235, 0.16);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.035);
            opacity: 0;
            pointer-events: none;
        }
        [data-theme="dark"] .domain-card::after {
            border-color: rgba(96, 165, 250, 0.20);
            box-shadow: 0 0 0 3px rgba(96, 165, 250, 0.04);
        }
        .domain-card.is-emphasis::after { animation: domain-emphasis 1200ms ease-in-out both; }
        .domain-label { display: block; font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: .05em; margin-bottom: 10px; }
        .domain-value {
            display: inline-block;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace;
            font-size: 14px; line-height: 1.5; color: var(--text);
            background: var(--surface); padding: 10px 12px; border-radius: 10px;
            word-break: break-word; border: 1px solid var(--border);
            font-weight: 500;
        }
        .domain-empty { color: var(--muted); font-weight: 500; }

        .details { margin-top: 18px; display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .detail-block { padding: 18px; background: var(--bg); border: 1px solid var(--border-soft); border-radius: 16px; }
        .detail-head { display: flex; align-items: center; gap: 12px; margin-bottom: 10px; }
        .detail-icon {
            width: 36px; height: 36px; border-radius: 999px; display: grid; place-items: center;
            background: #eff6ff; color: #2563eb; flex-shrink: 0;
        }
        [data-theme="dark"] .detail-icon { background: rgba(59,130,246,.14); color: #60a5fa; }
        .detail-icon svg { width: 18px; height: 18px; }
        .detail-title { margin: 0; font-size: 14px; font-weight: 600; color: var(--text); }
        .detail-block p { margin: 0; font-size: 13px; line-height: 1.75; color: var(--muted); }

        .footer { padding: 6px 0 0; display: flex; align-items: center; justify-content: center; font-size: 12px; color: var(--muted); text-align: center; }

        @media (prefers-reduced-motion: no-preference) {
            .card { animation: card-enter 320ms cubic-bezier(0.22, 1, 0.36, 1) both; }
            .hero { animation: fade-rise 360ms cubic-bezier(0.22, 1, 0.36, 1) 40ms both; }
            .domain-card { animation: fade-rise 360ms cubic-bezier(0.22, 1, 0.36, 1) 120ms both; }
            .details { animation: fade-rise 360ms cubic-bezier(0.22, 1, 0.36, 1) 190ms both; }
            .status-icon { animation: icon-settle 420ms cubic-bezier(0.22, 1, 0.36, 1) 60ms both; }
            @keyframes card-enter { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
            @keyframes fade-rise { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: translateY(0); } }
            @keyframes icon-settle { from { opacity: 0; transform: scale(0.96); } to { opacity: 1; transform: scale(1); } }
            @keyframes domain-emphasis { 0% { opacity: 0; } 20% { opacity: 1; } 80% { opacity: 1; } 100% { opacity: 0; } }
        }

        @media (max-width: 720px) {
            .card { padding: 32px 28px; }
            .hero { flex-direction: column; gap: 16px; }
            .details { grid-template-columns: 1fr; }
        }
        @media (max-width: 480px) {
            .page { width: min(1120px, calc(100% - 28px)); padding-top: 20px; }
            .brand-kicker { display: none; }
            .brand-title { margin-top: 0; font-size: 11px; line-height: 1.35; }
            main { padding: 24px 0; }
            .card { padding: 28px 22px; border-radius: 24px; }
            .lead { font-size: 14px; }
            .domain-card { padding: 16px; }
            .detail-block { padding: 18px; }
        }
    </style>
</head>
<body>
    <div class="page">
        <header class="site-header">
            <a class="brand" href="{{ url('/') }}" aria-label="Southern Leyte State University, Learning Commons and Library Services">
                <div class="brand-logo"><img src="{{ asset('image/library_logo.jpg') }}" alt="Southern Leyte State University logo"></div>
                <div class="brand-text">
                    <p class="brand-kicker">Southern Leyte State University</p>
                    <p class="brand-title">Learning Commons and Library Services</p>
                </div>
            </a>
            <button class="icon-btn" type="button" id="theme-toggle" aria-label="Switch to dark mode" title="Toggle theme">
                <svg class="theme-icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
                <svg class="theme-icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>
            </button>
        </header>

        <main>
            <section class="card" aria-labelledby="blocked-title">
                <div class="hero">
                    <div class="status-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="9"/>
                            <path d="m8.5 8.5 7 7M15.5 8.5l-7 7"/>
                        </svg>
                    </div>
                    <div class="hero-copy">
                        <p class="eyebrow"><span class="eyebrow-dot" aria-hidden="true"></span>Restricted Website</p>
                        <h1 id="blocked-title">{{ $title }}</h1>
                        <p class="lead">{{ $message }}</p>
                    </div>
                </div>

                <div class="domain-card">
                    <span class="domain-label">Requested domain</span>
                    <span class="domain-value {{ empty($domain) ? 'domain-empty' : '' }}" id="domainValue">{{ !empty($domain) ? $domain : 'This website' }}</span>
                </div>

                <div class="details">
                    <div class="detail-block">
                        <div class="detail-head">
                            <div class="detail-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 22s8-4 8-10V7l-8-4-8 4v5c0 6 8 10 8 10Z"/>
                                    <path d="m9 12 2 2 4-5"/>
                                </svg>
                            </div>
                            <p class="detail-title">Why this happens</p>
                        </div>
                        <p>Some websites are restricted to help maintain a safe and appropriate browsing environment.</p>
                    </div>

                    <div class="detail-block">
                        <div class="detail-head">
                            <div class="detail-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="9"/>
                                    <path d="M9.5 9a2.8 2.8 0 0 1 5 .8c0 1.8-2.5 2.2-2.5 4.2"/>
                                    <circle cx="12" cy="16.5" r=".7" fill="currentColor" stroke="none"/>
                                </svg>
                            </div>
                            <p class="detail-title">Need access?</p>
                        </div>
                        <p>If you need this website for academic purposes, please ask the librarian or lab administrator for assistance.</p>
                    </div>
                </div>
            </section>
        </main>

        <footer class="footer">
            <div>&copy; <span id="footer-year">{{ date('Y') }}</span> SLSU - Learning Commons and Library Services</div>
        </footer>
    </div>

    <script>
        (function () {
            var storageKey = "olh-blocked-theme";
            var root = document.documentElement;
            var toggle = document.getElementById("theme-toggle");
            var meta = document.querySelector('meta[name="theme-color"]');

            function getPreferredTheme() {
                var saved = localStorage.getItem(storageKey);
                if (saved === "dark" || saved === "light") return saved;
                return window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light";
            }

            function applyTheme(theme) {
                root.setAttribute("data-theme", theme);
                var dark = theme === "dark";
                toggle.setAttribute("aria-label", dark ? "Switch to light mode" : "Switch to dark mode");
                toggle.setAttribute("title", dark ? "Switch to light mode" : "Switch to dark mode");
                if (meta) meta.setAttribute("content", dark ? "#0b1220" : "#ffffff");
            }

            applyTheme(getPreferredTheme());

            toggle.addEventListener("click", function () {
                var next = root.getAttribute("data-theme") === "dark" ? "light" : "dark";
                localStorage.setItem(storageKey, next);
                applyTheme(next);
            });

            var domainCard = document.querySelector(".domain-card");
            var reduceMotion = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;

            function scheduleDomainEmphasis() {
                if (!domainCard || reduceMotion) return;
                var delay = 7000 + Math.floor(Math.random() * 6000);
                window.setTimeout(function () {
                    domainCard.classList.remove("is-emphasis");
                    void domainCard.offsetWidth;
                    domainCard.classList.add("is-emphasis");
                    scheduleDomainEmphasis();
                }, delay);
            }

            if (domainCard && !reduceMotion) {
                window.setTimeout(function () {
                    domainCard.classList.add("is-emphasis");
                    window.setTimeout(function () { domainCard.classList.remove("is-emphasis"); }, 1300);
                    scheduleDomainEmphasis();
                }, 2200);
            }
        })();
    </script>
</body>
</html>
