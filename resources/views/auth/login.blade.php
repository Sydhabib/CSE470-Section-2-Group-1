@extends('layouts.app')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold">Sign In to CampusSphere</div>
            <div class="card-body">
                <form method="POST" action="{{ route('login.post') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">University Email</label>
                        <input type="email" name="email" class="form-control" value="{{ old('email', 'admin@campussphere.edu') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" value="password123" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Login</button>
                </form>
                <hr>
                <small class="text-muted">
                    Test Accounts (password: <code>password123</code>):<br>
                    Admin: <code>admin@campussphere.edu</code><br>
                    Student: <code>habib@campussphere.edu</code>
                </small>
            </div>
        </div>
    </div>
</div>
@endsection
