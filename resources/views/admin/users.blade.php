@extends('layouts.app')

@section('content')
<h3 class="mb-3">Administrative Account Flagging &amp; Suspension (F10)</h3>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.users.index') }}" class="row g-2">
            <div class="col-md-5">
                <input type="text" name="search" class="form-control" placeholder="Search name, email, or ID..." value="{{ request('search') }}">
            </div>
            <div class="col-md-3">
                <select name="role" class="form-select">
                    <option value="">All Roles</option>
                    <option value="student" @selected(request('role') === 'student')>Student</option>
                    <option value="tutor" @selected(request('role') === 'tutor')>Tutor</option>
                    <option value="faculty" @selected(request('role') === 'faculty')>Faculty</option>
                    <option value="admin" @selected(request('role') === 'admin')>Admin</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">All Statuses</option>
                    <option value="active" @selected(request('status') === 'active')>Active</option>
                    <option value="suspended" @selected(request('status') === 'suspended')>Suspended</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">Filter</button>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Name &amp; Email</th>
                    <th>Role</th>
                    <th>Account Status</th>
                    <th>Flag / Suspension Reason</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $u)
                <tr>
                    <td>{{ $u->student_id ?? 'N/A' }}</td>
                    <td>
                        <div class="fw-bold">{{ $u->name }}</div>
                        <div class="text-muted small">{{ $u->email }}</div>
                    </td>
                    <td><span class="badge bg-secondary text-uppercase">{{ $u->role }}</span></td>
                    <td>
                        @if($u->is_suspended)
                            <span class="badge bg-danger">Suspended</span>
                        @else
                            <span class="badge bg-success">Active</span>
                        @endif
                    </td>
                    <td>{{ $u->flag_reason ?? '—' }}</td>
                    <td>
                        @if($u->id === auth()->id())
                            <span class="text-muted small">Current Admin</span>
                        @elseif($u->is_suspended)
                            <form method="POST" action="{{ route('admin.users.restore', $u) }}">
                                @csrf @method('PATCH')
                                <button class="btn btn-sm btn-success" type="submit">Restore Access</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('admin.users.suspend', $u) }}" class="d-flex gap-1">
                                @csrf @method('PATCH')
                                <input type="text" name="flag_reason" class="form-control form-control-sm" placeholder="Reason (min 5 chars)" required>
                                <button class="btn btn-sm btn-danger" type="submit">Suspend</button>
                            </form>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
