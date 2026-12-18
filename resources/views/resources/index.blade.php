@extends('layouts.app')
@section('title', 'Resource Catalog')
@section('header', 'F6 · Categorized Peer Resource & Textbook Catalog')
@section('subheader', 'List what you can lend; rent what you need. Course codes are matched without spaces (CSE 220 = CSE220).')
@section('content')
<div class="card">
    <form method="GET" class="form-grid">
        <div><label>Search title, description or course code</label><input name="search" value="{{ request('search') }}" placeholder="CSE220, calculator..."></div>
        <div><label>Category</label><select name="category"><option value="">All</option>@foreach($categories as $c)<option value="{{ $c }}" {{ request('category')===$c?'selected':'' }}>{{ str_replace('_',' ',$c) }} ({{ $counts[$c] ?? 0 }})</option>@endforeach</select></div>
        <div><button class="btn btn-primary" style="width:100%">Search</button></div>
        <div><a class="btn btn-outline" style="width:100%;text-align:center" href="{{ route('resources.stock') }}">Live stock (F7)</a></div>
    </form>
</div>
<div class="card">
    <div class="card-header"><div class="card-title">{{ $resources->count() }} items</div></div>
    <table>
        <thead><tr><th>Item</th><th>Category</th><th>Course</th><th>Condition</th><th>Daily fee</th><th>Free today</th><th>Owner</th><th></th></tr></thead>
        <tbody>
        @forelse($resources as $r)
            <tr>
                <td><strong>{{ $r->title }}</strong><div class="muted">{{ \Illuminate\Support\Str::limit($r->description, 60) }}</div></td>
                <td>{{ str_replace('_',' ',$r->category) }}</td><td class="mono">{{ $r->course_code }}</td><td>{{ $r->condition }}</td>
                <td>{{ $r->daily_fee }} tk</td>
                <td><span class="badge {{ $r->free_now > 0 ? 'b-ok' : 'b-bad' }}">{{ $r->free_now }} / {{ $r->quantity }}</span></td>
                <td>{{ $r->owner->name }}<div class="muted">trust {{ $r->owner->trust_score }}</div></td>
                <td><a class="btn btn-outline btn-sm" href="{{ route('resources.show', $r) }}">Calendar & quote</a></td>
            </tr>
        @empty<tr><td colspan="8" class="muted">No items match.</td></tr>@endforelse
        </tbody>
    </table>
</div>
@if(auth()->user()->hasPermission('resources.list'))
<div class="card">
    <div class="card-header"><div class="card-title">List an item</div></div>
    <form method="POST" action="{{ route('resources.store') }}" enctype="multipart/form-data" class="form-grid">
        @csrf
        <div><label>Title</label><input name="title" value="{{ old('title') }}" required></div>
        <div><label>Category</label><select name="category">@foreach($categories as $c)<option value="{{ $c }}">{{ str_replace('_',' ',$c) }}</option>@endforeach</select></div>
        <div><label>Course code (optional)</label><input name="course_code" value="{{ old('course_code') }}" placeholder="CSE220"></div>
        <div><label>Condition</label><select name="condition">@foreach(array_keys(config('campussphere.conditions')) as $c)<option>{{ $c }}</option>@endforeach</select></div>
        <div><label>Item value (tokens)</label><input type="number" name="item_value" value="{{ old('item_value', 800) }}" min="0" required></div>
        <div><label>Daily fee (tokens)</label><input type="number" name="daily_fee" value="{{ old('daily_fee', 20) }}" min="0" required></div>
        <div><label>Quantity</label><input type="number" name="quantity" value="{{ old('quantity', 1) }}" min="1" required></div>
        <div><label>Photo</label><input type="file" name="photo" accept="image/*"></div>
        <div style="grid-column:1/-1"><label>Description</label><textarea name="description">{{ old('description') }}</textarea></div>
        <div><button class="btn btn-primary" style="width:100%">List item</button></div>
    </form>
</div>
@endif
@endsection
