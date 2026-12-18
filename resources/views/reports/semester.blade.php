<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>CampusSphere Semester Report</title>
<style>
body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; }
h1 { font-size: 20px; margin: 0; } h2 { font-size: 13px; margin: 18px 0 6px; border-bottom: 1px solid #999; padding-bottom: 3px; }
table { width: 100%; border-collapse: collapse; } td, th { border: 1px solid #ccc; padding: 4px 6px; text-align: left; } th { background: #eee; }
.muted { color: #666; }
</style></head><body>
<h1>CampusSphere · Semester Activity Summary</h1>
<p class="muted">{{ $from->format('d M Y') }} to {{ $to->format('d M Y') }} · generated {{ $generated->format('d M Y H:i') }} · F56</p>

<h2>1. Users</h2>
<table><tr>@foreach($users as $role => $c)<th>{{ $role }}</th>@endforeach</tr><tr>@foreach($users as $c)<td>{{ $c }}</td>@endforeach</tr></table>

<h2>2. Facility utilization (average {{ $util['overall'] }}% over {{ $util['days'] }} open days)</h2>
<table><tr><th>Room</th><th>Type</th><th>Bookings</th><th>Hours</th><th>Utilization</th><th>Seat use</th></tr>
@foreach($util['rows'] as $r)<tr><td>{{ $r['room']->room_code }}</td><td>{{ $r['room']->room_type }}</td><td>{{ $r['bookings'] }}</td><td>{{ $r['hours'] }}</td><td>{{ $r['util'] }}%</td><td>{{ $r['seat_use'] }}%</td></tr>@endforeach
</table>

<h2>3. Peer exchange and tutoring</h2>
<table><tr><th>Rentals by status</th><td>@forelse($rentals as $s => $c){{ $s }}: {{ $c }} &nbsp; @empty none @endforelse</td></tr>
<tr><th>Tutoring sessions by status</th><td>@forelse($tutoring as $s => $c){{ $s }}: {{ $c }} &nbsp; @empty none @endforelse</td></tr></table>

<h2>4. Examinations</h2>
<table><tr><th>Exam</th><th>Graded attempts</th><th>Average %</th></tr>
@forelse($exams as $title => $e)<tr><td>{{ $title }}</td><td>{{ $e['n'] }}</td><td>{{ $e['avg'] }}</td></tr>@empty<tr><td colspan="3">No graded exams.</td></tr>@endforelse</table>

<h2>5. Operations and governance</h2>
<table>
<tr><th>Maintenance reports</th><td>@forelse($maintenance as $s => $c){{ $s }}: {{ $c }} &nbsp; @empty none @endforelse</td></tr>
<tr><th>Safety reports</th><td>@forelse($safety as $s => $c){{ $s }}: {{ $c }} &nbsp; @empty none @endforelse</td></tr>
<tr><th>Club proposals</th><td>@forelse($clubs as $s => $c){{ $s }}: {{ $c }} &nbsp; @empty none @endforelse</td></tr>
<tr><th>Equipment late fees</th><td>{{ $late_fees }} tokens</td></tr>
<tr><th>Token ledger</th><td>debits {{ $ledger['debit'] }} = credits {{ $ledger['credit'] }} ({{ $ledger['balanced'] ? 'balanced' : 'NOT balanced' }})</td></tr>
</table>
</body></html>
