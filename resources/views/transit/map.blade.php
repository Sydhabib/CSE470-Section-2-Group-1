@extends('layouts.app')
@section('title', 'Fleet map')
@section('header', 'F42 · Real-Time Fleet Vehicle GPS Map Tracker')
@section('subheader', 'Vehicles send GPS from the driver console every few seconds; this map refreshes every 5 seconds. Grey = no signal for 2+ minutes.')
@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
@endpush
@section('content')
<div class="grid-2" style="grid-template-columns: 2fr 1fr">
    <div class="card"><div id="map" style="height:520px;border-radius:10px"></div></div>
    <div class="card"><div class="card-header"><div class="card-title">Vehicles <span class="muted" id="t"></span></div></div><div id="side"></div></div>
</div>
@endsection
@push('scripts')
<script>
function safeColor(c, fallback) {
    return typeof c === 'string' && /^(#[0-9a-fA-F]{3,8}|[a-zA-Z]{3,20})$/.test(c) ? c : fallback;
}
function clampLoad(n) {
    var v = Number(n);
    return Number.isFinite(v) ? Math.max(0, Math.min(100, v)) : 0;
}
function textEl(tag, text, cls) {
    var el = document.createElement(tag);
    if (cls) el.className = cls;
    el.textContent = text;
    return el;
}

var map = L.map('map').setView([23.7808, 90.4120], 13);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {maxZoom: 19, attribution: '&copy; OpenStreetMap'}).addTo(map);
var routes = @json($routesJson);
var bounds = [];
routes.forEach(function (r) {
    var color = safeColor(r.color, '#2563eb');
    var pts = r.stops.map(function (s) { return [Number(s[0]), Number(s[1])]; });
    bounds = bounds.concat(pts);
    L.polyline(pts, {color: color, weight: 4, opacity: .7}).addTo(map);
    r.stops.forEach(function (s) {
        L.circleMarker([Number(s[0]), Number(s[1])], {radius: 5, color: color})
            .addTo(map)
            .bindTooltip(textEl('span', String(r.code || '') + ': ' + String(s[2] || '')));
    });
});
if (bounds.length) map.fitBounds(bounds, {padding: [30, 30]});

var markers = Object.create(null);
var side = document.getElementById('side');
var timeEl = document.getElementById('t');

function load() {
    fetch(@json(route('transit.feed')), {headers: {'Accept': 'application/json'}})
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (j) {
            if (!j) return;
            timeEl.textContent = j.time || '';
            var frag = document.createDocumentFragment();
            var alerts = j.alerts || [];
            var vehicles = j.vehicles || [];

            alerts.forEach(function (a) {
                var cls = 'alert ' + (a.type === 'emergency' ? 'alert-bad' : 'alert-ok');
                var alertDiv = textEl('div', String(a.type || '') + ' ' + String(a.route || '') + ': ' + String(a.message || ''), cls);
                frag.insertBefore(alertDiv, frag.firstChild);
            });

            vehicles.forEach(function (v) {
                var plate = String(v.plate || '');
                var route = String(v.route || '');
                var occ = Number(v.occupancy) || 0;
                var cap = Number(v.capacity) || 0;
                var speed = Number(v.speed) || 0;
                var loadPct = clampLoad(v.load);

                if (v.lat != null && v.lng != null && Number.isFinite(Number(v.lat)) && Number.isFinite(Number(v.lng))) {
                    var lat = Number(v.lat), lng = Number(v.lng);
                    var col = v.stale ? '#64748b' : safeColor(v.color, '#2563eb');
                    var tip = textEl('span', plate + ' (' + route + ') ' + occ + '/' + cap);
                    if (!markers[v.id]) {
                        markers[v.id] = L.circleMarker([lat, lng], {radius: 10, weight: 3, fillOpacity: .9})
                            .addTo(map)
                            .bindTooltip(tip);
                    } else {
                        markers[v.id].setTooltipContent(tip);
                    }
                    markers[v.id].setLatLng([lat, lng]).setStyle({color: '#fff', fillColor: col});
                }

                var next = (v.etas && v.etas[0])
                    ? String(v.etas[0].stop || '') + ' in ' + String(v.etas[0].minutes) + ' min'
                    : 'no ETA';

                var wrap = document.createElement('div');
                wrap.style.marginBottom = '10px';
                wrap.appendChild(textEl('b', plate));
                wrap.appendChild(document.createTextNode(' '));
                wrap.appendChild(textEl('span', route + ' · ' + speed + ' km/h · ' + String(v.last_ping || 'never'), 'muted'));

                var bar = document.createElement('div');
                bar.className = 'bar';
                var fill = document.createElement('span');
                fill.style.width = loadPct + '%';
                fill.style.background = loadPct >= 90 ? '#ef4444' : loadPct >= 70 ? '#f59e0b' : '#10b981';
                bar.appendChild(fill);
                wrap.appendChild(bar);

                wrap.appendChild(textEl('div', occ + '/' + cap + ' on board · next: ' + next, 'muted'));
                frag.appendChild(wrap);
            });

            if (!vehicles.length && !alerts.length) {
                frag.appendChild(textEl('p', 'No vehicles in service.', 'muted'));
            }

            side.replaceChildren(frag);
        });
}
load(); setInterval(load, 5000);
</script>
@endpush