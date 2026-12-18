<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'CampusSphere') — Smart Campus Operations</title>
    <style>
        :root {
            --canvas: #050811;
            --sb-bg: rgba(8, 13, 26, 0.96);
            --surface: rgba(15, 23, 42, 0.78);
            --surface-hover: rgba(30, 41, 59, 0.85);
            --card: rgba(13, 20, 36, 0.82);
            --line: rgba(148, 163, 184, 0.14);
            --line-strong: rgba(148, 163, 184, 0.24);
            --ink: #f8fafc;
            --text: #cbd5e1;
            --muted: #94a3b8;
            --dim: #64748b;
            --accent: #3b82f6;
            --accent-hover: #2563eb;
            --ok: #34d399;
            --warn: #fbbf24;
            --bad: #f87171;
            --sb-w: 280px;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background:
                radial-gradient(circle at 12% 8%, rgba(37, 99, 235, 0.16), transparent 38%),
                radial-gradient(circle at 88% 0%, rgba(14, 165, 233, 0.10), transparent 32%),
                var(--canvas);
            color: var(--ink);
            line-height: 1.5;
            min-height: 100vh;
        }

        .shell { display: flex; min-height: 100vh; position: relative; }

        /* Collapsible Vertical Sidebar */
        .sidebar {
            width: var(--sb-w);
            flex-shrink: 0;
            background: var(--sb-bg);
            -webkit-backdrop-filter: blur(16px);
            backdrop-filter: blur(16px);
            color: var(--text);
            display: flex;
            flex-direction: column;
            position: sticky;
            top: 0;
            height: 100vh;
            height: 100dvh;
            border-right: 1px solid var(--line);
            transition: margin-left 0.24s ease, transform 0.24s ease;
            z-index: 50;
        }
        .shell.sb-collapsed .sidebar { margin-left: calc(-1 * var(--sb-w)); }

        .sb-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(2, 6, 23, 0.68);
            -webkit-backdrop-filter: blur(3px);
            backdrop-filter: blur(3px);
            z-index: 40;
        }

        .sb-brand {
            padding: 16px 16px 14px;
            border-bottom: 1px solid var(--line);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .brand-mark { display: flex; align-items: center; gap: 10px; text-decoration: none; color: #fff; min-width: 0; }
        .brand-icon {
            width: 34px;
            height: 34px;
            flex-shrink: 0;
            border-radius: 9px;
            background: linear-gradient(135deg, #2563eb, #0ea5e9);
            display: grid;
            place-items: center;
            font-weight: 800;
            font-size: 13px;
            color: #fff;
            box-shadow: 0 6px 18px rgba(37, 99, 235, 0.35);
        }
        .brand-title { font-weight: 700; font-size: 15px; letter-spacing: -0.01em; display: block; }
        .brand-sub { font-size: 11px; color: var(--muted); display: block; }

        .sb-close-btn {
            background: transparent;
            border: 1px solid var(--line);
            color: var(--muted);
            width: 30px;
            height: 30px;
            border-radius: 7px;
            cursor: pointer;
            font-size: 15px;
            display: grid;
            place-items: center;
            flex-shrink: 0;
        }
        .sb-close-btn:hover { color: #fff; border-color: var(--line-strong); background: var(--surface-hover); }

        .sb-nav { flex: 1; overflow-y: auto; padding: 12px 10px 18px; }
        .sb-nav::-webkit-scrollbar { width: 5px; }
        .sb-nav::-webkit-scrollbar-thumb { background: rgba(148, 163, 184, 0.22); border-radius: 99px; }

        .nav-section-label {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.09em;
            color: var(--dim);
            padding: 10px 10px 6px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 9px 10px;
            border-radius: 8px;
            color: var(--text);
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 3px;
            transition: background 0.15s, color 0.15s;
        }
        .nav-link:hover { background: var(--surface-hover); color: #fff; }
        .nav-link.active { background: var(--accent); color: #fff; font-weight: 600; box-shadow: 0 4px 14px rgba(59, 130, 246, 0.28); }
        .nav-link-left { display: flex; align-items: center; gap: 9px; min-width: 0; }
        .nav-icon { width: 16px; height: 16px; flex-shrink: 0; opacity: 0.9; }

        /* Module Accordions (Reveal on Demand) */
        .mod-group { margin-bottom: 4px; }
        .mod-toggle {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 9px 10px;
            border-radius: 8px;
            background: transparent;
            border: 1px solid transparent;
            color: var(--text);
            font-size: 12.5px;
            font-weight: 600;
            text-align: left;
            cursor: pointer;
            transition: background 0.15s, color 0.15s, border-color 0.15s;
        }
        .mod-toggle:hover { background: var(--surface); color: #fff; }
        .mod-group.open > .mod-toggle { background: rgba(30, 41, 59, 0.55); border-color: var(--line); color: #fff; }
        .mod-toggle-left { display: flex; align-items: center; gap: 9px; min-width: 0; }
        .mod-name { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .mod-chev { font-size: 10px; color: var(--muted); transition: transform 0.2s ease; flex-shrink: 0; }
        .mod-group.open > .mod-toggle .mod-chev { transform: rotate(90deg); color: #93c5fd; }

        .mod-items {
            display: none;
            padding: 4px 4px 6px 20px;
            margin-left: 12px;
            border-left: 1px solid var(--line);
        }
        .mod-group.open > .mod-items { display: block; }

        .sub-link, .sub-planned {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            padding: 6px 8px;
            border-radius: 6px;
            font-size: 11.5px;
            margin-bottom: 2px;
            line-height: 1.3;
        }
        .sub-link { color: #e2e8f0; text-decoration: none; font-weight: 500; border: 1px solid transparent; }
        .sub-link:hover { background: var(--surface-hover); color: #fff; }
        .sub-link.active { background: rgba(59, 130, 246, 0.22); color: #93c5fd; border-color: rgba(59, 130, 246, 0.35); }
        .sub-planned { color: var(--dim); cursor: default; }

        .pill { font-size: 9.5px; font-weight: 700; padding: 2px 6px; border-radius: 999px; letter-spacing: 0.04em; flex-shrink: 0; }
        .pill-live { background: rgba(16, 185, 129, 0.16); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.25); }
        .pill-plan { background: rgba(148, 163, 184, 0.10); color: var(--dim); }
        .nav-link.active .pill-live { background: rgba(255, 255, 255, 0.2); color: #fff; border-color: transparent; }

        .sb-footer { padding: 13px 14px; border-top: 1px solid var(--line); background: rgba(5, 8, 17, 0.7); }
        .id-card { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 10px; }
        .id-name { font-size: 13px; font-weight: 600; color: #fff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .id-meta { font-size: 11px; color: var(--muted); display: flex; align-items: center; gap: 6px; }
        .status-dot { width: 7px; height: 7px; border-radius: 50%; background: #10b981; display: inline-block; }
        .role-tag { font-size: 10px; font-weight: 700; text-transform: uppercase; background: rgba(59, 130, 246, 0.18); color: #93c5fd; border: 1px solid rgba(59, 130, 246, 0.3); padding: 2px 7px; border-radius: 5px; }
        .btn-logout { width: 100%; padding: 8px 10px; border-radius: 7px; border: 1px solid var(--line); background: var(--surface); color: #e2e8f0; font-size: 12px; font-weight: 600; cursor: pointer; transition: background 0.15s, border-color 0.15s; }
        .btn-logout:hover { background: #dc2626; border-color: #dc2626; color: #fff; }

        /* Workspace & Topbar */
        .workspace { flex: 1; min-width: 0; display: flex; flex-direction: column; }
        .topbar {
            background: rgba(8, 13, 26, 0.78);
            -webkit-backdrop-filter: blur(14px);
            backdrop-filter: blur(14px);
            border-bottom: 1px solid var(--line);
            padding: 13px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            position: sticky;
            top: 0;
            z-index: 30;
        }
        .topbar-left { display: flex; align-items: center; gap: 12px; min-width: 0; }
        .sb-toggle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: 8px;
            border: 1px solid var(--line);
            background: var(--surface);
            color: #fff;
            cursor: pointer;
            flex-shrink: 0;
            transition: background 0.15s, border-color 0.15s;
        }
        .sb-toggle:hover { background: var(--surface-hover); border-color: var(--line-strong); }
        .page-title { font-size: 17px; font-weight: 700; letter-spacing: -0.01em; color: var(--ink); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .page-sub { font-size: 12px; color: var(--muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .topbar-actions { display: flex; align-items: center; gap: 10px; flex-shrink: 0; }

        .content { padding: 24px; max-width: 1360px; width: 100%; margin: 0 auto; }

        /* Shared Glass Components (Compatible with Existing Views) */
        .card {
            background: var(--card);
            -webkit-backdrop-filter: blur(12px);
            backdrop-filter: blur(12px);
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            overflow-x: auto;
        }
        .card-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; gap: 12px; flex-wrap: wrap; }
        .card-title { font-size: 15px; font-weight: 700; color: var(--ink); }
        .grid-4 { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin-bottom: 20px; }
        .grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 18px; }
        .stat-box {
            background: var(--card);
            -webkit-backdrop-filter: blur(12px);
            backdrop-filter: blur(12px);
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 16px 18px;
        }
        .stat-k { font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--muted); letter-spacing: 0.06em; }
        .stat-v { font-size: 25px; font-weight: 800; margin-top: 5px; color: #fff; }
        .stat-d { font-size: 12px; color: var(--muted); margin-top: 2px; }

        .btn { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 8px; font-size: 13px; font-weight: 600; text-decoration: none; border: 1px solid transparent; cursor: pointer; transition: background 0.15s, border-color 0.15s; }
        .btn-primary { background: var(--accent); color: #fff; }
        .btn-primary:hover { background: var(--accent-hover); }
        .btn-outline { background: var(--surface); border-color: var(--line); color: var(--ink); }
        .btn-outline:hover { background: var(--surface-hover); border-color: var(--line-strong); }
        .btn-danger { background: rgba(239, 68, 68, 0.14); border-color: rgba(239, 68, 68, 0.35); color: #fca5a5; }
        .btn-danger:hover { background: rgba(239, 68, 68, 0.28); color: #fff; }
        .btn-success { background: rgba(16, 185, 129, 0.14); border-color: rgba(16, 185, 129, 0.35); color: #6ee7b7; }
        .btn-success:hover { background: rgba(16, 185, 129, 0.28); color: #fff; }
        .btn-sm { padding: 5px 10px; font-size: 12px; }

        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; align-items: end; }
        label { display: block; font-size: 12px; font-weight: 600; color: var(--muted); margin-bottom: 5px; }
        input, select, textarea {
            width: 100%;
            padding: 8px 11px;
            border: 1px solid var(--line-strong);
            border-radius: 8px;
            font-size: 13px;
            background: rgba(5, 8, 17, 0.78);
            color: var(--ink);
            outline: none;
        }
        input:focus, select:focus, textarea:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.18); }
        select option { background: #0b1120; color: #f8fafc; }
        textarea { min-height: 70px; }

        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th {
            text-align: left;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--muted);
            padding: 10px 12px;
            border-bottom: 1px solid var(--line);
            background: rgba(5, 8, 17, 0.52);
        }
        td { padding: 11px 12px; border-bottom: 1px solid var(--line); vertical-align: middle; color: var(--text); }
        tbody tr:hover { background: rgba(30, 41, 59, 0.35); }

        .badge { display: inline-block; padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 700; }
        .b-ok { background: rgba(16, 185, 129, 0.16); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.25); }
        .b-warn { background: rgba(245, 158, 11, 0.16); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.25); }
        .b-bad { background: rgba(239, 68, 68, 0.16); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.25); }
        .b-info { background: rgba(59, 130, 246, 0.18); color: #93c5fd; border: 1px solid rgba(59, 130, 246, 0.28); }

        .alert { padding: 12px 16px; border-radius: 9px; margin-bottom: 16px; font-size: 13px; font-weight: 500; }
        .alert-ok { background: rgba(16, 185, 129, 0.14); border: 1px solid rgba(16, 185, 129, 0.35); color: #6ee7b7; }
        .alert-bad { background: rgba(239, 68, 68, 0.14); border: 1px solid rgba(239, 68, 68, 0.35); color: #fca5a5; }

        .muted { color: var(--muted); font-size: 12px; }
        .mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12px; }
        .row-actions { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; }
        .row-actions form { display: inline-flex; gap: 6px; align-items: center; }
        .row-actions input, .row-actions select { width: auto; min-width: 70px; padding: 5px 8px; }
        .bar { height: 8px; border-radius: 6px; background: rgba(148,163,184,.18); overflow: hidden; }
        .bar > span { display: block; height: 100%; background: var(--accent); }
        .kv { display: grid; grid-template-columns: 170px 1fr; gap: 6px 14px; font-size: 13px; }
        .kv dt { color: var(--muted); }
        .section-gap { margin-top: 14px; }
        .cal { display: grid; grid-template-columns: repeat(7, 1fr); gap: 4px; font-size: 12px; }
        .cal div { padding: 6px; border-radius: 6px; border: 1px solid var(--line); text-align: center; }
        .cal .full { background: rgba(239,68,68,.15); } .cal .part { background: rgba(245,158,11,.14); } .cal .free { background: rgba(16,185,129,.12); }
        .seat-grid { display: grid; gap: 3px; font-size: 10px; }
        .seat-grid div { border: 1px solid var(--line); border-radius: 4px; padding: 3px; text-align: center; min-height: 30px; }

        @media (max-width: 960px) {
            .sidebar {
                position: fixed;
                left: 0;
                top: 0;
                margin-left: 0 !important;
                transform: translateX(-100%);
            }
            .shell.sb-mobile-open .sidebar { transform: translateX(0); }
            .shell.sb-mobile-open .sb-backdrop { display: block; }
            .grid-4, .grid-2, .grid-3 { grid-template-columns: 1fr; }
            .content { padding: 16px; }
            .topbar { padding: 12px 16px; }
        }
    </style>
    @stack('head')
</head>
<body>
<div class="shell" id="csShell">
    <script>
        (function () {
            try {
                if (!window.matchMedia('(max-width: 960px)').matches && localStorage.getItem('cs_sb_closed') === '1') {
                    document.getElementById('csShell').classList.add('sb-collapsed');
                }
            } catch (e) {}
        })();
    </script>
    <div class="sb-backdrop" id="csBackdrop"></div>

    <aside class="sidebar" id="csSidebar" aria-label="CampusSphere Modules">
        <div class="sb-brand">
            <a href="{{ route('dashboard') }}" class="brand-mark">
                <div class="brand-icon">CS</div>
                <div>
                    <span class="brand-title">CampusSphere</span>
                    <span class="brand-sub">Smart Campus Platform</span>
                </div>
            </a>
            <button type="button" class="sb-close-btn" id="csCloseBtn" title="Close menu" aria-label="Close sidebar">&times;</button>
        </div>

        <nav class="sb-nav">
            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <span class="nav-link-left">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                    <span>Dashboard</span>
                </span>
                <span class="pill pill-live">HOME</span>
            </a>

            <div class="nav-section-label">Modules (Click to Expand)</div>

            @php
                $cu = auth()->user();
                $currentRoute = request()->route()?->getName();
                $highlightedRoutes = [];
            @endphp
            @foreach(config('campussphere.modules') as [$modName, $feats])
                @php
                    $isOpen = $currentRoute !== null && collect($feats)->contains(fn ($f) => $f[2] === $currentRoute);
                @endphp
                <div class="mod-group {{ $isOpen ? 'open' : '' }}">
                    <button type="button" class="mod-toggle" aria-expanded="{{ $isOpen ? 'true' : 'false' }}">
                        <span class="mod-toggle-left"><span class="mod-name">{{ $modName }}</span></span>
                        <span class="mod-chev">&#9654;</span>
                    </button>
                    <div class="mod-items">
                        @foreach($feats as [$no, $label, $routeName, $guard])
                            @php
                                $allowed = !$guard || ($guard === 'admin' ? $cu->isAdmin() : $cu->hasPermission($guard));
                                $isActive = false;
                                if ($allowed && $currentRoute !== null && $currentRoute === $routeName && !in_array($routeName, $highlightedRoutes, true)) {
                                    $isActive = true;
                                    $highlightedRoutes[] = $routeName;
                                }
                            @endphp
                            @if($allowed)
                                <a href="{{ route($routeName) }}" class="sub-link {{ $isActive ? 'active' : '' }}">
                                    <span>{{ $no }}. {{ $label }}</span><span class="pill pill-live">LIVE</span>
                                </a>
                            @else
                                <div class="sub-planned"><span>{{ $no }}. {{ $label }}</span><span class="pill pill-plan">LOCKED</span></div>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endforeach

            <div class="nav-section-label">System</div>
            <a href="{{ route('landing') }}" class="nav-link">
                <span class="nav-link-left">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                    <span>Public Portal View</span>
                </span>
            </a>
        </nav>

        <div class="sb-footer">
            <div class="id-card">
                <div style="min-width:0;">
                    <div class="id-name">{{ $cu->name }}</div>
                    <div class="id-meta">
                        <span class="status-dot"></span>
                        <span>{{ $cu->student_id ?? 'STAFF-ID' }}</span>
                    </div>
                </div>
                <span class="role-tag">{{ $cu->role }}</span>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn-logout">Sign Out of CampusSphere</button>
            </form>
        </div>
    </aside>

    <div class="workspace">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="sb-toggle" id="csToggleBtn" title="Toggle Menu" aria-label="Toggle sidebar" aria-controls="csSidebar" aria-expanded="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                </button>
                <div style="min-width:0;">
                    <div class="page-title">@yield('header', 'CampusSphere Workspace')</div>
                    <div class="page-sub">@yield('subheader', 'Unified Academic, Facility & Peer Operations')</div>
                </div>
            </div>
            <div class="topbar-actions">
                <a href="{{ route('bookings.index') }}" class="btn btn-primary btn-sm">+ Reserve Room</a>
            </div>
        </header>

        <main class="content">
            @if(session('success'))
                <div class="alert alert-ok">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-bad">
                    @foreach($errors->all() as $err)
                        <div>{{ $err }}</div>
                    @endforeach
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script>
    (function () {
        var shell = document.getElementById('csShell');
        var toggleBtn = document.getElementById('csToggleBtn');
        var closeBtn = document.getElementById('csCloseBtn');
        var backdrop = document.getElementById('csBackdrop');
        var mq = window.matchMedia('(max-width: 960px)');

        function syncToggleAria() {
            if (!toggleBtn) return;
            var expanded = mq.matches
                ? shell.classList.contains('sb-mobile-open')
                : !shell.classList.contains('sb-collapsed');
            toggleBtn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        }

        function toggleSidebar() {
            if (mq.matches) {
                shell.classList.toggle('sb-mobile-open');
            } else {
                var isClosed = shell.classList.toggle('sb-collapsed');
                try { localStorage.setItem('cs_sb_closed', isClosed ? '1' : '0'); } catch (e) {}
            }
            syncToggleAria();
        }

        function closeSidebar() {
            if (mq.matches) {
                shell.classList.remove('sb-mobile-open');
            } else {
                shell.classList.add('sb-collapsed');
                try { localStorage.setItem('cs_sb_closed', '1'); } catch (e) {}
            }
            syncToggleAria();
        }

        syncToggleAria();
        if (mq.addEventListener) mq.addEventListener('change', syncToggleAria);
        if (toggleBtn) toggleBtn.addEventListener('click', toggleSidebar);
        if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
        if (backdrop) {
            backdrop.addEventListener('click', function () {
                shell.classList.remove('sb-mobile-open');
                syncToggleAria();
            });
        }

        document.querySelectorAll('.mod-toggle').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var group = btn.closest('.mod-group');
                var isOpen = group.classList.toggle('open');
                btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            });
        });
    })();
</script>
@stack('scripts')
</body>
</html>