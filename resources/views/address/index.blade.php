<!doctype html>
<html lang="sw">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0f5f2c">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Anwani ya Kidijitali | Tanzania</title>
    <link rel="preconnect" href="https://unpkg.com">
    <link rel="preconnect" href="https://tile.openstreetmap.org">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <style>
        /* ---------- Design system ---------- */
        :root {
            --green: #16803a;
            --green-dark: #0f5f2c;
            --green-soft: #eaf6ee;
            --blue: #1473e6;
            --blue-dark: #095bb9;
            --blue-soft: #eaf3ff;
            --ink: #17251c;
            --muted: #607066;
            --line: #dce6df;
            --background: #f4f7f5;
            --white: #ffffff;
            --danger: #bd2c2c;
            --shadow: 0 14px 38px rgba(22, 55, 34, .10);
            --radius: 20px;
        }

        * { box-sizing: border-box; }

        html { scroll-behavior: smooth; }

        body {
            margin: 0;
            min-width: 320px;
            overflow-x: hidden;
            color: var(--ink);
            background:
                radial-gradient(circle at 10% 0%, rgba(22, 128, 58, .10), transparent 25rem),
                var(--background);
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            line-height: 1.5;
        }

        button { font: inherit; }

        button:focus-visible, a:focus-visible {
            outline: 3px solid rgba(20, 115, 230, .35);
            outline-offset: 3px;
        }

        .site-header {
            color: white;
            background: linear-gradient(125deg, var(--green-dark), var(--green));
            box-shadow: 0 8px 28px rgba(15, 95, 44, .18);
        }

        .header-inner, .app-shell {
            width: min(1180px, calc(100% - 32px));
            margin-inline: auto;
        }

        .header-inner {
            min-height: 106px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            padding-block: 20px;
        }

        .brand { display: flex; align-items: center; gap: 15px; }

        .brand-mark {
            width: 58px;
            height: 58px;
            flex: 0 0 58px;
            display: grid;
            place-items: center;
            border: 2px solid rgba(255, 255, 255, .8);
            border-radius: 50%;
            background: rgba(255, 255, 255, .14);
            font-weight: 900;
            font-size: 1.2rem;
            letter-spacing: .08em;
        }

        .brand h1 { margin: 0; font-size: clamp(1.35rem, 3vw, 2rem); line-height: 1.15; }
        .brand p { margin: 5px 0 0; color: rgba(255,255,255,.82); font-size: .95rem; }

        .country-pill {
            padding: 8px 14px;
            border: 1px solid rgba(255,255,255,.3);
            border-radius: 999px;
            color: rgba(255,255,255,.92);
            background: rgba(255,255,255,.1);
            font-size: .85rem;
            font-weight: 700;
        }

        .site-nav { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; }
        .site-nav a, .site-nav button { color: white; background: none; border: 0; cursor: pointer; font: inherit; font-weight: 700; text-decoration: none; }
        .site-nav-user { color: rgba(255,255,255,.85); font-size: .82rem; }

        .app-shell { padding-block: 28px 42px; }

        .instruction-card, .map-card, .result-card {
            border: 1px solid rgba(220,230,223,.9);
            border-radius: var(--radius);
            background: var(--white);
            box-shadow: var(--shadow);
        }

        .instruction-card {
            display: grid;
            grid-template-columns: auto 1fr;
            gap: 16px;
            padding: 20px 22px;
            margin-bottom: 20px;
        }

        .instruction-icon {
            width: 44px;
            height: 44px;
            display: grid;
            place-items: center;
            border-radius: 13px;
            color: var(--green-dark);
            background: var(--green-soft);
            font-weight: 900;
        }

        .instruction-card h2 { margin: 0 0 9px; font-size: 1.05rem; }
        .instruction-card ol { margin: 0; padding-left: 20px; color: var(--muted); }
        .instruction-card li + li { margin-top: 3px; }

        .map-card { overflow: hidden; }

        .map-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 16px 18px;
        }

        .map-toolbar-copy strong { display: block; font-size: 1rem; }
        .map-toolbar-copy span { color: var(--muted); font-size: .86rem; }

        .gps-group { text-align: right; }

        .btn {
            min-height: 44px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            border: 0;
            border-radius: 12px;
            padding: 10px 16px;
            cursor: pointer;
            font-weight: 800;
            transition: transform .18s ease, box-shadow .18s ease, background .18s ease;
        }

        .btn:hover:not(:disabled) { transform: translateY(-1px); }
        .btn:active:not(:disabled) { transform: translateY(0); }
        .btn:disabled { cursor: wait; opacity: .72; }

        .btn-gps {
            color: white;
            background: var(--blue);
            box-shadow: 0 8px 20px rgba(20,115,230,.24);
        }

        .btn-gps:hover:not(:disabled) { background: var(--blue-dark); }

        .gps-notice {
            display: block;
            max-width: 310px;
            margin-top: 6px;
            color: var(--muted);
            font-size: .72rem;
        }

        .search-panel { position: relative; padding: 0 18px 16px; }

        .search-form { display: flex; gap: 10px; }

        .search-input {
            min-width: 0;
            flex: 1;
            min-height: 46px;
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 10px 14px;
            color: var(--ink);
            background: #fbfdfb;
            font: inherit;
        }

        .search-input:focus { outline: 3px solid rgba(22, 128, 58, .18); border-color: var(--green); }
        .btn-search { color: white; background: var(--green); }
        .btn-search:hover:not(:disabled) { background: var(--green-dark); }
        .search-spinner { display: none; }
        .is-searching .search-spinner { display: inline-block; }
        .is-searching .search-icon { display: none; }

        .search-results {
            position: absolute;
            top: calc(100% - 10px);
            right: 18px;
            left: 18px;
            z-index: 700;
            display: grid;
            gap: 1px;
            overflow: hidden;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: var(--line);
            box-shadow: 0 14px 30px rgba(22, 55, 34, .16);
        }

        .search-results[hidden] { display: none; }
        .search-result { display: grid; gap: 2px; border: 0; padding: 12px 14px; text-align: left; color: var(--ink); background: white; cursor: pointer; }
        .search-result:hover, .search-result:focus-visible { background: var(--green-soft); }
        .search-result strong { font-size: .9rem; }
        .search-result span { color: var(--muted); font-size: .78rem; }

        .geocoder-status { display: block; min-height: 18px; margin-top: 6px; color: var(--muted); font-size: .75rem; }
        .geocoder-status.ready { color: var(--green); }
        .geocoder-status.error { color: var(--danger); }

        .address-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .full-width { grid-column: 1 / -1; }
        .place-description { margin: 0 0 18px; padding: 12px 14px; border-left: 3px solid var(--green); color: var(--muted); background: #fbfdfb; font-size: .86rem; }
        .place-description strong { display: block; margin-bottom: 3px; color: var(--ink); font-size: .76rem; }
        .secondary-actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 10px; }
        .btn-secondary { color: var(--green-dark); background: #f0f6f1; }
        .registration-bar { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin-top: 18px; }
        .btn-register { color: white; background: var(--green); }
        .btn-register:hover:not(:disabled) { background: var(--green-dark); }
        .registration-status { display: inline-flex; padding: 5px 9px; border-radius: 999px; color: var(--muted); background: #eef2ef; font-size: .72rem; font-weight: 900; }
        .registration-status.registered { color: var(--green-dark); background: var(--green-soft); }
        .verification-badge { display: inline-flex; margin-left: 6px; padding: 5px 9px; border-radius: 999px; color: var(--muted); background: #eef2ef; font-size: .72rem; font-weight: 900; }
        .verification-badge.verified { color: var(--green-dark); background: var(--green-soft); }
        .verification-badge.pending { color: #805400; background: #fff5d8; }
        .registered-meta { margin: 12px 0 0; color: var(--muted); font-size: .78rem; }
        .auth-prompt { display: none; gap: 10px; align-items: center; margin-top: 10px; color: var(--danger); font-size: .82rem; }
        .auth-prompt.visible { display: flex; }
        .auth-prompt a { color: var(--green-dark); font-weight: 800; }
        .qr-modal { position: fixed; inset: 0; z-index: 2500; display: grid; place-items: center; padding: 20px; background: rgba(23, 37, 28, .55); }
        .qr-modal[hidden] { display: none; }
        .qr-dialog { width: min(360px, 100%); padding: 24px; border-radius: 16px; text-align: center; background: white; box-shadow: var(--shadow); }
        .qr-dialog h2 { margin: 0 0 14px; font-size: 1.1rem; }
        #qrCanvas { max-width: 100%; margin: 0 auto 12px; }
        .qr-code-label { display: block; color: var(--green); font-weight: 900; }
        .address-lookup { display: flex; gap: 10px; margin-top: 12px; }
        .address-lookup input { min-width: 0; flex: 1; min-height: 42px; border: 1px solid var(--line); border-radius: 10px; padding: 8px 12px; }

        .spinner {
            width: 16px;
            height: 16px;
            display: none;
            border: 2px solid rgba(255,255,255,.45);
            border-top-color: white;
            border-radius: 50%;
            animation: spin .8s linear infinite;
        }

        .is-loading .spinner { display: inline-block; }
        .is-loading .gps-icon { display: none; }
        @keyframes spin { to { transform: rotate(360deg); } }

        .map-wrap { position: relative; }

        #map {
            width: 100%;
            height: 500px;
            min-height: 400px;
            overflow: hidden;
            background: #dfe9e2;
            z-index: 1;
        }

        .map-loading {
            position: absolute;
            inset: 0;
            z-index: 600;
            display: grid;
            place-items: center;
            color: var(--green-dark);
            background: rgba(244, 247, 245, .72);
            font-weight: 800;
            pointer-events: none;
            transition: opacity .25s ease, visibility .25s ease;
        }

        .map-loading[hidden] { display: grid; opacity: 0; visibility: hidden; }

        .map-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 5px;
            color: var(--muted);
            font-size: .72rem;
            font-weight: 800;
        }

        .map-status::before {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: currentColor;
            content: "";
        }

        .map-status.ready { color: var(--green); }
        .map-status.network-error { color: var(--danger); }

        .crosshair {
            position: absolute;
            top: 50%;
            left: 50%;
            z-index: 500;
            width: 24px;
            height: 24px;
            border: 2px solid rgba(15,95,44,.7);
            border-radius: 50%;
            transform: translate(-50%, -50%);
            pointer-events: none;
            box-shadow: 0 0 0 4px rgba(255,255,255,.7);
            opacity: .65;
        }

        .crosshair::before, .crosshair::after {
            content: "";
            position: absolute;
            background: rgba(15,95,44,.8);
        }

        .crosshair::before { width: 2px; height: 32px; top: -6px; left: 9px; }
        .crosshair::after { width: 32px; height: 2px; top: 9px; left: -6px; }

        .result-card { margin-top: 20px; padding: clamp(20px, 4vw, 30px); }

        .empty-state {
            min-height: 150px;
            display: grid;
            place-items: center;
            text-align: center;
            color: var(--muted);
        }

        .empty-state-icon {
            width: 52px;
            height: 52px;
            display: grid;
            place-items: center;
            margin: 0 auto 10px;
            border-radius: 50%;
            color: var(--green);
            background: var(--green-soft);
            font-size: 1.4rem;
        }

        .result-content[hidden], .empty-state[hidden] { display: none; }

        .result-heading {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            margin-bottom: 22px;
        }

        .type-badge {
            display: inline-flex;
            margin-bottom: 7px;
            padding: 5px 10px;
            border-radius: 999px;
            color: var(--green-dark);
            background: var(--green-soft);
            font-size: .72rem;
            font-weight: 900;
            letter-spacing: .08em;
        }

        .result-content.live .type-badge { color: var(--blue-dark); background: var(--blue-soft); }
        .result-heading h2 { margin: 0; font-size: 1.1rem; }

        .address-value {
            margin: 5px 0 0;
            color: var(--green);
            font-size: clamp(1.75rem, 5vw, 2.7rem);
            font-weight: 900;
            letter-spacing: .025em;
            overflow-wrap: anywhere;
        }

        .result-content.live .address-value { color: var(--blue); }

        .details-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 18px;
        }

        .detail {
            min-width: 0;
            padding: 14px;
            border: 1px solid var(--line);
            border-radius: 13px;
            background: #fbfdfb;
        }

        .detail-label { display: block; margin-bottom: 4px; color: var(--muted); font-size: .76rem; font-weight: 700; }
        .detail-value { display: block; font-family: ui-monospace, SFMono-Regular, Consolas, monospace; font-size: .94rem; overflow-wrap: anywhere; }

        .copy-actions { display: flex; flex-wrap: wrap; gap: 10px; }

        .btn-copy { color: var(--green-dark); background: var(--green-soft); }
        .btn-copy:hover { background: #dcefe2; }
        .btn-copy-all { color: white; background: var(--green); }
        .btn-copy-all:hover { background: var(--green-dark); }

        .disclaimer {
            margin: 20px 0 0;
            padding-top: 16px;
            border-top: 1px solid var(--line);
            color: var(--muted);
            font-size: .8rem;
        }

        .error-message {
            display: none;
            margin: 14px 18px 18px;
            padding: 12px 14px;
            border: 1px solid #efc6c6;
            border-radius: 10px;
            color: var(--danger);
            background: #fff3f3;
            font-size: .88rem;
        }

        .error-message.visible { display: block; }

        .toast {
            position: fixed;
            left: 50%;
            bottom: 24px;
            z-index: 2000;
            max-width: calc(100% - 32px);
            padding: 11px 17px;
            border-radius: 999px;
            color: white;
            background: #163420;
            box-shadow: 0 12px 30px rgba(0,0,0,.22);
            font-weight: 800;
            transform: translate(-50%, 30px);
            opacity: 0;
            pointer-events: none;
            transition: opacity .2s ease, transform .2s ease;
        }

        .toast.visible { opacity: 1; transform: translate(-50%, 0); }

        .leaflet-popup-content { margin: 14px 16px; line-height: 1.45; }
        .popup-type { color: var(--muted); font-size: .72rem; font-weight: 900; letter-spacing: .06em; }
        .popup-code { margin: 3px 0 7px; color: var(--green); font-size: 1.08rem; font-weight: 900; }
        .popup-code.live { color: var(--blue); }
        .popup-coordinates { font-family: ui-monospace, SFMono-Regular, Consolas, monospace; font-size: .76rem; }

        @media (max-width: 700px) {
            .header-inner, .app-shell { width: min(100% - 20px, 1180px); }
            .header-inner { min-height: 92px; }
            .country-pill { display: none; }
            .site-nav { gap: 9px; font-size: .82rem; }
            .brand-mark { width: 50px; height: 50px; flex-basis: 50px; }
            .brand p { font-size: .82rem; }
            .app-shell { padding-block: 18px 30px; }
            .instruction-card { grid-template-columns: 1fr; padding: 17px; }
            .instruction-icon { display: none; }
            .map-toolbar { align-items: stretch; flex-direction: column; }
            .gps-group { text-align: left; }
            .btn-gps { width: 100%; }
            .gps-notice { max-width: none; }
            .search-form { flex-direction: column; }
            .btn-search { width: 100%; }
            #map { height: 400px; }
            .result-heading { flex-direction: column; }
            .details-grid { grid-template-columns: 1fr; }
            .copy-actions .btn { width: 100%; }
            .secondary-actions .btn { width: 100%; }
            .address-grid { grid-template-columns: 1fr; }
            .address-lookup { flex-direction: column; }
        }

        @media (min-width: 701px) and (max-width: 1024px) {
            #map { height: 460px; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { scroll-behavior: auto !important; transition: none !important; }
        }
    </style>
</head>
<body>
    <!-- ---------- Header ---------- -->
    <header class="site-header">
        <div class="header-inner">
            <div class="brand">
                <div class="brand-mark" aria-hidden="true">TZ</div>
                <div>
                    <h1>Anwani ya Kidijitali</h1>
                    <p>Pata anwani ya eneo lako kwa urahisi</p>
                </div>
            </div>
            <div class="site-nav">
                <a href="{{ url('/') }}">Nyumbani</a>
                <a href="#searchInput">Tafuta Anwani</a>
                @auth
                    <a href="{{ route('my-addresses') }}">Anwani Zangu</a>
                    <a href="{{ route('account.security') }}">Usalama</a>
                    @if(auth()->user()->isAdmin()) <a href="{{ route('admin.dashboard') }}">Admin</a> @endif
                    <span class="site-nav-user">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Toka</button></form>
                @else
                    <a href="{{ route('login') }}">Ingia</a>
                    <a href="{{ route('register') }}">Jisajili</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="app-shell">
        @auth
            @if(!auth()->user()->phone)<div class="error-message visible">Ongeza namba yako ya simu ili kuthibitisha akaunti yako. <a href="{{ route('account.security') }}">Ongeza Namba</a></div>@endif
        @endauth
        <!-- ---------- Instructions ---------- -->
        <section class="instruction-card" aria-labelledby="instructions-title">
            <div class="instruction-icon" aria-hidden="true">i</div>
            <div>
                <h2 id="instructions-title">Jinsi ya kupata anwani yako</h2>
                <ol>
                    <li>Sogeza ramani mpaka kwenye nyumba yako.</li>
                    <li>Bonyeza nyumba yako kwenye ramani.</li>
                    <li>Anwani yako ya kidijitali itatengenezwa.</li>
                    <li>Au tumia “Niletee Nilipo Sasa” kupata eneo lako kwa GPS.</li>
                </ol>
            </div>
        </section>

        <!-- ---------- Map ---------- -->
        <section class="map-card" aria-label="Ramani ya kuchagua eneo">
            <div class="map-toolbar">
                <div class="map-toolbar-copy">
                    <strong>Chagua nyumba yako</strong>
                    <span>Bonyeza sehemu yoyote kwenye ramani kutengeneza anwani.</span>
                    <span class="map-status" id="mapStatus" aria-live="polite">Ramani: Inapakia</span>
                </div>
                <div class="gps-group">
                    <button class="btn btn-gps" id="gpsButton" type="button">
                        <span class="gps-icon" aria-hidden="true">⌖</span>
                        <span class="spinner" aria-hidden="true"></span>
                        <span id="gpsButtonText">Niletee Nilipo Sasa</span>
                    </button>
                    <small class="gps-notice">GPS inaweza kuhitaji HTTPS au localhost kulingana na browser.</small>
                </div>
            </div>
            <div class="search-panel">
                <form class="search-form" id="searchForm" role="search">
                    <input class="search-input" id="searchInput" type="search" placeholder="Tafuta eneo, mtaa, kata au barabara..." autocomplete="off">
                    <button class="btn btn-search" id="searchButton" type="submit">
                        <span class="search-icon" aria-hidden="true">⌕</span>
                        <span class="spinner search-spinner" aria-hidden="true"></span>
                        <span id="searchButtonText">Tafuta</span>
                    </button>
                </form>
                <div class="search-results" id="searchResults" role="listbox" hidden></div>
                <div class="address-lookup">
                    <input id="addressLookupInput" type="search" placeholder="TZ-DAR-KIN-7F4A" autocomplete="off" aria-label="Tafuta Anwani ya Kidijitali">
                    <button class="btn btn-secondary" id="addressLookupButton" type="button">Tafuta Anwani</button>
                </div>
            </div>
            <div class="map-wrap">
                <div id="map" role="application" aria-label="Ramani ya OpenStreetMap ya Dar es Salaam"></div>
                <div class="map-loading" id="mapLoading">Inapakia ramani...</div>
                <div class="crosshair" aria-hidden="true"></div>
            </div>
            <div class="error-message" id="errorMessage" role="alert"></div>
        </section>

        <!-- ---------- Result card ---------- -->
        <section class="result-card" aria-live="polite" aria-labelledby="result-title">
            <div class="empty-state" id="emptyState">
                <div>
                    <div class="empty-state-icon" aria-hidden="true">⌖</div>
                    <strong>Chagua eneo lako kwenye ramani au tumia GPS.</strong>
                </div>
            </div>

            <div class="result-content" id="resultContent" hidden>
                <div class="result-heading">
                    <div>
                        <span class="type-badge" id="locationType">STATIC ADDRESS</span>
                        <h2 id="result-title">ANWANI YAKO YA KIDIJITALI</h2>
                        <p class="address-value" id="addressValue">—</p>
                    </div>
                </div>

                <div class="details-grid">
                    <div class="detail">
                        <span class="detail-label">Latitude</span>
                        <strong class="detail-value" id="latitudeValue">—</strong>
                    </div>
                    <div class="detail">
                        <span class="detail-label">Longitude</span>
                        <strong class="detail-value" id="longitudeValue">—</strong>
                    </div>
                    <div class="detail" id="regionDetail">
                        <span class="detail-label">Mkoa</span>
                        <strong class="detail-value" id="regionValue">Haijapatikana</strong>
                    </div>
                    <div class="detail" id="districtDetail">
                        <span class="detail-label">Wilaya / Manispaa</span>
                        <strong class="detail-value" id="districtValue">Haijapatikana</strong>
                    </div>
                    <div class="detail" id="wardDetail">
                        <span class="detail-label">Kata / Eneo</span>
                        <strong class="detail-value" id="wardValue">Haijapatikana</strong>
                    </div>
                    <div class="detail" id="neighbourhoodDetail">
                        <span class="detail-label">Mtaa / Kitongoji</span>
                        <strong class="detail-value" id="neighbourhoodValue">Haijapatikana</strong>
                    </div>
                    <div class="detail">
                        <span class="detail-label">Barabara</span>
                        <strong class="detail-value" id="roadValue">Haijapatikana</strong>
                    </div>
                    <div class="detail">
                        <span class="detail-label">Postikodi</span>
                        <strong class="detail-value" id="postcodeValue">Haijapatikana</strong>
                    </div>
                    <div class="detail" id="accuracyDetail" hidden>
                        <span class="detail-label">GPS Accuracy</span>
                        <strong class="detail-value" id="accuracyValue">—</strong>
                    </div>
                </div>

                <p class="place-description" id="placeDescription" hidden><strong>Maelezo ya Eneo</strong><span id="displayNameValue"></span></p>

                <div class="copy-actions">
                    <button class="btn btn-copy" id="copyAddressButton" type="button">Nakili Anwani</button>
                    <button class="btn btn-copy" id="copyCoordinatesButton" type="button">Nakili Coordinates</button>
                    <button class="btn btn-copy-all" id="copyAllButton" type="button">Nakili Taarifa Zote</button>
                </div>
                <div class="secondary-actions">
                    <button class="btn btn-secondary" id="shareButton" type="button">Shiriki Anwani</button>
                    <button class="btn btn-secondary" id="openMapButton" type="button">Fungua kwenye Ramani</button>
                    <button class="btn btn-secondary" id="qrButton" type="button" hidden>QR Code</button>
                    <button class="btn btn-secondary" id="copyLinkButton" type="button" hidden>Nakili Link</button>
                    <a class="btn btn-secondary" id="certificateButton" href="#" hidden>Pakua Cheti cha Anwani</a>
                </div>
                <div class="registration-bar">
                    <button class="btn btn-register" id="registerButton" type="button">Sajili Anwani</button>
                    <span class="registration-status" id="registrationStatus">HAIJASAJILIWA</span>
                    <span class="verification-badge" id="verificationBadge" hidden></span>
                </div>
                <div class="registration-bar"><button class="btn btn-secondary" id="claimButton" type="button" hidden>Dai Anwani Hii</button></div>
                <div class="auth-prompt" id="authPrompt">Ingia au jisajili ili kuhifadhi anwani hii. <a href="{{ route('login') }}">Ingia</a><a href="{{ route('register') }}">Jisajili</a></div>
                <p class="registered-meta" id="registeredMeta"></p>

                <span class="geocoder-status" id="geocoderStatus" aria-live="polite"></span>
                <p class="disclaimer">Toleo la MVP: Anwani hii imetengenezwa kwa majaribio na bado haijasajiliwa kwenye kanzidata rasmi ya taifa. Taarifa za majina ya maeneo zinategemea data ya OpenStreetMap katika toleo hili la majaribio. Eneo lako hutumika kutengeneza anwani unapoomba huduma hii; GPS coordinates hazihifadhiwi kwenye kanzidata.</p>
            </div>
        </section>
    </main>

    <div class="toast" id="toast" role="status">Imenakiliwa!</div>
    <div class="qr-modal" id="qrModal" hidden role="dialog" aria-modal="true" aria-labelledby="qrTitle">
        <div class="qr-dialog">
            <h2 id="qrTitle">QR Code</h2>
            <div id="qrCanvas" aria-label="QR Code"></div>
            <span class="qr-code-label" id="qrCodeLabel"></span>
            <p>Scan kupata eneo hili</p>
            <div class="secondary-actions">
                <button class="btn btn-secondary" id="downloadQrButton" type="button">Pakua QR</button>
                <button class="btn btn-secondary" id="closeQrButton" type="button">Funga</button>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        'use strict';

        /* ---------- Configuration ---------- */
        // Public Nominatim is for this local MVP only; production needs a suitable service or self-hosted instance.
        const GEOCODER_CONFIG = {
            provider: 'nominatim',
            baseUrl: 'https://nominatim.openstreetmap.org',
            developmentOnly: true
        };

        /* ---------- Map initialization ---------- */
        const DAR_ES_SALAAM = [-6.7924, 39.2083];
        let map = null;
        let activeMarker = null;
        let mapHasLoadedTiles = false;

        const mapElement = document.getElementById('map');
        const mapLoading = document.getElementById('mapLoading');
        const mapStatus = document.getElementById('mapStatus');

        function setMapStatus(message, state = '') {
            mapStatus.textContent = message;
            mapStatus.className = `map-status${state ? ` ${state}` : ''}`;
        }

        function invalidateMapSize() {
            if (!map) return;
            window.requestAnimationFrame(() => map.invalidateSize());
        }

        function initializeMap() {
            if (map) {
                invalidateMapSize();
                return;
            }

            if (typeof L === 'undefined') {
                mapLoading.hidden = true;
                setMapStatus('Ramani: Tatizo la Mtandao', 'network-error');
                showError('Ramani imeshindwa kupakia. Tafadhali hakikisha una internet kisha jaribu tena.');
                return;
            }

            map = L.map(mapElement, {
                zoomControl: true,
                attributionControl: true
            }).setView(DAR_ES_SALAAM, 13);

            const tileLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors'
            });

            tileLayer.on('load', () => {
                mapHasLoadedTiles = true;
                mapLoading.hidden = true;
                setMapStatus('Ramani: Tayari', 'ready');
                hideError();
                invalidateMapSize();
            });
            tileLayer.on('tileerror', event => {
                console.warn('OpenStreetMap tile failed to load:', event.coords);
                setMapStatus('Ramani: Tatizo la Mtandao', 'network-error');
                showError('Ramani haijafanikiwa kupakia. Angalia internet yako.');
            });
            tileLayer.addTo(map);

            map.on('click', event => {
                setSelectedLocation(event.latlng.lat, event.latlng.lng, 'static');
            });

            invalidateMapSize();
            window.setTimeout(invalidateMapSize, 200);
            window.setTimeout(invalidateMapSize, 800);
            window.setTimeout(() => {
                if (!mapHasLoadedTiles) mapLoading.hidden = true;
            }, 8000);
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initializeMap, { once: true });
        } else {
            window.setTimeout(initializeMap, 0);
        }

        let selectedLocation = null;
        let toastTimer = null;

        const gpsButton = document.getElementById('gpsButton');
        const gpsButtonText = document.getElementById('gpsButtonText');
        const errorMessage = document.getElementById('errorMessage');
        const emptyState = document.getElementById('emptyState');
        const resultContent = document.getElementById('resultContent');
        const locationType = document.getElementById('locationType');
        const addressValue = document.getElementById('addressValue');
        const latitudeValue = document.getElementById('latitudeValue');
        const longitudeValue = document.getElementById('longitudeValue');
        const accuracyDetail = document.getElementById('accuracyDetail');
        const accuracyValue = document.getElementById('accuracyValue');
        const toast = document.getElementById('toast');
        const searchForm = document.getElementById('searchForm');
        const searchInput = document.getElementById('searchInput');
        const searchButton = document.getElementById('searchButton');
        const searchButtonText = document.getElementById('searchButtonText');
        const searchResults = document.getElementById('searchResults');
        const geocoderStatus = document.getElementById('geocoderStatus');
        const regionValue = document.getElementById('regionValue');
        const districtValue = document.getElementById('districtValue');
        const wardValue = document.getElementById('wardValue');
        const neighbourhoodValue = document.getElementById('neighbourhoodValue');
        const roadValue = document.getElementById('roadValue');
        const postcodeValue = document.getElementById('postcodeValue');
        const placeDescription = document.getElementById('placeDescription');
        const displayNameValue = document.getElementById('displayNameValue');
        const shareButton = document.getElementById('shareButton');
        const openMapButton = document.getElementById('openMapButton');
        const qrButton = document.getElementById('qrButton');
        const copyLinkButton = document.getElementById('copyLinkButton');
        const certificateButton = document.getElementById('certificateButton');
        const registerButton = document.getElementById('registerButton');
        const registrationStatus = document.getElementById('registrationStatus');
        const registeredMeta = document.getElementById('registeredMeta');
        const authPrompt = document.getElementById('authPrompt');
        const verificationBadge = document.getElementById('verificationBadge');
        const claimButton = document.getElementById('claimButton');
        const addressLookupInput = document.getElementById('addressLookupInput');
        const addressLookupButton = document.getElementById('addressLookupButton');
        const qrModal = document.getElementById('qrModal');
        const qrCanvas = document.getElementById('qrCanvas');
        const qrCodeLabel = document.getElementById('qrCodeLabel');
        const downloadQrButton = document.getElementById('downloadQrButton');
        const closeQrButton = document.getElementById('closeQrButton');
        const SHARED_DIGITAL_ADDRESS = @json($sharedDigitalAddress ?? null);
        const IS_AUTHENTICATED = @json(auth()->check());
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').content;

        /* ---------- Application state ---------- */
        const reverseGeocodeCache = new Map();
        let lastGeocodeRequestTime = 0;
        let geocodeRequestId = 0;
        let activeGeocodeController = null;
        let currentSearchController = null;
        let registeredAddress = null;

        /* ---------- Address generation ---------- */
        function generateCode(length = 4) {
            const characters = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
            const randomValues = new Uint32Array(length);

            if (window.crypto && window.crypto.getRandomValues) {
                window.crypto.getRandomValues(randomValues);
            } else {
                for (let index = 0; index < length; index += 1) {
                    randomValues[index] = Math.floor(Math.random() * characters.length);
                }
            }

            return Array.from(randomValues, value => characters[value % characters.length]).join('');
        }

        function generateStaticAddress(suffix = generateCode(4), address = null) {
            const prefix = getAreaPrefix(address);
            return `TZ-DAR-${prefix ? `${prefix}-` : ''}${suffix}`;
        }

        function generateLiveAddress(suffix = generateCode(4)) {
            return `LIVE-TZ-${suffix}`;
        }

        function escapeHtml(value) {
            return String(value)
                .replaceAll('&', '&amp;')
                .replaceAll('<', '&lt;')
                .replaceAll('>', '&gt;')
                .replaceAll('"', '&quot;')
                .replaceAll("'", '&#039;');
        }

        function getAreaPrefix(address) {
            const district = String(address?.district || '').toLowerCase();
            const prefixes = {
                kinondoni: 'KIN',
                ilala: 'ILA',
                temeke: 'TEM',
                ubungo: 'UBG',
                kigamboni: 'KIG'
            };
            const match = Object.keys(prefixes).find(name => district.includes(name));
            return match ? prefixes[match] : '';
        }

        function normalizeAddress(address = {}) {
            const first = (...keys) => keys.map(key => address[key]).find(value => value !== undefined && value !== null && String(value).trim() !== '') || 'Haijapatikana';
            return {
                country: first('country'),
                countryCode: first('country_code'),
                region: first('state', 'region'),
                district: first('county', 'city_district', 'municipality', 'city', 'town'),
                ward: first('suburb', 'quarter', 'borough', 'village'),
                neighbourhood: first('neighbourhood', 'residential', 'hamlet', 'suburb'),
                road: first('road', 'street', 'pedestrian', 'path'),
                postcode: first('postcode')
            };
        }

        function getReverseCacheKey(latitude, longitude) {
            return `${Number(latitude).toFixed(5)},${Number(longitude).toFixed(5)}`;
        }

        function setGeocoderStatus(message, state = '') {
            geocoderStatus.textContent = message;
            geocoderStatus.className = `geocoder-status${state ? ` ${state}` : ''}`;
        }

        function buildGeocoderUrl(path, params) {
            const query = new URLSearchParams(params);
            return `${GEOCODER_CONFIG.baseUrl}${path}?${query.toString()}`;
        }

        async function requestGeocoder(url, controller) {
            const wait = Math.max(0, 1000 - (Date.now() - lastGeocodeRequestTime));
            if (wait) await new Promise(resolve => window.setTimeout(resolve, wait));
            lastGeocodeRequestTime = Date.now();
            const response = await fetch(url, {
                signal: controller?.signal,
                headers: { Accept: 'application/json' }
            });
            if (!response.ok) throw new Error(`Geocoder HTTP ${response.status}`);
            const data = await response.json();
            if (!data || (Array.isArray(data) && !data.length)) throw new Error('Invalid geocoder response');
            return data;
        }

        async function reverseGeocode(latitude, longitude, requestId) {
            const cacheKey = getReverseCacheKey(latitude, longitude);
            if (reverseGeocodeCache.has(cacheKey)) return reverseGeocodeCache.get(cacheKey);
            if (activeGeocodeController) activeGeocodeController.abort();
            activeGeocodeController = new AbortController();
            const url = buildGeocoderUrl('/reverse', {
                format: 'jsonv2', addressdetails: '1', lat: latitude, lon: longitude, zoom: '18'
            });
            const result = await requestGeocoder(url, activeGeocodeController);
            if (requestId !== geocodeRequestId) return null;
            const normalized = normalizeAddress(result.address);
            const geographic = { ...normalized, displayName: result.display_name || 'Haijapatikana' };
            reverseGeocodeCache.set(cacheKey, geographic);
            return geographic;
        }

        function applyGeographicData(location, geographic) {
            if (!geographic || location !== selectedLocation) return;
            location.geographic = geographic;
            if (location.type === 'static') location.address = generateStaticAddress(location.suffix, geographic);
            if (activeMarker) activeMarker.setPopupContent(buildPopup(location));
            updateResultCard();
            setGeocoderStatus('Eneo: Tayari', 'ready');
        }

        /* ---------- Location and result updates ---------- */
        function setSelectedLocation(latitude, longitude, type, accuracy = null) {
            const isLive = type === 'live';
            registeredAddress = null;
            const suffix = generateCode(4);
            geocodeRequestId += 1;
            if (activeGeocodeController) activeGeocodeController.abort();
            selectedLocation = {
                suffix,
                address: isLive ? generateLiveAddress(suffix) : generateStaticAddress(suffix),
                latitude: Number(latitude),
                longitude: Number(longitude),
                accuracy: accuracy !== null && accuracy !== undefined && Number.isFinite(Number(accuracy)) ? Math.round(Number(accuracy)) : null,
                type,
                geographic: null
            };

            if (!map) {
                showError('Ramani bado haijawa tayari. Tafadhali jaribu tena.');
                return;
            }

            if (activeMarker) {
                map.removeLayer(activeMarker);
            }

            activeMarker = L.marker([selectedLocation.latitude, selectedLocation.longitude]).addTo(map);
            activeMarker.bindPopup(buildPopup(selectedLocation)).openPopup();
            updateResultCard();
            hideError();
            setGeocoderStatus('Inatafuta taarifa za eneo...');
            const currentRequestId = geocodeRequestId;
            reverseGeocode(selectedLocation.latitude, selectedLocation.longitude, currentRequestId)
                .then(geographic => applyGeographicData(selectedLocation, geographic))
                .catch(error => {
                    if (error.name === 'AbortError' || currentRequestId !== geocodeRequestId) return;
                    setGeocoderStatus('Eneo: Tatizo la Mtandao', 'error');
                });
        }

        function buildPopup(location) {
            const isLive = location.type === 'live';
            const title = isLive ? 'Eneo lako la sasa' : 'Anwani yako';
            return `
                <div class="popup-type">${title.toUpperCase()}</div>
                <div class="popup-code${isLive ? ' live' : ''}">${escapeHtml(location.address)}</div>
                <div class="popup-coordinates">
                    Latitude: ${location.latitude.toFixed(6)}<br>
                    Longitude: ${location.longitude.toFixed(6)}
                </div>`;
        }

        function updateResultCard() {
            if (!selectedLocation) return;

            const isLive = selectedLocation.type === 'live';
            const geographic = selectedLocation.geographic || {};
            emptyState.hidden = true;
            resultContent.hidden = false;
            resultContent.classList.toggle('live', isLive);
            locationType.textContent = isLive ? 'LIVE LOCATION' : 'STATIC ADDRESS';
            addressValue.textContent = selectedLocation.address;
            latitudeValue.textContent = selectedLocation.latitude.toFixed(6);
            longitudeValue.textContent = selectedLocation.longitude.toFixed(6);
            regionValue.textContent = geographic.region || 'Haijapatikana';
            districtValue.textContent = geographic.district || 'Haijapatikana';
            wardValue.textContent = geographic.ward || 'Haijapatikana';
            neighbourhoodValue.textContent = geographic.neighbourhood || 'Haijapatikana';
            roadValue.textContent = geographic.road || 'Haijapatikana';
            postcodeValue.textContent = geographic.postcode || 'Haijapatikana';
            placeDescription.hidden = !geographic.displayName;
            displayNameValue.textContent = geographic.displayName || '';
            accuracyDetail.hidden = !isLive || selectedLocation.accuracy === null;
            accuracyValue.textContent = selectedLocation.accuracy === null ? '—' : `${selectedLocation.accuracy} m`;
            registerButton.disabled = !Number.isFinite(selectedLocation.latitude) || Boolean(registeredAddress);
            registrationStatus.textContent = registeredAddress ? 'IMESAJILIWA' : 'HAIJASAJILIWA';
            registrationStatus.classList.toggle('registered', Boolean(registeredAddress));
            registerButton.textContent = registeredAddress ? 'Anwani Imesajiliwa' : 'Sajili Anwani';
            const lifecycleText = registeredAddress?.lifecycle_status === 'archived' ? 'Anwani hii imehifadhiwa kwenye kumbukumbu.' : registeredAddress?.lifecycle_status === 'superseded' ? `Anwani hii imebadilishwa. Anwani mpya: ${registeredAddress.replacement_digital_address || 'haijapatikana'}` : '';
            registeredMeta.textContent = registeredAddress
                ? `${registeredAddress.label ? registeredAddress.label + ' | ' : ''}${registeredAddress.address_type_label || 'Makazi'} | ${String(registeredAddress.lifecycle_status || 'active').toUpperCase()} | Imesajiliwa: ${new Date(registeredAddress.created_at).toLocaleDateString('sw-TZ', { day: '2-digit', month: 'short', year: 'numeric' })}${registeredAddress.building_name ? ' | ' + registeredAddress.building_name : ''}${lifecycleText ? ' | ' + lifecycleText : ''}`
                : 'Anwani ya muda. Eneo lako halihifadhiwi mpaka uchague Sajili Anwani.';
            qrButton.hidden = !registeredAddress;
            copyLinkButton.hidden = !registeredAddress;
            const isVerified = registeredAddress?.verification_status === 'verified' && registeredAddress?.lifecycle_status === 'active';
            certificateButton.hidden = !isVerified;
            if (isVerified) certificateButton.href = `/a/${encodeURIComponent(registeredAddress.digital_address)}/certificate`;
            authPrompt.classList.remove('visible');
            const verificationStatus = registeredAddress?.verification_status || 'unverified';
            verificationBadge.hidden = !registeredAddress;
            verificationBadge.textContent = { verified: 'IMETHIBITISHWA', pending: 'INASUBIRI UTHIBITISHO', rejected: 'IMEKATALIWA', unverified: 'HAIJATHIBITISHWA' }[verificationStatus] || 'HAIJATHIBITISHWA';
            verificationBadge.className = `verification-badge${verificationStatus === 'verified' ? ' verified' : verificationStatus === 'pending' ? ' pending' : ''}`;
            claimButton.hidden = !registeredAddress || registeredAddress.ownership_status !== 'unclaimed' || registeredAddress.lifecycle_status !== 'active' || !IS_AUTHENTICATED;
        }

        /* ---------- Search ---------- */
        function setSearchLoading(isLoading) {
            searchButton.disabled = isLoading;
            searchButton.classList.toggle('is-searching', isLoading);
            searchButtonText.textContent = isLoading ? 'Inatafuta...' : 'Tafuta';
        }

        function clearSearchResults() {
            searchResults.replaceChildren();
            searchResults.hidden = true;
        }

        function renderSearchResults(results) {
            searchResults.replaceChildren();
            results.slice(0, 5).forEach(result => {
                const item = document.createElement('button');
                item.className = 'search-result';
                item.type = 'button';
                item.setAttribute('role', 'option');
                const title = document.createElement('strong');
                title.textContent = result.name || 'Eneo lililopatikana';
                const description = document.createElement('span');
                description.textContent = result.display_name || 'Haijapatikana';
                item.append(title, description);
                item.addEventListener('click', () => selectSearchResult(result));
                searchResults.append(item);
            });
            searchResults.hidden = results.length === 0;
        }

        async function searchLocation(event) {
            event.preventDefault();
            const query = searchInput.value.trim();
            if (!query) {
                clearSearchResults();
                showError('Tafadhali andika jina la eneo.');
                return;
            }
            clearSearchResults();
            hideError();
            setSearchLoading(true);
            setGeocoderStatus('Eneo: Inatafuta');
            if (currentSearchController) currentSearchController.abort();
            currentSearchController = new AbortController();
            const url = `${GEOCODER_CONFIG.baseUrl}/search?format=jsonv2&addressdetails=1&limit=5&countrycodes=tz&q=${encodeURIComponent(query)}`;
            try {
                const results = await requestGeocoder(url, currentSearchController);
                if (!Array.isArray(results) || results.length === 0) {
                    showError('Eneo halijapatikana. Jaribu jina lingine.');
                    setGeocoderStatus('Eneo: Haijapatikana', 'error');
                    return;
                }
                renderSearchResults(results);
                setGeocoderStatus('Eneo: Tayari', 'ready');
            } catch (error) {
                if (error.name !== 'AbortError') {
                    showError('Imeshindikana kutafuta eneo. Angalia internet yako.');
                    setGeocoderStatus('Eneo: Tatizo la Mtandao', 'error');
                }
            } finally {
                setSearchLoading(false);
            }
        }

        function selectSearchResult(result) {
            const latitude = Number(result.lat);
            const longitude = Number(result.lon);
            if (!Number.isFinite(latitude) || !Number.isFinite(longitude) || !map) {
                showError('Huduma ya kutafuta maeneo haipatikani kwa sasa.');
                return;
            }
            clearSearchResults();
            searchInput.value = result.display_name || result.name || '';
            map.setView([latitude, longitude], 16, { animate: true });
            setSelectedLocation(latitude, longitude, 'search');
        }

        searchForm.addEventListener('submit', searchLocation);
        document.addEventListener('click', event => {
            if (!searchForm.contains(event.target) && !searchResults.contains(event.target)) clearSearchResults();
        });

        /* ---------- Registration and registered-address lookup ---------- */
        function setRegisteredAddress(address) {
            registeredAddress = address;
            selectedLocation = {
                suffix: address.digital_address.split('-').pop(),
                address: address.digital_address,
                latitude: Number(address.latitude),
                longitude: Number(address.longitude),
                accuracy: address.gps_accuracy === null ? null : Number(address.gps_accuracy),
                type: address.source_type === 'gps' ? 'live' : 'static',
                geographic: {
                    region: address.region || 'Haijapatikana',
                    district: address.district || 'Haijapatikana',
                    ward: address.ward || 'Haijapatikana',
                    neighbourhood: address.neighbourhood || 'Haijapatikana',
                    road: address.road || 'Haijapatikana',
                    postcode: address.postcode || 'Haijapatikana',
                    displayName: address.display_name || 'Haijapatikana'
                }
            };
            selectedLocation.registered = true;
            if (activeMarker) map.removeLayer(activeMarker);
            activeMarker = L.marker([selectedLocation.latitude, selectedLocation.longitude]).addTo(map);
            activeMarker.bindPopup(buildPopup(selectedLocation)).openPopup();
            map.setView([selectedLocation.latitude, selectedLocation.longitude], 17, { animate: true });
            updateResultCard();
            setGeocoderStatus('Eneo: Tayari', 'ready');
        }

        async function registerAddress() {
            if (!selectedLocation || registeredAddress) return;
            registerButton.disabled = true;
            registerButton.textContent = 'Inasajili...';
            hideError();
            try {
                const geographic = selectedLocation.geographic || {};
                const response = await fetch('/api/addresses', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                    body: JSON.stringify({
                        latitude: selectedLocation.latitude,
                        longitude: selectedLocation.longitude,
                        source_type: selectedLocation.type === 'live' ? 'gps' : selectedLocation.type === 'search' ? 'search' : 'map',
                        region: geographic.region === 'Haijapatikana' ? null : geographic.region,
                        district: geographic.district === 'Haijapatikana' ? null : geographic.district,
                        ward: geographic.ward === 'Haijapatikana' ? null : geographic.ward,
                        neighbourhood: geographic.neighbourhood === 'Haijapatikana' ? null : geographic.neighbourhood,
                        road: geographic.road === 'Haijapatikana' ? null : geographic.road,
                        postcode: geographic.postcode === 'Haijapatikana' ? null : geographic.postcode,
                        display_name: geographic.displayName === 'Haijapatikana' ? null : geographic.displayName,
                        gps_accuracy: selectedLocation.accuracy
                    })
                });
                const payload = await response.json();
                if (response.status === 401) {
                    authPrompt.classList.add('visible');
                    registerButton.disabled = false;
                    registerButton.textContent = 'Sajili Anwani';
                    return;
                }
                if (!response.ok || !payload.success || !payload.address) throw new Error('Registration failed');
                setRegisteredAddress(payload.address);
                showToast(payload.existing ? 'Anwani iliyosajiliwa tayari imepatikana katika eneo hili.' : 'Anwani imesajiliwa kikamilifu.');
            } catch (error) {
                showError('Anwani haikuweza kusajiliwa. Tafadhali jaribu tena.');
                registerButton.disabled = false;
                registerButton.textContent = 'Sajili Anwani';
            }
        }

        async function lookupRegisteredAddress() {
            const value = addressLookupInput.value.trim();
            if (!value) { showError('Tafadhali andika Anwani ya Kidijitali.'); return; }
            addressLookupButton.disabled = true;
            try {
                const response = await fetch(`/api/addresses/${encodeURIComponent(value)}`, { headers: { Accept: 'application/json' } });
                const payload = await response.json();
                if (!response.ok || !payload.address) throw new Error('Not found');
                setRegisteredAddress(payload.address);
                hideError();
            } catch (error) {
                showError('Anwani haijapatikana.');
            } finally { addressLookupButton.disabled = false; }
        }

        registerButton.addEventListener('click', registerAddress);
        addressLookupButton.addEventListener('click', lookupRegisteredAddress);
        addressLookupInput.addEventListener('keydown', event => { if (event.key === 'Enter') lookupRegisteredAddress(); });

        /* ---------- GPS ---------- */
        function setGpsLoading(isLoading) {
            gpsButton.disabled = isLoading;
            gpsButton.classList.toggle('is-loading', isLoading);
            gpsButtonText.textContent = isLoading ? 'Inatafuta eneo lako...' : 'Niletee Nilipo Sasa';
        }

        function showError(message) {
            errorMessage.textContent = message;
            errorMessage.classList.add('visible');
        }

        function hideError() {
            errorMessage.textContent = '';
            errorMessage.classList.remove('visible');
        }

        function getGpsErrorMessage(error) {
            switch (error.code) {
                case error.PERMISSION_DENIED:
                    return 'Ruhusa ya GPS imekataliwa. Tafadhali ruhusu Location kwenye browser yako.';
                case error.POSITION_UNAVAILABLE:
                    return 'Eneo lako halijapatikana.';
                case error.TIMEOUT:
                    return 'GPS imechukua muda mrefu. Jaribu tena.';
                default:
                    return 'Imeshindikana kupata eneo lako. Jaribu tena.';
            }
        }

        function getCurrentLocation() {
            hideError();

            if (!('geolocation' in navigator)) {
                showError('Browser hii haiungi mkono GPS Location.');
                return;
            }

            setGpsLoading(true);
            navigator.geolocation.getCurrentPosition(
                position => {
                    const { latitude, longitude, accuracy } = position.coords;
                    if (!map) {
                        showError('Ramani bado haijawa tayari. Tafadhali jaribu tena.');
                        setGpsLoading(false);
                        return;
                    }
                    map.setView([latitude, longitude], 17, { animate: true });
                    setSelectedLocation(latitude, longitude, 'live', accuracy);
                    invalidateMapSize();
                    setGpsLoading(false);
                    showToast('Eneo lako limepatikana!');
                },
                error => {
                    showError(getGpsErrorMessage(error));
                    setGpsLoading(false);
                },
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
            );
        }

        gpsButton.addEventListener('click', getCurrentLocation);

        /* ---------- Clipboard functions ---------- */
        async function writeToClipboard(text) {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(text);
                return;
            }

            const textArea = document.createElement('textarea');
            textArea.value = text;
            textArea.setAttribute('readonly', '');
            textArea.style.position = 'fixed';
            textArea.style.opacity = '0';
            document.body.appendChild(textArea);
            textArea.select();
            const copied = document.execCommand('copy');
            textArea.remove();
            if (!copied) throw new Error('Clipboard copy failed');
        }

        function showToast(message = 'Imenakiliwa!') {
            window.clearTimeout(toastTimer);
            toast.textContent = message;
            toast.classList.add('visible');
            toastTimer = window.setTimeout(() => toast.classList.remove('visible'), 2200);
        }

        async function copyValue(value) {
            if (!selectedLocation) return;
            try {
                await writeToClipboard(value);
                showToast('Imenakiliwa!');
            } catch (error) {
                showToast('Imeshindikana kunakili.');
            }
        }

        function copyAddress() {
            if (selectedLocation) copyValue(selectedLocation.address);
        }

        function copyCoordinates() {
            if (selectedLocation) {
                copyValue(`${selectedLocation.latitude.toFixed(6)}, ${selectedLocation.longitude.toFixed(6)}`);
            }
        }

        function copyAllInformation() {
            if (!selectedLocation) return;
            const geographic = selectedLocation.geographic || {};
            const lines = [
                `Anwani ya Kidijitali: ${selectedLocation.address}`,
                `Mkoa: ${geographic.region || 'Haijapatikana'}`,
                `Wilaya / Manispaa: ${geographic.district || 'Haijapatikana'}`,
                `Kata / Eneo: ${geographic.ward || 'Haijapatikana'}`,
                `Mtaa / Kitongoji: ${geographic.neighbourhood || 'Haijapatikana'}`,
                `Barabara: ${geographic.road || 'Haijapatikana'}`,
                `Postikodi: ${geographic.postcode || 'Haijapatikana'}`,
                `Latitude: ${selectedLocation.latitude.toFixed(6)}`,
                `Longitude: ${selectedLocation.longitude.toFixed(6)}`
            ];
            if (selectedLocation.type === 'live' && selectedLocation.accuracy !== null) {
                lines.push(`GPS Accuracy: ${selectedLocation.accuracy} m`);
            }
            copyValue(lines.join('\n'));
        }

        async function shareAddress() {
            if (!selectedLocation) return;
            const geographic = selectedLocation.geographic || {};
            const shareUrl = registeredAddress ? `${window.location.origin}/a/${encodeURIComponent(registeredAddress.digital_address)}` : '';
            const text = [
                `Anwani ya Kidijitali: ${selectedLocation.address}`,
                geographic.displayName || 'Haijapatikana',
                `Latitude: ${selectedLocation.latitude.toFixed(6)}`,
                `Longitude: ${selectedLocation.longitude.toFixed(6)}`,
                shareUrl
            ].join('\n');
            try {
                if (navigator.share) {
                    await navigator.share({ title: 'Anwani ya Kidijitali', text });
                } else {
                    await writeToClipboard(text);
                }
                showToast('Taarifa za anwani ziko tayari kushirikishwa.');
            } catch (error) {
                if (error.name !== 'AbortError') showToast('Imeshindikana kushirikisha taarifa.');
            }
        }

        function openLocationMap() {
            if (!selectedLocation) return;
            const { latitude, longitude } = selectedLocation;
            window.open(`https://www.openstreetmap.org/?mlat=${encodeURIComponent(latitude)}&mlon=${encodeURIComponent(longitude)}#map=16/${encodeURIComponent(latitude)}/${encodeURIComponent(longitude)}`, '_blank', 'noopener');
        }

        async function claimRegisteredAddress() {
            if (!registeredAddress || registeredAddress.ownership_status !== 'unclaimed') return;
            claimButton.disabled = true;
            const response = await fetch(`/addresses/by-digital/${encodeURIComponent(registeredAddress.digital_address)}/claim`, {
                method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, Accept: 'application/json' }
            });
            if (response.ok) {
                registeredAddress.ownership_status = 'claimed';
                claimButton.hidden = true;
                showToast('Anwani imedaiwa kikamilifu.');
            } else {
                const payload = await response.json().catch(() => ({}));
                claimButton.disabled = false;
                showError(payload.message || 'Anwani hii tayari imedaiwa.');
            }
        }

        function copyRegisteredLink() {
            if (!registeredAddress) return;
            copyValue(`${window.location.origin}/a/${encodeURIComponent(registeredAddress.digital_address)}`)
                .then(() => showToast('Link imenakiliwa!'));
        }

        function showQrCode() {
            if (!registeredAddress) return;
            const shareUrl = `${window.location.origin}/a/${encodeURIComponent(registeredAddress.digital_address)}`;
            qrCodeLabel.textContent = registeredAddress.digital_address;
            const renderQr = () => {
                qrCanvas.replaceChildren();
                new window.QRCode(qrCanvas, { text: shareUrl, width: 240, height: 240, correctLevel: window.QRCode.CorrectLevel.M });
                qrModal.hidden = false;
            };
            if (window.QRCode) { renderQr(); return; }
            const script = document.createElement('script');
            script.src = 'https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js';
            script.onload = renderQr;
            script.onerror = () => showError('QR Code haikuweza kupakiwa. Tafadhali jaribu tena.');
            document.head.appendChild(script);
        }

        function downloadQr() {
            const link = document.createElement('a');
            link.download = `${registeredAddress?.digital_address || 'anwani'}-qr.png`;
            const canvas = qrCanvas.querySelector('canvas');
            const image = qrCanvas.querySelector('img');
            link.href = canvas ? canvas.toDataURL('image/png') : image?.src || '';
            if (!link.href) return;
            link.click();
        }

        document.getElementById('copyAddressButton').addEventListener('click', copyAddress);
        document.getElementById('copyCoordinatesButton').addEventListener('click', copyCoordinates);
        document.getElementById('copyAllButton').addEventListener('click', copyAllInformation);
        shareButton.addEventListener('click', shareAddress);
        openMapButton.addEventListener('click', openLocationMap);
        qrButton.addEventListener('click', showQrCode);
        copyLinkButton.addEventListener('click', copyRegisteredLink);
        claimButton.addEventListener('click', claimRegisteredAddress);
        downloadQrButton.addEventListener('click', downloadQr);
        closeQrButton.addEventListener('click', () => { qrModal.hidden = true; });

        if (SHARED_DIGITAL_ADDRESS) {
            addressLookupInput.value = SHARED_DIGITAL_ADDRESS;
            window.setTimeout(lookupRegisteredAddress, 0);
        }

        window.addEventListener('resize', invalidateMapSize);
    </script>
</body>
</html>
