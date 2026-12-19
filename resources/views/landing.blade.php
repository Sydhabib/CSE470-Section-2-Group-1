<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CampusSphere &mdash; Find &amp; Check Campus Rooms</title>
    <style>
        :root {
            --canvas: #050811;
            --nav-bg: rgba(8, 13, 26, 0.88);
            --surface: rgba(15, 23, 42, 0.78);
            --surface-hover: rgba(30, 41, 59, 0.85);
            --card: rgba(13, 20, 36, 0.84);
            --line: rgba(148, 163, 184, 0.14);
            --line-strong: rgba(148, 163, 184, 0.25);
            --ink: #f8fafc;
            --text: #cbd5e1;
            --muted: #94a3b8;
            --dim: #64748b;
            --accent: #3b82f6;
            --accent-hover: #2563eb;
            --ok: #34d399;
            --warn: #fbbf24;
            --bad: #f87171;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html { scroll-behavior: smooth; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background:
                radial-gradient(circle at 12% 6%, rgba(37, 99, 235, 0.16), transparent 36%),
                radial-gradient(circle at 88% 4%, rgba(14, 165, 233, 0.10), transparent 32%),
                var(--canvas);
            color: var(--ink);
            line-height: 1.55;
            min-height: 100vh;
        }
        .wrap { max-width: 1180px; margin: 0 auto; padding: 0 24px; }

        /* Top Navigation */
        .nav {
            position: sticky;
            top: 0;
            z-index: 40;
            background: var(--nav-bg);
            backdrop-filter: blur(14px);
            border-bottom: 1px solid var(--line);
        }
        .nav-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            height: 64px;
        }
        .brand { display: flex; align-items: center; gap: 10px; text-decoration: none; color: var(--ink); font-weight: 800; font-size: 16px; letter-spacing: -0.01em; }
        .mark {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background: linear-gradient(135deg, #2563eb, #0ea5e9);
            display: grid;
            place-items: center;
            font-size: 13px;
            color: #fff;
            box-shadow: 0 6px 16px rgba(37, 99, 235, 0.32);
        }
        .nav-links { display: flex; align-items: center; gap: 18px; }
        .nav-links a.txt { color: var(--text); text-decoration: none; font-size: 13px; font-weight: 500; }
        .nav-links a.txt:hover { color: #fff; }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 9px 16px;
            border-radius: 9px;
            font-size: 13.5px;
            font-weight: 600;
            text-decoration: none;
            border: 1px solid transparent;
            cursor: pointer;
            transition: background 0.15s, border-color 0.15s, color 0.15s;
        }
        .btn-primary { background: var(--accent); color: #fff; }
        .btn-primary:hover { background: var(--accent-hover); }
        .btn-ghost { background: var(--surface); border-color: var(--line-strong); color: var(--ink); }
        .btn-ghost:hover { background: var(--surface-hover); }
        .btn-sm { padding: 7px 14px; font-size: 13px; }

        /* Hero */
        .hero {
            position: relative;
            overflow: hidden;
            padding: 72px 0 64px;
            border-bottom: 1px solid var(--line);
            background:
                radial-gradient(circle at 78% 32%, rgba(56, 189, 248, 0.18), transparent 40%),
                linear-gradient(125deg, #070d1d 0%, #0d1a33 58%, #102a52 100%);
        }
        .hero.has-photo {
            background-size: cover;
            background-position: center;
        }
        .hero-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(95deg, rgba(5, 8, 17, 0.94) 0%, rgba(5, 8, 17, 0.80) 52%, rgba(5, 8, 17, 0.42) 100%);
        }
        .hero-content { position: relative; z-index: 2; max-width: 650px; }
        .eyebrow {
            display: inline-block;
            font-size: 11.5px;
            font-weight: 600;
            color: #93c5fd;
            background: rgba(59, 130, 246, 0.14);
            border: 1px solid rgba(59, 130, 246, 0.30);
            padding: 4px 12px;
            border-radius: 999px;
            margin-bottom: 16px;
        }
        h1 { font-size: 38px; line-height: 1.15; font-weight: 800; letter-spacing: -0.025em; margin-bottom: 14px; color: #fff; }
        .lead { font-size: 15.5px; color: var(--text); margin-bottom: 26px; max-width: 580px; }
        .hero-cta { display: flex; flex-wrap: wrap; gap: 10px; }

        /* Sections */
        .sec { padding: 48px 0; }
        .sec-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 14px; flex-wrap: wrap; margin-bottom: 22px; }
        .sec-title { font-size: 21px; font-weight: 800; letter-spacing: -0.015em; color: var(--ink); }
        .sec-sub { font-size: 13.5px; color: var(--muted); margin-top: 3px; }
        .live-tag {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            font-size: 12px;
            font-weight: 600;
            color: var(--muted);
            background: var(--card);
            border: 1px solid var(--line);
            padding: 6px 12px;
            border-radius: 999px;
        }
        .live-dot { width: 8px; height: 8px; border-radius: 50%; background: var(--ok); box-shadow: 0 0 8px rgba(52, 211, 153, 0.7); }

        /* Room Cards */
        .room-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 16px; }
        .room-card {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 14px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            transition: transform 0.16s ease, border-color 0.16s ease;
        }
        .room-card:hover { transform: translateY(-2px); border-color: var(--line-strong); }
        .room-media {
            position: relative;
            height: 150px;
            background: linear-gradient(135deg, #10203e 0%, #0b1326 60%, #172b52 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .room-media img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .room-media::after {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(to top, rgba(5, 8, 17, 0.78) 0%, rgba(5, 8, 17, 0.08) 65%);
        }
        .room-placeholder-icon { width: 42px; height: 42px; color: rgba(147, 197, 253, 0.55); position: relative; z-index: 1; }
        .room-badge-wrap { position: absolute; top: 12px; left: 12px; z-index: 2; }
        .room-body { padding: 16px; flex: 1; display: flex; flex-direction: column; gap: 6px; }
        .room-top { display: flex; align-items: baseline; justify-content: space-between; gap: 8px; }
        .room-code { font-size: 16px; font-weight: 700; color: #fff; }
        .room-cap { font-size: 12px; color: var(--muted); white-space: nowrap; }
        .room-meta { font-size: 12.5px; color: var(--muted); }
        .room-equip { font-size: 12px; color: var(--text); margin-top: 2px; }
        .room-foot {
            margin-top: auto;
            padding-top: 10px;
            border-top: 1px solid var(--line);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            font-size: 12px;
            color: var(--muted);
        }
        .room-foot a { color: #93c5fd; text-decoration: none; font-weight: 600; white-space: nowrap; }
        .room-foot a:hover { color: #fff; }

        /* Badges */
        .badge { display: inline-block; padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 700; backdrop-filter: blur(8px); }
        .b-ok { background: rgba(16, 185, 129, 0.22); color: #6ee7b7; border: 1px solid rgba(52, 211, 153, 0.35); }
        .b-warn { background: rgba(245, 158, 11, 0.22); color: #fcd34d; border: 1px solid rgba(251, 191, 36, 0.35); }
        .b-bad { background: rgba(239, 68, 68, 0.22); color: #fca5a5; border: 1px solid rgba(248, 113, 113, 0.35); }
        .b-info { background: rgba(59, 130, 246, 0.22); color: #93c5fd; border: 1px solid rgba(96, 165, 250, 0.35); }
        .b-muted { background: rgba(148, 163, 184, 0.16); color: #cbd5e1; border: 1px solid rgba(148, 163, 184, 0.26); }

        /* Split Panels: Checker + Schedule */
        .split { display: grid; grid-template-columns: 1fr 1.15fr; gap: 20px; align-items: start; }
        .panel {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 14px;
            padding: 22px;
        }
        .panel h3 { font-size: 17px; font-weight: 700; margin-bottom: 4px; }
        .panel-sub { font-size: 13px; color: var(--muted); margin-bottom: 18px; }
        .form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        .field-full { grid-column: 1 / -1; }
        label { display: block; font-size: 12px; font-weight: 600; color: var(--muted); margin-bottom: 5px; }
        input, select {
            width: 100%;
            padding: 9px 11px;
            border: 1px solid var(--line-strong);
            border-radius: 8px;
            font-size: 13.5px;
            background: rgba(5, 8, 17, 0.8);
            color: var(--ink);
            outline: none;
        }
        input:focus, select:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2); }
        select option { background: #0b1120; color: #f8fafc; }

        .result-box { margin-top: 16px; padding: 13px 15px; border-radius: 10px; font-size: 13px; line-height: 1.5; }
        .result-title { font-weight: 700; margin-bottom: 2px; font-size: 13.5px; }
        .res-available { background: rgba(16, 185, 129, 0.14); border: 1px solid rgba(52, 211, 153, 0.35); color: #a7f3d0; }
        .res-conflict, .res-maintenance { background: rgba(245, 158, 11, 0.14); border: 1px solid rgba(251, 191, 36, 0.35); color: #fde68a; }
        .res-error { background: rgba(239, 68, 68, 0.14); border: 1px solid rgba(248, 113, 113, 0.35); color: #fecaca; }
        .result-box .btn { margin-top: 10px; }

        /* Schedule Table */
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th {
            text-align: left;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--muted);
            padding: 9px 10px;
            border-bottom: 1px solid var(--line);
            background: rgba(5, 8, 17, 0.5);
        }
        td { padding: 11px 10px; border-bottom: 1px solid var(--line); color: var(--text); vertical-align: middle; }
        .empty-state {
            padding: 26px 16px;
            text-align: center;
            color: var(--muted);
            font-size: 13.5px;
            line-height: 1.6;
        }

        /* How it works */
        .steps-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; }
        .step-card {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 14px;
            padding: 20px;
        }
        .step-num {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            background: rgba(59, 130, 246, 0.18);
            border: 1px solid rgba(59, 130, 246, 0.32);
            color: #93c5fd;
            font-size: 13px;
            font-weight: 800;
            display: grid;
            place-items: center;
            margin-bottom: 12px;
        }
        .step-card h4 { font-size: 15px; font-weight: 700; margin-bottom: 5px; }
        .step-card p { font-size: 13px; color: var(--muted); }

        /* Footer */
        footer {
            border-top: 1px solid var(--line);
            padding: 24px 0;
            margin-top: 16px;
            color: var(--muted);
            font-size: 12.5px;
        }
        .foot-inner { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }

        @media (max-width: 900px) {
            .split, .steps-grid { grid-template-columns: 1fr; }
            h1 { font-size: 30px; }
            .nav-links a.txt { display: none; }
        }
        @media (max-width: 560px) {
            .form-grid { grid-template-columns: 1fr; }
            .wrap { padding: 0 16px; }
            .hero { padding: 52px 0 46px; }
        }
    </style>
</head>
<body>
<header class="nav">
    <div class="wrap nav-inner">
        <a href="{{ route('landing') }}" class="brand">
            <div class="mark">CS</div>
            <span>CampusSphere</span>
        </a>
        <div class="nav-links">
            <a href="#rooms" class="txt">Rooms</a>
            <a href="#availability-check" class="txt">Check a Slot</a>
            <a href="#schedule" class="txt">Today&rsquo;s Schedule</a>
            @auth
                <a href="{{ route('dashboard') }}" class="btn btn-primary btn-sm">Open Workspace</a>
            @else
                <a href="{{ route('login') }}" class="btn btn-primary btn-sm">Sign In</a>
            @endauth
        </div>
    </div>
</header>

<section class="hero {{ $heroImageUrl ? 'has-photo' : '' }}" @if($heroImageUrl) style="background-image: url('{{ $heroImageUrl }}');" @endif>
    <div class="hero-overlay"></div>
    <div class="wrap hero-content">
        <span class="eyebrow">Campus Room &amp; Study Space Guide</span>
        <h1>Find an open room without guessing or double-booking.</h1>
        <p class="lead">Browse classrooms, labs, and halls, see what is free or booked today, and test any time slot before signing in to reserve.</p>
        <div class="hero-cta">
            <a href="#availability-check" class="btn btn-primary">Check Room Availability</a>
            @auth
                <a href="{{ route('dashboard') }}" class="btn btn-ghost">Go to Dashboard</a>
            @else
                <a href="#rooms" class="btn btn-ghost">Browse Spaces</a>
            @endauth
        </div>
    </div>
</section>

<section class="sec" id="rooms">
    <div class="wrap">
        <div class="sec-head">
            <div>
                <h2 class="sec-title">Campus Spaces</h2>
                <p class="sec-sub">Live availability status across our listed classrooms, labs, and halls.</p>
            </div>
            <div class="live-tag">
                <span class="live-dot"></span>
                <span>Updated {{ now()->format('M d, Y') }} &middot; {{ now()->format('g:i A') }}</span>
            </div>
        </div>

        <div class="room-grid">
            @forelse($roomCards as $card)
                @php $room = $card['room']; @endphp
                <article class="room-card">
                    <div class="room-media">
                        @if($card['image_url'])
                            <img src="{{ $card['image_url'] }}" alt="{{ $room->room_type }} &mdash; {{ $room->room_code }}" loading="lazy">
                        @else
                            <svg class="room-placeholder-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                <path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 9h1"/><path d="M14 9h1"/><path d="M9 13h1"/><path d="M14 13h1"/>
                            </svg>
                        @endif
                        <div class="room-badge-wrap">
                            <span class="badge b-{{ $card['status_tone'] }}">{{ $card['status_label'] }}</span>
                        </div>
                    </div>
                    <div class="room-body">
                        <div class="room-top">
                            <div class="room-code">{{ $room->room_code }}</div>
                            <div class="room-cap">{{ $room->capacity }} seats</div>
                        </div>
                        <div class="room-meta">{{ $room->building }} &middot; {{ ucfirst($room->room_type) }}</div>
                        @if($room->equipment_summary)
                            <div class="room-equip">{{ $room->equipment_summary }}</div>
                        @endif
                        <div class="room-foot">
                            <span>{{ $card['status_note'] }}</span>
                            @if($room->is_active)
                                <a href="{{ route('landing', ['check_slot' => 1, 'room_id' => $room->id, 'date' => $checkInput['date'], 'start_time' => $checkInput['start_time'], 'end_time' => $checkInput['end_time']]) }}#availability-check">Check &rarr;</a>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="panel field-full">
                    <div class="empty-state">No rooms have been published yet. Please check back soon.</div>
                </div>
            @endforelse
        </div>
    </div>
</section>

<section class="sec" style="padding-top: 12px;">
    <div class="wrap split">
        <div class="panel" id="availability-check">
            <h3>Check if a time slot is free</h3>
            <p class="panel-sub">Test any room and time window instantly &mdash; no account needed to look up availability.</p>

            <form method="GET" action="{{ route('landing') }}#availability-check">
                <input type="hidden" name="check_slot" value="1">
                <div class="form-grid">
                    <div class="field-full">
                        <label for="room_id">Room</label>
                        <select id="room_id" name="room_id" required>
                            <option value="">Select a room&hellip;</option>
                            @foreach($rooms as $room)
                                <option value="{{ $room->id }}" {{ (string) $checkInput['room_id'] === (string) $room->id ? 'selected' : '' }}>
                                    {{ $room->room_code }} &mdash; {{ $room->building }} ({{ $room->capacity }} seats){{ $room->is_active ? '' : ' [Maintenance]' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field-full">
                        <label for="date">Date</label>
                        <input id="date" type="date" name="date" value="{{ $checkInput['date'] }}" required>
                    </div>
                    <div>
                        <label for="start_time">Start Time</label>
                        <input id="start_time" type="time" name="start_time" value="{{ $checkInput['start_time'] }}" required>
                    </div>
                    <div>
                        <label for="end_time">End Time</label>
                        <input id="end_time" type="time" name="end_time" value="{{ $checkInput['end_time'] }}" required>
                    </div>
                    <div class="field-full">
                        <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 4px;">Check Availability</button>
                    </div>
                </div>
            </form>

            @if($checkResult)
                <div class="result-box res-{{ $checkResult['state'] }}">
                    <div class="result-title">{{ $checkResult['title'] }}</div>
                    <div>{{ $checkResult['message'] }}</div>
                    @if($checkResult['state'] === 'available')
                        @auth
                            <a href="{{ route('bookings.index') }}" class="btn btn-primary btn-sm">Reserve This Room</a>
                        @else
                            <a href="{{ route('login') }}" class="btn btn-primary btn-sm">Sign In to Book</a>
                        @endauth
                    @endif
                </div>
            @endif
        </div>

        <div class="panel" id="schedule">
            <h3>Today&rsquo;s room schedule</h3>
            <p class="panel-sub">Busy time windows for {{ now()->format('l, M d, Y') }}. Personal names stay private.</p>

            @if($todaySchedule->isEmpty())
                <div class="empty-state">
                    All active rooms are open right now with no bookings scheduled today.<br>
                    @auth
                        <a href="{{ route('bookings.index') }}" style="color:#93c5fd; font-weight:600; text-decoration:none;">Reserve a slot from your workspace &rarr;</a>
                    @else
                        <a href="{{ route('login') }}" style="color:#93c5fd; font-weight:600; text-decoration:none;">Sign in with your campus account to book a time slot &rarr;</a>
                    @endauth
                </div>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Room</th>
                                <th>Location</th>
                                <th>Time Window</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($todaySchedule as $slot)
                                <tr>
                                    <td><strong>{{ $slot['room_code'] }}</strong></td>
                                    <td>{{ $slot['building'] }}</td>
                                    <td>{{ $slot['window'] }}</td>
                                    <td><span class="badge b-{{ $slot['tone'] }}">{{ $slot['state'] }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</section>

<section class="sec" style="padding-top: 8px;">
    <div class="wrap">
        <div class="sec-head">
            <div>
                <h2 class="sec-title">How booking works</h2>
                <p class="sec-sub">Three simple steps from checking space to confirming your reservation.</p>
            </div>
        </div>
        <div class="steps-grid">
            <div class="step-card">
                <div class="step-num">1</div>
                <h4>Browse open spaces</h4>
                <p>See which classrooms, labs, and halls are free right now or temporarily under maintenance.</p>
            </div>
            <div class="step-card">
                <div class="step-num">2</div>
                <h4>Check for overlaps</h4>
                <p>Pick your preferred date and time window to confirm no existing session overlaps with your plan.</p>
            </div>
            <div class="step-card">
                <div class="step-num">3</div>
                <h4>Sign in to reserve</h4>
                <p>Use your campus account to lock in the room and manage or cancel your bookings anytime.</p>
            </div>
        </div>
    </div>
</section>

<footer>
    <div class="wrap foot-inner">
        <span>CampusSphere &mdash; Smart Campus Room Scheduling</span>
        <span>Public view hides personal names and private meeting details.</span>
    </div>
</footer>
</body>
</html>