<!doctype html>
<html lang="sw">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Tanzania Digital Address' }}</title>
    <style>
        :root { --green:#16803a; --dark:#0f5f2c; --bg:#f4f7f5; --ink:#17251c; --muted:#607066; --line:#dce6df; }
        * { box-sizing:border-box; } body { margin:0; color:var(--ink); background:var(--bg); font-family:system-ui,-apple-system,"Segoe UI",sans-serif; }
        a { color:var(--green); text-decoration:none; } .topbar { color:white; background:linear-gradient(125deg,var(--dark),var(--green)); }
        .topbar-inner, .page { width:min(1180px,calc(100% - 32px)); margin:auto; } .topbar-inner { min-height:72px; display:flex; align-items:center; justify-content:space-between; gap:16px; }
        .brand { color:white; font-weight:900; } nav { display:flex; align-items:center; gap:14px; flex-wrap:wrap; } nav a, nav button { color:white; background:none; border:0; font:inherit; cursor:pointer; }
        .page { padding:28px 0 48px; } .panel { border:1px solid var(--line); border-radius:16px; padding:24px; background:white; box-shadow:0 10px 28px rgba(22,55,34,.08); }
        .panel + .panel { margin-top:18px; } h1,h2 { margin-top:0; } .grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(210px,1fr)); gap:14px; }
        .metric { padding:18px; border:1px solid var(--line); border-radius:12px; background:#fbfdfb; } .metric strong { display:block; color:var(--green); font-size:1.8rem; }
        .field { margin-bottom:14px; } label { display:block; margin-bottom:5px; font-weight:700; } input,textarea { width:100%; border:1px solid var(--line); border-radius:9px; padding:11px; font:inherit; } textarea { min-height:100px; }
        .btn { display:inline-flex; min-height:42px; align-items:center; justify-content:center; border:0; border-radius:9px; padding:9px 14px; color:white; background:var(--green); cursor:pointer; font-weight:800; } .btn.secondary { color:var(--dark); background:#eaf6ee; }
        .actions { display:flex; gap:8px; flex-wrap:wrap; } .muted { color:var(--muted); } .error { color:#a62626; } .success { padding:10px 12px; border-radius:8px; color:var(--dark); background:#eaf6ee; }
        .badge { display:inline-flex; padding:4px 8px; border-radius:999px; font-size:.72rem; font-weight:900; background:#edf1ee; } .badge.green { color:var(--dark); background:#eaf6ee; } .badge.warn { color:#805400; background:#fff5d8; }
        @media(max-width:650px){ .topbar-inner { align-items:flex-start; flex-direction:column; padding:14px 0; } .page { width:min(100% - 20px,1180px); } nav { gap:10px; } }
    </style>
</head>
<body>
<header class="topbar"><div class="topbar-inner"><a class="brand" href="{{ url('/') }}">Anwani ya Kidijitali</a><nav>
    <a href="{{ url('/') }}">Nyumbani</a>
    @auth
        <a href="{{ route('my-addresses') }}">Anwani Zangu</a>
        <a href="{{ route('account.security') }}">Usalama</a>
        <a href="{{ route('account.identity') }}">Utambulisho</a>
        <a href="{{ route('transfers.index') }}">Uhamisho</a>
        @if(auth()->user()->isAdmin()) <a href="{{ route('admin.dashboard') }}">Admin</a> @endif
        <span>{{ auth()->user()->name }}</span>
        <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Toka</button></form>
    @else
        <a href="{{ route('login') }}">Ingia</a><a href="{{ route('register') }}">Jisajili</a>
    @endauth
</nav></div></header>
<main class="page">
    @auth
        @if(!auth()->user()->phone)<div class="success">Ongeza namba yako ya simu ili kuthibitisha akaunti yako. <a href="{{ route('account.security') }}">Ongeza Namba</a></div><br>@endif
    @endauth
    @if(session('success')) <div class="success">{{ session('success') }}</div><br> @endif
    @if(session('error')) <div class="error">{{ session('error') }}</div><br> @endif
    @yield('content')
</main>
</body>
</html>
