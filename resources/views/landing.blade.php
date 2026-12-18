<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CampusSphere — Smart Campus Logistics & Academic Operations</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f8fafc; color: #0f172a; line-height: 1.55; }
        .nav { background: #0f172a; color: #fff; padding: 14px 32px; display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .brand { display: flex; align-items: center; gap: 10px; font-weight: 800; font-size: 17px; }
        .mark { width: 32px; height: 32px; border-radius: 8px; background: linear-gradient(135deg,#2563eb,#0ea5e9); display: grid; place-items: center; font-size: 13px; }
        .hero { background: linear-gradient(135deg, #0f172a 0%, #1e293b 65%, #1d4ed8 140%); color: #fff; padding: 56px 32px; }
        .wrap { max-width: 1180px; margin: 0 auto; }
        .eyebrow { display: inline-block; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; background: rgba(37,99,235,0.3); border: 1px solid rgba(147,197,253,0.4); color: #bfdbfe; padding: 4px 10px; border-radius: 999px; margin-bottom: 14px; }
        h1 { font-size: 34px; font-weight: 800; letter-spacing: -0.02em; max-width: 720px; margin-bottom: 12px; }
        .lead { color: #cbd5e1; max-width: 680px; font-size: 15px; margin-bottom: 24px; }
        .btn { display: inline-block; padding: 10px 18px; border-radius: 8px; font-weight: 700; font-size: 13px; text-decoration: none; }
        .btn-blue { background: #2563eb; color: #fff; }
        .btn-ghost { background: rgba(255,255,255,0.1); color: #fff; border: 1px solid rgba(255,255,255,0.2); margin-left: 8px; }
        .metrics { display: grid; grid-template-columns: repeat(4, minmax(0,1fr)); gap: 14px; margin-top: -28px; }
        .m-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 18px; box-shadow: 0 4px 12px rgba(15,23,42,0.04); }
        .m-k { font-size: 11px; font-weight: 700; text-transform: uppercase; color: #64748b; }
        .m-v { font-size: 26px; font-weight: 800; color: #0f172a; margin-top: 4px; }
        .sec { padding: 36px 32px; }
        .sec-title { font-size: 18px; font-weight: 800; margin-bottom: 6px; }
        .sec-sub { font-size: 13px; color: #475569; margin-bottom: 18px; }
        .grid-2 { display: grid; grid-template-columns: 1.3fr 1fr; gap: 20px; }
        .panel { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 20px; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th { text-align: left; font-size: 11px; text-transform: uppercase; color: #64748b; padding: 8px 10px; border-bottom: 1px solid #e2e8f0; }
        td { padding: 10px; border-bottom: 1px solid #f1f5f9; }
        .domain-grid { display: grid; grid-template-columns: repeat(4, minmax(0,1fr)); gap: 14px; margin-top: 20px; }
        .d-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 16px; }
        .d-tag { font-size: 11px; font-weight: 700; color: #2563eb; text-transform: uppercase; }
        .d-card h3 { font-size: 14px; margin: 6px 0; }
        .d-card p { font-size: 12px; color: #475569; }
        .notice { padding: 10px 12px; border-left: 3px solid #2563eb; background: #f1f5f9; border-radius: 0 7px 7px 0; margin-bottom: 10px; font-size: 13px; }
        @media (max-width: 900px) { .metrics, .grid-2, .domain-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<header class="nav">
    <div class="brand"><div class="mark">CS</div><span>CampusSphere</span></div>
    <div>
        @auth
            <a href="{{ route('dashboard') }}" class="btn btn-blue">Open Command Workspace</a>
        @else
            <a href="{{ route('login') }}" class="btn btn-blue">Institutional Sign In</a>
        @endauth
    </div>
</header>

<section class="hero">
    <div class="wrap">
        <span class="eyebrow">BRACU CSE470 · Unified Academic & Facility Operations</span>
        <h1>Real-Time Campus Room Allocation, Conflict Resolution & Peer Logistics</h1>
        <p class="lead">CampusSphere centralizes classroom and laboratory availability, conflict-free reservation scheduling, governance enforcement, peer resource handovers, and academic assessments in one verified portal.</p>
        @auth
            <a href="{{ route('dashboard') }}" class="btn btn-blue">Go to Campus Pulse Dashboard</a>
            <a href="{{ route('rooms.index') }}" class="btn btn-ghost">Check Live Room Slots</a>
        @else
            <a href="{{ route('login') }}" class="btn btn-blue">Sign In to CampusSphere</a>
        @endauth
    </div>
</section>

<div class="wrap" style="padding: 0 32px;">
    <div class="metrics">
        <div class="m-card"><div class="m-k">Active Campus Spaces</div><div class="m-v">{{ $stats['active_rooms'] }}</div></div>
        <div class="m-card"><div class="m-k">Total Seat Capacity</div><div class="m-v">{{ $stats['total_capacity'] }}</div></div>
        <div class="m-card"><div class="m-k">Today's Confirmed Slots</div><div class="m-v">{{ $stats['today_bookings'] }}</div></div>
        <div class="m-card"><div class="m-k">Verified Active Accounts</div><div class="m-v">{{ $stats['verified_users'] }}</div></div>
    </div>
</div>

<section class="sec">
    <div class="wrap">
        <div class="grid-2">
            <div class="panel">
                <div class="sec-title">Live Facility Schedule Board ({{ now()->format('M d, Y') }})</div>
                <div class="sec-sub">Real-time confirmed allocations across lecture rooms, labs, and auditoriums.</div>
                <table>
                    <thead><tr><th>Room</th><th>Course / Event</th><th>Time Window</th><th>Reserved By</th></tr></thead>
                    <tbody>
                    @forelse($todaySchedule as $slot)
                        <tr>
                            <td><strong>{{ $slot->room->room_code }}</strong></td>
                            <td>{{ $slot->course_or_event }}</td>
                            <td>{{ substr($slot->start_time,0,5) }} – {{ substr($slot->end_time,0,5) }}</td>
                            <td>{{ $slot->user->name ?? 'Faculty' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" style="color:#64748b;">No reservations scheduled yet today. All active rooms are open for booking.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div class="panel">
                <div class="sec-title">Campus Operations & Governance Updates</div>
                <div class="sec-sub">Regular system status and role access guidelines.</div>
                <div class="notice"><strong>Facility Booking Engine (F6–F7 Live):</strong> Time-overlap conflict detection and capacity validation are active across all campus buildings.</div>
                <div class="notice"><strong>Account Governance (F10 Live):</strong> Suspended accounts are automatically blocked from session access and room reservations.</div>
                <div class="notice"><strong>Role Demo Access:</strong> Sign in with <code>admin@campussphere.edu</code>, <code>faculty@campussphere.edu</code>, <code>habib@campussphere.edu</code>, or <code>tutor@campussphere.edu</code> (Password: <code>password123</code>).</div>
            </div>
        </div>

        <div class="domain-grid">
            <div class="d-card"><div class="d-tag">Domain 01 · F1–F5</div><h3>Peer Resource Exchange</h3><p>Equipment cataloging, live stock tracking, security deposit calculation, and PIN-verified handovers.</p></div>
            <div class="d-card"><div class="d-tag">Domain 02 · F6–F10 (Active)</div><h3>Facilities & Smart Logistics</h3><p>Slot-based room availability engine, conflict-free reservations, seat planner, QR attendance, and user governance.</p></div>
            <div class="d-card"><div class="d-tag">Domain 03 · F11–F15</div><h3>Peer Tutoring Services</h3><p>Verified tutor directory, availability slots, session booking, PIN handover, and feedback logs.</p></div>
            <div class="d-card"><div class="d-tag">Domain 04 · F16–F20</div><h3>Academic Assessment Engine</h3><p>Tagged question repository, rule-based exam builder, auto-saved timed tests, grading, and re-evaluation.</p></div>
        </div>
    </div>
</section>
</body>
</html>
