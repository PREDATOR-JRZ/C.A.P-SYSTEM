<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'CICS Admissions')</title>
    <style>
        :root {
            color-scheme: dark;
            --brand:#22d3ee;      /* cyan accent   */
            --brand-2:#67e8f9;    /* hover cyan    */
            --brand-ink:#04141a;  /* text on brand */
            --glow:rgba(34,211,238,.35);
            --ink:#e6edf7;        /* main text     */
            --mute:#7f8ea8;       /* muted text    */
            --line:#1f2d4a;       /* borders       */
            --bg:#080d18;         /* page bg       */
            --panel:#0e1627;      /* cards         */
            --panel-2:#131e35;    /* inputs/rows   */
            --ok:#34d399; --bad:#f87171; --warn:#fbbf24;
            --mono:ui-monospace,"JetBrains Mono","Cascadia Code",Consolas,"SFMono-Regular",monospace;
        }
        * { box-sizing:border-box }
        body {
            margin:0; font:15px/1.55 "Segoe UI",system-ui,-apple-system,Roboto,sans-serif; color:var(--ink);
            background:
                linear-gradient(rgba(34,211,238,.035) 1px,transparent 1px) 0 0/32px 32px,
                linear-gradient(90deg,rgba(34,211,238,.035) 1px,transparent 1px) 0 0/32px 32px,
                radial-gradient(900px 400px at 85% -10%,rgba(34,211,238,.10),transparent 60%),
                var(--bg);
            background-attachment:fixed;
        }
        a { color:var(--brand); transition:color .15s }
        a:hover { color:var(--brand-2) }
        h1,h2,h3,h4 { color:var(--ink); letter-spacing:-.01em }
        h3 { font-family:var(--mono); font-size:1.05rem }
        h3::before { content:"// "; color:var(--brand); opacity:.7 }

        /* ---------- Header / Nav ---------- */
        header.top { position:sticky; top:0; z-index:20; background:rgba(8,13,24,.85); backdrop-filter:blur(10px); color:#fff; padding:.8rem 1.5rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:.6rem; border-bottom:1px solid var(--line) }
        header.top::after { content:""; position:absolute; left:0; bottom:-1px; height:1px; width:100%; background:linear-gradient(90deg,transparent,var(--brand),transparent); opacity:.6 }
        header.top strong { font:700 1rem var(--mono); letter-spacing:.06em; text-transform:uppercase; color:var(--ink) }
        header.top strong::before { content:">_ "; color:var(--brand) }
        header.top strong::after { content:"▌"; color:var(--brand); margin-left:.15rem; animation:blink 1.1s steps(1) infinite }
        nav { display:flex; gap:.2rem; flex-wrap:wrap; align-items:center }
        nav form { margin:0 }
        nav a, nav button { position:relative; color:var(--mute); text-decoration:none; padding:.45rem .8rem; border-radius:6px; background:none; border:0; font:inherit; font-size:.9rem; cursor:pointer; transition:color .2s, background .2s, transform .15s }
        nav a::after, nav button::after { content:""; position:absolute; left:.8rem; right:.8rem; bottom:.25rem; height:2px; background:var(--brand); transform:scaleX(0); transform-origin:left; transition:transform .25s ease; box-shadow:0 0 8px var(--brand) }
        nav a:hover, nav button:hover { color:var(--ink); background:rgba(34,211,238,.07) }
        nav a:hover::after, nav button:hover::after { transform:scaleX(1) }
        nav a:active, nav button:active { transform:scale(.96) }
        nav a.active { color:var(--brand); background:rgba(34,211,238,.10); font-weight:600 }
        nav a.active::after { transform:scaleX(1) }

        main { max-width:1040px; margin:1.75rem auto; padding:0 1rem }

        /* ---------- Cards ---------- */
        .card { position:relative; background:var(--panel); border:1px solid var(--line); border-radius:12px; padding:1.4rem; margin-bottom:1.1rem; box-shadow:0 4px 18px rgba(0,0,0,.35); animation:rise .45s ease both; transition:border-color .25s, box-shadow .25s, transform .25s }
        .card::before { content:""; position:absolute; top:0; left:1.2rem; right:1.2rem; height:2px; background:linear-gradient(90deg,var(--brand),transparent); border-radius:0 0 2px 2px }
        .grid > .card:hover { border-color:rgba(34,211,238,.45); box-shadow:0 6px 24px rgba(0,0,0,.45),0 0 0 1px rgba(34,211,238,.15),0 0 22px var(--glow); transform:translateY(-3px) }
        .grid > .card h2 { font-family:var(--mono); color:var(--brand); font-size:1.9rem }
        .card h2, .card h3 { margin-top:0 }
        .grid { display:grid; gap:1.1rem; grid-template-columns:repeat(auto-fit,minmax(230px,1fr)); margin-bottom:1.1rem }
        .grid > .card { margin-bottom:0 }
        .grid-form { display:grid; gap:.95rem; grid-template-columns:repeat(auto-fit,minmax(240px,1fr)) }

        /* ---------- Forms ---------- */
        label { display:block; font:600 .74rem var(--mono); margin-bottom:.35rem; color:var(--mute); text-transform:uppercase; letter-spacing:.08em }
        input, select, textarea { width:100%; padding:.6rem .7rem; border:1px solid var(--line); border-radius:8px; font:inherit; background:var(--panel-2); color:var(--ink); transition:border-color .2s, box-shadow .2s, background .2s }
        input::placeholder, textarea::placeholder { color:#4d5b75 }
        input:hover, select:hover, textarea:hover { border-color:#2c4170 }
        input:focus, select:focus, textarea:focus { outline:none; border-color:var(--brand); box-shadow:0 0 0 3px rgba(34,211,238,.18),0 0 14px rgba(34,211,238,.15) }

        /* ---------- Buttons (animated) ---------- */
        .btn { position:relative; overflow:hidden; display:inline-block; background:var(--brand); color:var(--brand-ink); border:1px solid var(--brand); padding:.65rem 1.2rem; border-radius:8px; font:inherit; font-weight:700; letter-spacing:.02em; cursor:pointer; text-decoration:none; isolation:isolate;
            transition:transform .18s cubic-bezier(.2,.8,.2,1), box-shadow .25s, background .2s, color .2s, border-color .2s }
        .btn::after { content:""; position:absolute; top:0; left:-120%; width:60%; height:100%; background:linear-gradient(105deg,transparent,rgba(255,255,255,.55),transparent); transform:skewX(-20deg); z-index:-1; transition:left .55s ease }
        .btn:hover { background:var(--brand-2); border-color:var(--brand-2); color:var(--brand-ink); transform:translateY(-2px); box-shadow:0 6px 20px var(--glow),0 0 0 3px rgba(34,211,238,.12) }
        .btn:hover::after { left:140% }
        .btn:active { transform:translateY(0) scale(.96); box-shadow:0 0 0 rgba(0,0,0,0); transition-duration:.06s }
        .btn:focus-visible, nav a:focus-visible, nav button:focus-visible { outline:2px solid var(--brand); outline-offset:3px }
        .btn:disabled, .btn[disabled] { background:#1a2540; border-color:#1a2540; color:#52617d; cursor:not-allowed; transform:none; box-shadow:none }
        .btn:disabled::after, .btn[disabled]::after { display:none }
        .btn.ok { background:var(--ok); border-color:var(--ok); color:#03140d } .btn.ok:hover { background:#6ee7b7; border-color:#6ee7b7; box-shadow:0 6px 20px rgba(52,211,153,.35) }
        .btn.bad { background:var(--bad); border-color:var(--bad); color:#1c0606 } .btn.bad:hover { background:#fca5a5; border-color:#fca5a5; box-shadow:0 6px 20px rgba(248,113,113,.35) }
        .btn.ghost { background:transparent; color:var(--brand); border:1px solid rgba(34,211,238,.5) }
        .btn.ghost:hover { background:rgba(34,211,238,.12); color:var(--brand-2); border-color:var(--brand) }
        .btn.sm { padding:.3rem .7rem; font-size:.85rem }

        /* ---------- Alerts / badges ---------- */
        .alert { padding:.8rem 1rem; border-radius:8px; margin-bottom:1rem; border-left:4px solid; animation:slide-in .35s ease both }
        .alert.success { background:rgba(52,211,153,.10); color:var(--ok); border-color:var(--ok) }
        .alert.error { background:rgba(248,113,113,.10); color:var(--bad); border-color:var(--bad) }
        .err { color:var(--bad); font-size:.82rem; margin-top:.2rem }
        .badge { display:inline-block; padding:.15rem .65rem; border-radius:999px; font:600 .74rem var(--mono); background:rgba(34,211,238,.12); color:var(--brand); border:1px solid rgba(34,211,238,.25) }
        .badge.ok { background:rgba(52,211,153,.12); color:var(--ok); border-color:rgba(52,211,153,.3) }
        .badge.bad { background:rgba(248,113,113,.12); color:var(--bad); border-color:rgba(248,113,113,.3) }
        .badge.warn { background:rgba(251,191,36,.12); color:var(--warn); border-color:rgba(251,191,36,.3) }

        /* ---------- Tables ---------- */
        table { width:100%; border-collapse:collapse } th, td { text-align:left; padding:.6rem .5rem; border-bottom:1px solid var(--line); vertical-align:top }
        th { font:600 .72rem var(--mono); color:var(--mute); text-transform:uppercase; letter-spacing:.08em }
        tbody tr { transition:background .15s } tbody tr:hover { background:rgba(34,211,238,.05) }
        .muted { color:var(--mute) } .row { display:flex; gap:.5rem; flex-wrap:wrap; align-items:center }
        code { background:var(--panel-2); color:var(--brand); border:1px solid var(--line); padding:.1rem .35rem; border-radius:4px; font-family:var(--mono); font-size:.88em }

        /* ---------- Tracker ---------- */
        .tracker { list-style:none; padding:0; margin:0; display:grid; gap:.5rem }
        .tracker li { display:flex; gap:.75rem; align-items:center; padding:.55rem .8rem; border:1px solid var(--line); border-radius:8px; background:var(--panel-2); color:var(--mute); transition:transform .2s, border-color .2s }
        .tracker li:hover { transform:translateX(4px) }
        .dot { width:1.55rem; height:1.55rem; border-radius:50%; display:grid; place-items:center; font:700 .8rem var(--mono); background:#1f2d4a; color:var(--mute) }
        .tracker li.done { color:var(--ink) } .tracker li.done .dot { background:var(--ok); color:#03140d }
        .tracker li.current { border-color:var(--brand); background:rgba(34,211,238,.08); color:var(--ink); font-weight:600 }
        .tracker li.current .dot { background:var(--brand); color:var(--brand-ink); animation:pulse 1.8s ease-out infinite }
        .tracker li.failed { border-color:var(--bad); color:var(--ink) } .tracker li.failed .dot { background:var(--bad); color:#1c0606 }

        /* ---------- Auth ---------- */
        .auth-wrap { max-width:430px; margin:2.5rem auto }
        .auth-wrap .card { padding:0; overflow:hidden }
        .auth-wrap .card::before { display:none }
        .auth-head { background:linear-gradient(120deg,#050a14,#0c2a3a); border-bottom:1px solid var(--line); color:#fff; padding:1.4rem 1.5rem }
        .auth-head h2 { color:var(--brand); margin:0; font-family:var(--mono) } .auth-head p { margin:.25rem 0 0; color:var(--mute) }
        .auth-body { padding:1.4rem 1.5rem }
        .auth-step-progress { display:grid; gap:.45rem; list-style:none; margin:0 0 1.25rem; padding:0; grid-template-columns:repeat(var(--step-count),minmax(0,1fr)) }
        .auth-step-progress li { border-bottom:3px solid var(--line); color:var(--mute); font-size:.76rem; padding:.35rem .15rem; overflow-wrap:anywhere }
        .auth-step-progress li[aria-current="step"] { border-color:var(--brand); color:var(--brand); font-weight:700 }
        .auth-step-progress li.is-complete { border-color:var(--brand-2); color:var(--brand-2) }
        .auth-step-panel[hidden] { display:none }
        .auth-step-actions { display:flex; align-items:center; gap:.6rem; margin-top:1.1rem }
        .auth-step-actions [data-auth-step-next], .auth-step-actions [data-auth-step-submit] { margin-left:auto }
        .auth-step-actions [hidden] { display:none }
        .auth-wrap .auth-step-actions button[type="submit"] { width:100% }
        .auth-forgot-password { display:block; margin:.45rem 0 0 auto; padding:0; border:0; background:none; color:var(--brand); font:inherit; text-decoration:underline; cursor:pointer }
        .registration-card { max-width:760px; margin:2rem auto }
        .registration-card h2 { margin-top:0 }
        .registration-card .grid-form { grid-template-columns:minmax(0,1fr) }

        /* ---------- Stage board ---------- */
        .stage-board { display:grid; gap:1rem; grid-template-columns:repeat(auto-fit,minmax(280px,1fr)) }
        .stage-group { border:1px solid var(--line); border-radius:10px; background:var(--panel-2); overflow:hidden; transition:border-color .25s }
        .stage-group:hover { border-color:#2c4170 }
        .stage-group-head { display:flex; justify-content:space-between; align-items:center; gap:.75rem; padding:.85rem 1rem; background:var(--panel); border-bottom:1px solid var(--line) }
        .stage-group-head h4 { margin:0; font:700 .9rem var(--mono); text-transform:uppercase; letter-spacing:.05em }
        .stage-group-total { font:700 .74rem var(--mono); color:var(--brand); background:rgba(34,211,238,.12); padding:.15rem .55rem; border-radius:999px; white-space:nowrap }
        .stage-list { list-style:none; margin:0; padding:.35rem .5rem; display:grid; gap:.2rem }
        .stage-row { display:flex; justify-content:space-between; align-items:center; gap:.75rem; padding:.55rem .55rem; border-radius:8px; text-decoration:none; color:var(--mute); transition:background .2s, transform .2s, color .2s }
        .stage-row:hover { background:rgba(34,211,238,.08); color:var(--ink); transform:translateX(4px) }
        .stage-row.is-active { color:var(--ink); background:rgba(34,211,238,.05); box-shadow:inset 2px 0 0 var(--brand) }
        .stage-name { font-size:.88rem; line-height:1.35 }
        .stage-key { display:block; font-size:.72rem; color:var(--mute); font-family:var(--mono) }
        .stage-count { min-width:2rem; text-align:center; font:700 .78rem var(--mono); padding:.15rem .5rem; border-radius:999px; background:#1a2540; color:var(--mute); transition:transform .2s }
        .stage-row:hover .stage-count { transform:scale(1.12) }
        .stage-count.has-items { background:var(--brand); color:var(--brand-ink); box-shadow:0 0 10px var(--glow) }
        .stage-count.is-terminal { background:#151d30; color:#5b6a86; box-shadow:none }
        .stage-row.is-terminal .stage-name { color:#6b7a95 }
        .stat-card .stat-value { margin:.2rem 0 0; font-size:1.8rem; line-height:1.1 }
        .stat-card .stat-label { color:var(--mute); font-size:.88rem }

<<<<<<< HEAD
        @media (max-width:560px) {
            .auth-step-progress li { font-size:.68rem }
            .registration-card { padding:1rem }
        }
        @media print { header.top, .noprint { display:none } body { background:#fff } .card { box-shadow:none } }
=======
        /* ---------- Motion ---------- */
        @keyframes blink { 50% { opacity:0 } }
        @keyframes rise { from { opacity:0; transform:translateY(10px) } to { opacity:1; transform:none } }
        @keyframes slide-in { from { opacity:0; transform:translateX(-12px) } to { opacity:1; transform:none } }
        @keyframes pulse { 0% { box-shadow:0 0 0 0 rgba(34,211,238,.6) } 100% { box-shadow:0 0 0 10px rgba(34,211,238,0) } }
        .grid > .card:nth-child(2) { animation-delay:.06s } .grid > .card:nth-child(3) { animation-delay:.12s } .grid > .card:nth-child(4) { animation-delay:.18s }
        @media (prefers-reduced-motion:reduce) { *, *::before, *::after { animation:none !important; transition:none !important } }

        ::selection { background:rgba(34,211,238,.3) }
        ::-webkit-scrollbar { width:10px; height:10px } ::-webkit-scrollbar-track { background:var(--bg) }
        ::-webkit-scrollbar-thumb { background:#1f2d4a; border-radius:10px } ::-webkit-scrollbar-thumb:hover { background:#2c4170 }

        /* ---------- Print: back to plain white ---------- */
        @media print {
            :root { color-scheme:light; --bg:#fff; --panel:#fff; --panel-2:#fff; --ink:#000; --mute:#555; --line:#ccc; --brand:#0b2a5b }
            header.top, .noprint { display:none }
            body { background:#fff }
            .card { box-shadow:none; animation:none }
            .card::before { display:none }
        }
>>>>>>> ebcde81 (Improve UI)
    </style>
</head>
<body>
<header class="top">
    <strong>CICS Admissions Portal</strong>
    <nav>
        @auth
            @if (auth()->user()->isAdmin())
                <a href="{{ route('admin.dashboard') }}" @class(['active' => request()->routeIs('admin.dashboard')])>Dashboard</a>
                <a href="{{ route('admin.applications.index') }}" @class(['active' => request()->routeIs('admin.applications.*')])>Applications</a>
                <a href="{{ route('admin.announcements.index') }}" @class(['active' => request()->routeIs('admin.announcements.*')])>Announcements</a>
            @else
                <a href="{{ route('student.dashboard') }}" @class(['active' => request()->routeIs('student.dashboard')])>Dashboard</a>
                <a href="{{ route('student.profile') }}" @class(['active' => request()->routeIs('student.profile')])>Personal Information</a>
                <a href="{{ route('student.status') }}" @class(['active' => request()->routeIs('student.status')])>Status</a>
                <a href="{{ route('student.checklist') }}" @class(['active' => request()->routeIs('student.checklist')])>Check List</a>
                <a href="{{ route('student.announcements') }}" @class(['active' => request()->routeIs('student.announcements')])>Announcements</a>
                <a href="{{ route('student.about') }}" @class(['active' => request()->routeIs('student.about')])>About CICS</a>
            @endif
            <form method="POST" action="{{ route('logout') }}">@csrf <button>Logout</button></form>
        @endauth
    </nav>
</header>
<main>
    @if (session('success')) <div class="alert success">{{ session('success') }}</div> @endif
    @if (session('error')) <div class="alert error">{{ session('error') }}</div> @endif
    @yield('content')
</main>
</body>
</html>