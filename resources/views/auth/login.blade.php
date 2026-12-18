<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — CampusSphere</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #0f172a; min-height: 100vh; display: grid; place-items: center; padding: 20px; }
        .box { background: #fff; width: 100%; max-width: 420px; border-radius: 12px; padding: 28px; box-shadow: 0 20px 40px rgba(0,0,0,0.35); }
        .top { display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px; }
        .brand { font-weight: 800; font-size: 18px; color: #0f172a; }
        .back { font-size: 12px; color: #2563eb; text-decoration: none; font-weight: 600; }
        label { display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px; margin-top: 12px; }
        input { width: 100%; padding: 9px 11px; border: 1px solid #cbd5e1; border-radius: 7px; font-size: 13px; }
        .btn { width: 100%; margin-top: 18px; padding: 10px; background: #2563eb; color: #fff; border: none; border-radius: 7px; font-weight: 700; font-size: 13px; cursor: pointer; }
        .err { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 10px; border-radius: 7px; font-size: 12px; margin-bottom: 10px; }
        .demo { margin-top: 18px; padding-top: 14px; border-top: 1px solid #e2e8f0; font-size: 11px; color: #475569; line-height: 1.6; }
    </style>
</head>
<body>
<div class="box">
    <div class="top">
        <span class="brand">CampusSphere Login</span>
        <a href="{{ route('landing') }}" class="back">&larr; Public Portal</a>
    </div>
    @if($errors->any())
        <div class="err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    @endif
    <form method="POST" action="{{ route('login.post') }}">
        @csrf
        <label>Institutional Email</label>
        <input type="email" name="email" value="{{ old('email') }}" required autofocus>
        <label>Password</label>
        <input type="password" name="password" required>
        <button type="submit" class="btn">Sign In to Workspace</button>
    </form>
    <div class="demo">
        <strong>Verified Evaluation Accounts (Password: <code>password123</code>)</strong><br>
        Admin: <code>admin@campussphere.edu</code><br>
        Faculty: <code>faculty@campussphere.edu</code><br>
        Student: <code>habib@campussphere.edu</code> · Tutor: <code>tutor@campussphere.edu</code>
    </div>
</div>
</body>
</html>
