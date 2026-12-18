@extends('layouts.app')
@section('title', 'RBAC Matrix')
@section('header', 'F3 · Role-Based Access Control Permission Matrix')
@section('subheader', 'Tick what each role may do. Routes check this matrix through the perm: middleware; admin always has every permission.')
@section('content')
<form method="POST" action="{{ route('permissions.save') }}">
    @csrf @method('PUT')
    <div class="card">
        <table>
            <thead><tr><th>Permission</th>@foreach($roles as $r)<th style="text-align:center;">{{ $r }}</th>@endforeach<th style="text-align:center;">admin</th></tr></thead>
            <tbody>
            @foreach($groups as $group => $perms)
                <tr><td colspan="{{ count($roles) + 2 }}" style="color:#93c5fd;font-weight:700;padding-top:14px;">{{ $group }}</td></tr>
                @foreach($perms as $key => $label)
                    <tr>
                        <td>{{ $label }} <span class="muted mono">{{ $key }}</span></td>
                        @foreach($roles as $r)
                            <td style="text-align:center;"><input type="checkbox" style="width:auto" name="grid[{{ $r }}][{{ $key }}]" value="1" {{ in_array($key, $matrix[$r] ?? []) ? 'checked' : '' }}></td>
                        @endforeach
                        <td style="text-align:center;">&#10003;</td>
                    </tr>
                @endforeach
            @endforeach
            </tbody>
        </table>
        <div class="section-gap"><button class="btn btn-primary">Save matrix</button></div>
    </div>
</form>
@endsection
