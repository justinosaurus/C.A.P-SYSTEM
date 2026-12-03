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

        @media (max-width:560px) {
            .auth-step-progress li { font-size:.68rem }
            .registration-card { padding:1rem }
        }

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
        /* C.A.P. admissions visual refresh */
        :root { color-scheme:light; --brand:#526b88; --brand-2:#405a77; --brand-ink:#fff; --glow:transparent; --ink:#263447; --mute:#617187; --line:#d5dee8; --bg:#eef2f6; --panel:#fff; --panel-2:#f5f8fb; --ok:#21734e; --bad:#a23b42; --warn:#8b5c12; --mono:ui-monospace,"Cascadia Code",Consolas,monospace }
        body { background:var(--bg); background-attachment:initial; }
        a { color:#405f82 } a:hover { color:#263f5e }
        h1,h2,h3,h4 { color:var(--ink); letter-spacing:normal } h3 { font:600 1.12rem/1.35 "Segoe UI",system-ui,sans-serif } h3::before { content:none }
        header.top { position:sticky; background:rgba(255,255,255,.97); color:var(--ink); padding:.7rem max(1rem,calc((100% - 1120px)/2)); border-bottom:1px solid var(--line); backdrop-filter:blur(8px) }
        header.top::after, header.top strong::before, header.top strong::after { display:none }
        header.top strong { font:700 1rem "Segoe UI",system-ui,sans-serif; letter-spacing:0; text-transform:none; color:var(--ink); white-space:nowrap }
        nav { gap:.25rem } nav a,nav button { color:var(--mute); border-radius:7px; padding:.55rem .7rem; font-size:.9rem; transition:background .15s,color .15s }
        nav a::after,nav button::after { display:none } nav a:hover,nav button:hover { color:var(--ink); background:#edf2f7 }
        nav a.active { color:#304d6b; background:#e8eef5; font-weight:700 }
        main { max-width:1120px; margin:1.5rem auto; padding:0 1.25rem }
        .card { background:var(--panel); border:1px solid var(--line); border-radius:12px; padding:1.25rem; margin-bottom:1rem; box-shadow:0 2px 8px rgba(30,50,75,.045); animation:none; transition:border-color .15s,box-shadow .15s }
        .card::before { display:none } .grid>.card:hover { border-color:#bccbd9; box-shadow:0 4px 12px rgba(30,50,75,.07); transform:none }
        .grid>.card h2 { font:700 1.8rem/1.2 "Segoe UI",system-ui,sans-serif; color:var(--ink) }
        label { font:600 .88rem/1.4 "Segoe UI",system-ui,sans-serif; color:#45566b; text-transform:none; letter-spacing:0 }
        input,select,textarea { background:#fff; color:var(--ink); border-color:#c6d1dd; border-radius:7px; min-height:42px }
        textarea { min-height:unset } input::placeholder,textarea::placeholder { color:#738195 }
        input:hover,select:hover,textarea:hover { border-color:#8fa2b8 }
        input:focus,select:focus,textarea:focus { outline:3px solid rgba(82,107,136,.22); outline-offset:1px; border-color:var(--brand); box-shadow:none }
        a:focus-visible,button:focus-visible { outline:3px solid #263f5e; outline-offset:2px }
        .btn { background:var(--brand); color:#fff; border-color:var(--brand); border-radius:7px; min-height:42px; padding:.58rem 1rem; font-weight:650; transition:background .15s,border-color .15s }
        .btn::after { display:none } .btn:hover { background:var(--brand-2); border-color:var(--brand-2); color:#fff; transform:none; box-shadow:none }
        .btn:active { transform:none } .btn:focus-visible,nav a:focus-visible,nav button:focus-visible { outline:3px solid #263f5e; outline-offset:2px }
        .btn:disabled,.btn[disabled] { background:#e5eaf0; border-color:#d5dde6; color:#68778a; opacity:1 }
        .btn.ok { background:#28744f;border-color:#28744f;color:#fff }.btn.ok:hover{background:#1f6040;border-color:#1f6040}
        .btn.bad { background:#a64349;border-color:#a64349;color:#fff }.btn.bad:hover{background:#89363d;border-color:#89363d}
        .btn.ghost { background:#fff;color:#405f82;border-color:#b9c7d5 }.btn.ghost:hover{background:#edf2f7;color:#304d6b;border-color:#8fa2b8}
        .btn.warn { background:#8b5c12;color:#fff;border-color:#8b5c12 }
        .btn.sm { min-height:36px; padding:.35rem .7rem }
        .alert { border-radius:8px; animation:none; border-left-width:4px }
        .alert.success,.alert.ok { background:#edf7f1;color:#245e43;border-color:#4f9a70 }.alert.error{background:#fbefef;color:#87363b;border-color:#bf6268}
        .err { color:#a23b42 } .badge { font:600 .78rem/1.3 "Segoe UI",system-ui,sans-serif; padding:.2rem .6rem; background:#edf2f7;color:#405a77;border-color:#ccd7e2 }
        .badge.ok { background:#eaf5ee;color:#215f41;border-color:#bad9c6 }.badge.bad{background:#fbefef;color:#87363b;border-color:#e7c1c3}.badge.warn{background:#fbf4e8;color:#795312;border-color:#e7d4ad}
        table { min-width:680px } th,td { padding:.75rem .65rem;border-color:var(--line) } th { font:650 .76rem "Segoe UI",system-ui,sans-serif;color:#506176;text-transform:none;letter-spacing:.02em }
        tbody tr:hover { background:#f5f8fb } code { background:#edf2f7;color:#405a77;border-color:var(--line) }
        .tracker li { background:#fff;border-color:var(--line);color:#526176;min-height:48px }
        .dot { background:#e8edf3;color:#526176 } .tracker li.done { border-color:#b9d8c5;background:#f1f8f3;color:#245e43 }.tracker li.done .dot{background:#dcefe2;color:#215f41}
        .tracker li.current { border-color:#8499b2;background:#f0f4f8;color:#263f5e;font-weight:650 }.tracker li.current .dot{background:#526b88;color:#fff}
        .tracker li.failed { border-color:#e4bfc2;background:#fbf1f1;color:#87363b }.tracker li.failed .dot{background:#a64349;color:#fff}
        .progress-timeline{list-style:none;position:relative;margin:1rem 0 0;padding:0 0 0 .1rem}.progress-timeline::before{content:"";position:absolute;left:1rem;top:1rem;bottom:1rem;width:2px;background:#d5dee8}.progress-timeline-item{position:relative;display:flex;align-items:flex-start;gap:.85rem;min-height:3.1rem;padding:0 0 1.1rem}.progress-timeline-item:last-child{padding-bottom:0}.progress-marker{position:relative;z-index:1;flex:0 0 2rem;height:2rem;border:2px solid #c8d2de;border-radius:50%;display:grid;place-items:center;background:#fff;color:#53647a;font-weight:700;font-size:.82rem}.progress-copy{display:flex;flex-wrap:wrap;align-items:center;gap:.35rem .65rem;min-height:2rem;padding:.25rem 0}.progress-copy strong{font-size:.96rem;color:#536176}.progress-state{font-size:.78rem;font-weight:650;color:#617187}.progress-timeline-item.is-complete .progress-marker{background:#eaf5ee;border-color:#91c2a3;color:#215f41}.progress-timeline-item.is-complete .progress-copy strong{color:#245e43}.progress-timeline-item.is-current .progress-marker{background:#526b88;border:3px solid #405a77;color:#fff;box-shadow:0 0 0 5px #e8eef5}.progress-timeline-item.is-current .progress-copy strong{color:#263f5e}.progress-timeline-item.is-current .progress-state{padding:.15rem .5rem;border-radius:999px;background:#e8eef5;color:#304d6b}.progress-timeline-item.is-stopped .progress-marker{background:#fbefef;border-color:#bf6268;color:#87363b}.progress-timeline-item.is-stopped .progress-copy strong,.progress-timeline-item.is-stopped .progress-state{color:#87363b}
        .stage-group { background:#f7f9fb;border-radius:9px } .stage-group:hover{border-color:#c4d0dc}.stage-group-head{background:#fff}
        .stage-group-head h4{font:650 .95rem "Segoe UI",system-ui,sans-serif;text-transform:none;letter-spacing:0}.stage-group-total{font:600 .78rem "Segoe UI",system-ui,sans-serif;color:#405a77;background:#edf2f7}
        .stage-row{color:#526176}.stage-row:hover{background:#eaf0f6;color:var(--ink);transform:none}.stage-row.is-active{color:#263f5e;background:#edf2f7;box-shadow:inset 3px 0 #526b88}.stage-key{display:none}
        .stage-count{font:650 .82rem "Segoe UI",system-ui,sans-serif;background:#e8edf3;color:#526176}.stage-count.has-items{background:#526b88;color:#fff;box-shadow:none}.stage-count.is-terminal{background:#edf0f3;color:#6a7787;box-shadow:none}.stage-row.is-terminal .stage-name{color:#778496}
        .stage-row.is-attention{background:#fff7e8;color:#684407;box-shadow:inset 3px 0 #c17a16}.stage-row.is-attention:hover{background:#ffefd0;color:#503404}.stage-count.is-attention{background:#b96b08;color:#fff}
        .stat-card .stat-label{color:var(--mute)}
        .work-queue .card{margin:0;text-decoration:none;color:inherit;display:block}.work-queue a.card:hover{border-color:#9aacc0;box-shadow:0 4px 12px rgba(30,50,75,.08)}.queue-count{font-size:2rem;font-weight:700;line-height:1.1;margin:.4rem 0;color:#304d6b}.queue-title{font-weight:650;color:#263447}.queue-hint{font-size:.88rem;color:var(--mute);margin:.3rem 0 0}
        .card.needs-attention{background:#fff9ed;border-color:#e4bd78;box-shadow:inset 4px 0 #c17a16,0 2px 8px rgba(109,74,15,.06)}.card.needs-attention::before{background:#c17a16}.work-queue .card.needs-attention .queue-count{color:#8b5108}.work-queue .card.needs-attention .queue-title{color:#684407}
        .stage-summary{padding:1.25rem 1.4rem;margin:0 0 1rem;border:1px solid #cbd7e4;border-radius:12px;background:#f4f7fa}.stage-summary.needs-attention{background:#fff6e5;border-color:#e2b967;box-shadow:inset 5px 0 #bd7410}.stage-summary.complete{background:#eef7f1;border-color:#b8d7c2}.stage-summary.closed{background:#fbf0f0;border-color:#e3c0c3}.stage-summary-top{display:flex;align-items:center;justify-content:space-between;gap:1rem}.stage-summary h1{font-size:1.5rem;line-height:1.25;margin:.2rem 0 0}.stage-summary .badge{max-width:55%;white-space:normal}.stage-progress{list-style:none;display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:.5rem;margin:1.2rem 0;padding:0}.stage-progress li{display:flex;align-items:center;gap:.45rem;min-width:0;padding:.55rem .6rem;border:1px solid #d5dee8;border-radius:8px;background:#fff;color:#718096;font-size:.8rem;font-weight:600}.stage-progress li span{display:grid;place-items:center;flex:0 0 1.55rem;height:1.55rem;border-radius:50%;background:#edf1f5;color:#64748b;font-size:.75rem}.stage-progress li.is-done{background:#edf7f0;border-color:#c2ddca;color:#286044}.stage-progress li.is-done span{background:#2c7650;color:#fff}.stage-progress li.is-current{background:#ffedc8;border-color:#dfa640;color:#684407}.stage-progress li.is-current span{background:#b96b08;color:#fff}.stage-summary.closed .stage-progress li.is-current{background:#fbefef;border-color:#bf6268;color:#87363b}.stage-summary.closed .stage-progress li.is-current span{background:#a64349;color:#fff}.stage-next{padding:.8rem 1rem;border-radius:8px;background:rgba(255,255,255,.75);border:1px solid rgba(179,132,48,.25)}.stage-next strong{font-size:.88rem;color:#684407}.stage-summary.complete .stage-next strong{color:#286044}.stage-summary.closed .stage-next strong{color:#87363b}.stage-next p{margin:.15rem 0 0;color:#4d5b6c}
        tbody tr.is-attention{background:#fffaf0}tbody tr.is-attention:hover{background:#fff1d6}tbody tr.is-attention td:first-child{box-shadow:inset 3px 0 #c17a16}.detail-section.needs-attention{scroll-margin-top:5rem}
        .next-step-card.is-action{background:linear-gradient(120deg,#fff9ed 45%,#ffedc8);border-color:#e4bd78;box-shadow:inset 4px 0 #c17a16,0 3px 12px rgba(109,74,15,.07)}.next-step-card.is-action .eyebrow{color:#8b5108}.next-step-card.is-action .next-step-status{border-color:#e4bd78}
        .fee-clearance-attention{margin:.25rem -.5rem;padding:.65rem .75rem;background:#fff7e8;border:1px solid #ecd29d;border-radius:8px}.section-heading{margin:0 0 .25rem;font-size:1.12rem}.detail-section{scroll-margin-top:1rem}.detail-section>h3{border-bottom:1px solid var(--line);padding-bottom:.7rem;margin-bottom:1rem}
        .profile-details{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:.75rem;margin:1.25rem 0 0}.profile-detail{padding:.8rem;background:var(--panel-2);border:1px solid var(--line);border-radius:8px;min-width:0}.profile-detail dt{font-size:.8rem;font-weight:650;color:var(--mute);margin-bottom:.2rem}.profile-detail dd{margin:0;overflow-wrap:anywhere;color:var(--ink)}
        .review-item{border-top:1px solid var(--line);padding:.8rem 0}.review-form{display:grid;grid-template-columns:minmax(140px,.7fr) minmax(180px,1.3fr) auto;gap:.6rem;align-items:end;margin-top:.6rem}
        .student-welcome{display:flex;align-items:flex-end;justify-content:space-between;gap:1rem;padding:.25rem .1rem 1.15rem}.student-welcome h1{font-size:1.9rem;line-height:1.2;margin:.2rem 0}.welcome-meta{color:var(--mute);margin:.35rem 0 0}.welcome-link,.text-link{font-weight:650;text-decoration:none;white-space:nowrap}.eyebrow{margin:0;color:#718096;text-transform:uppercase;letter-spacing:.09em;font-size:.72rem;font-weight:750}.next-step-card{display:grid;grid-template-columns:minmax(0,1fr) minmax(190px,.32fr);gap:1.5rem;align-items:center;padding:1.5rem 1.6rem;margin-bottom:1.1rem;border:1px solid #cbd7e4;border-radius:14px;background:linear-gradient(120deg,#fff 45%,#f0f5fa);box-shadow:0 3px 12px rgba(30,50,75,.055)}.next-step-card.is-complete{background:linear-gradient(120deg,#fff 45%,#eef7f1);border-color:#c3ddcb}.next-step-card.is-closed{background:linear-gradient(120deg,#fff 45%,#fbf1f1);border-color:#e6c9cb}.next-step-copy h2{font-size:1.35rem;line-height:1.3;margin:.35rem 0}.next-step-copy>p:not(.eyebrow){max-width:680px;color:#526176;margin:.35rem 0 1rem}.next-step-actions{display:flex;align-items:center;gap:1rem;flex-wrap:wrap}.next-step-status{display:grid;gap:.55rem;justify-items:start;padding-left:1.25rem;border-left:1px solid #d8e0e9}.status-caption,.status-updated{font-size:.8rem;color:var(--mute)}.dashboard-columns{display:grid;grid-template-columns:minmax(0,1.1fr) minmax(300px,.9fr);gap:1rem;align-items:start}.dashboard-progress,.dashboard-side>.card{margin-bottom:1rem}.section-topline{display:flex;justify-content:space-between;align-items:center;gap:.75rem;margin-bottom:.65rem}.section-topline h2{font-size:1.12rem;margin:.2rem 0}.dashboard-timeline{margin-top:1rem}.dashboard-timeline .progress-timeline-item{min-height:2.8rem;padding-bottom:.8rem}.dashboard-timeline .progress-marker{flex-basis:1.8rem;height:1.8rem;font-size:.75rem}.dashboard-timeline::before{left:.9rem;top:.9rem;bottom:.9rem}.dashboard-timeline .progress-copy{min-height:1.8rem;padding:.15rem 0}.dashboard-timeline .progress-copy strong{font-size:.9rem}.dashboard-timeline .progress-state{font-size:.73rem}.dashboard-side{min-width:0}.appointment-card h2{font-size:1.08rem;margin:.3rem 0}.appointment-date{font-size:1.05rem;font-weight:700;margin:.5rem 0}.fee-summary-row{display:flex;justify-content:space-between;align-items:center;gap:.8rem;padding:.6rem 0;border-top:1px solid var(--line)}.fee-summary-row:first-of-type{border-top:0}.fee-summary-row strong{font-size:.88rem}.notification-item{display:flex;justify-content:space-between;align-items:flex-start;gap:.8rem;padding:.75rem 0;border-top:1px solid var(--line)}.notification-item:first-of-type{border-top:0}.notification-item.is-unread{border-left:3px solid #526b88;padding-left:.7rem}.notification-item strong{font-size:.92rem}.notification-item p,.announcement-item p{margin:.2rem 0 0;color:var(--mute);font-size:.88rem}.text-button{padding:0;border:0;background:none;color:#405f82;font:600 .82rem "Segoe UI",system-ui,sans-serif;cursor:pointer;white-space:nowrap}.text-button:hover{text-decoration:underline}.announcement-item{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;padding:.75rem 0;border-top:1px solid var(--line)}.announcement-item h3{font:650 .96rem "Segoe UI",system-ui,sans-serif;margin:0}.announcement-item time{font-size:.8rem;white-space:nowrap}.empty-note{margin:.5rem 0}.announcement-card{margin-top:.2rem}
        .mobile-table-cards{min-width:0;width:100%}.mobile-table-cards tbody tr{display:table-row}.mobile-table-cards td::before{display:none}.table-scroll{overflow-x:auto}.table-scroll:focus{outline:2px solid var(--brand)}
        .sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
        @media(max-width:760px){header.top{position:static;align-items:flex-start;flex-direction:column;padding:.75rem 1rem}header.top nav{width:100%;flex-wrap:nowrap;overflow-x:auto;overscroll-behavior-x:contain;padding:.1rem 0 .35rem}header.top nav a,header.top nav button{white-space:nowrap}header.top nav form{flex:none}main{margin:1rem auto;padding:0 .8rem}.review-form{grid-template-columns:1fr}.stage-board{grid-template-columns:1fr}.dashboard-columns{grid-template-columns:1fr;gap:0}.next-step-card{grid-template-columns:1fr;gap:1rem}.next-step-status{padding:.8rem 0 0;border-left:0;border-top:1px solid #d8e0e9}.student-welcome{align-items:flex-start;flex-direction:column}.mobile-table-cards tbody tr{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.45rem .75rem;padding:.8rem;border-bottom:1px solid var(--line)}.mobile-table-cards thead{display:none}.mobile-table-cards td{padding:.15rem 0;border:0;min-width:0;overflow-wrap:anywhere}.mobile-table-cards td::before{content:attr(data-label);display:block;margin-bottom:.15rem;color:var(--mute);font-size:.74rem;font-weight:650}.mobile-table-cards td:first-child{grid-column:1/-1}.mobile-table-cards td:last-child{align-self:end}}
        @media(max-width:760px){.stage-progress{grid-template-columns:1fr 1fr}.stage-summary-top{align-items:flex-start;flex-direction:column}.stage-summary .badge{max-width:100%}}
        @media(max-width:480px){.card{padding:1rem;border-radius:10px}.grid{grid-template-columns:1fr}.grid-form{grid-template-columns:1fr}.mobile-table-cards tbody tr{grid-template-columns:1fr}.mobile-table-cards td:first-child,.mobile-table-cards td:last-child{grid-column:auto}.mobile-table-cards td:last-child{padding-top:.35rem}.btn{min-height:44px}.btn.sm{min-height:40px}}
        @media(prefers-reduced-motion:reduce){*{scroll-behavior:auto!important}}
        @media print { header.top,.noprint{display:none!important}body{background:#fff;color:#111}.card{box-shadow:none;border-color:#bbb;break-inside:avoid}.card::before{display:none}a{color:#111;text-decoration:none} }
    </style>
</head>
<body>
<header class="top">
    <strong>CICS Admissions Portal</strong>
    <nav aria-label="Main navigation">
        @auth
            @if (auth()->user()->isAdmin())
                <a href="{{ route('admin.dashboard') }}" @class(['active' => request()->routeIs('admin.dashboard')]) @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>Dashboard</a>
                <a href="{{ route('admin.applications.index') }}" @class(['active' => request()->routeIs('admin.applications.*')]) @if(request()->routeIs('admin.applications.*')) aria-current="page" @endif>Applications</a>
                <a href="{{ route('admin.announcements.index') }}" @class(['active' => request()->routeIs('admin.announcements.*')]) @if(request()->routeIs('admin.announcements.*')) aria-current="page" @endif>Announcements</a>
            @else
                <a href="{{ route('student.dashboard') }}" @class(['active' => request()->routeIs('student.dashboard')]) @if(request()->routeIs('student.dashboard')) aria-current="page" @endif>Dashboard</a>
                <a href="{{ route('student.profile') }}" @class(['active' => request()->routeIs('student.profile')]) @if(request()->routeIs('student.profile')) aria-current="page" @endif>Personal Information</a>
                <a href="{{ route('student.status') }}" @class(['active' => request()->routeIs('student.status')]) @if(request()->routeIs('student.status')) aria-current="page" @endif>Status</a>
                <a href="{{ route('student.checklist') }}" @class(['active' => request()->routeIs('student.checklist')]) @if(request()->routeIs('student.checklist')) aria-current="page" @endif>Check List</a>
                <a href="{{ route('student.announcements') }}" @class(['active' => request()->routeIs('student.announcements')]) @if(request()->routeIs('student.announcements')) aria-current="page" @endif>Announcements</a>
                <a href="{{ route('student.about') }}" @class(['active' => request()->routeIs('student.about')]) @if(request()->routeIs('student.about')) aria-current="page" @endif>About CICS</a>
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
