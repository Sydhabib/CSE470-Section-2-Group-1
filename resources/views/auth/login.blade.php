<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In &mdash; CampusSphere</title>
    <style>
        :root {
            --canvas: #050811;
            --card: rgba(13, 20, 36, 0.9);
            --surface: rgba(15, 23, 42, 0.78);
            --line: rgba(148, 163, 184, 0.16);
            --line-strong: rgba(148, 163, 184, 0.26);
            --ink: #f8fafc;
            --text: #cbd5e1;
            --muted: #94a3b8;
            --accent: #3b82f6;
            --accent-hover: #2563eb;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background:
                radial-gradient(circle at 15% 15%, rgba(37, 99, 235, 0.20), transparent 42%),
                radial-gradient(circle at 85% 85%, rgba(14, 165, 233, 0.12), transparent 38%),
                var(--canvas);
            color: var(--ink);
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 20px;
        }
        .box {
            background: var(--card);
            backdrop-filter: blur(16px);
            border: 1px solid var(--line);
            width: 100%;
            max-width: 420px;
            border-radius: 16px;
            padding: 32px;
            box-shadow: 0 24px 50px rgba(0, 0, 0, 0.45);
        }
        .brand-row { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 22px; }
        .brand { display: flex; align-items: center; gap: 10px; text-decoration: none; color: var(--ink); }
        .mark {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background: linear-gradient(135deg, #2563eb, #0ea5e9);
            display: grid;
            place-items: center;
            font-weight: 800;
            font-size: 13px;
            color: #fff;
            box-shadow: 0 6px 18px rgba(37, 99, 235, 0.35);
        }
        .brand-name { font-weight: 800; font-size: 16px; letter-spacing: -0.01em; }
        .back { font-size: 12px; color: #93c5fd; text-decoration: none; font-weight: 600; }
        .back:hover { color: #fff; }
        h1 { font-size: 20px; font-weight: 700; margin-bottom: 4px; }
        .sub { font-size: 13px; color: var(--muted); margin-bottom: 20px; line-height: 1.5; }
        label { display: block; font-size: 12px; font-weight: 600; color: var(--muted); margin-bottom: 6px; margin-top: 14px; }
        input {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--line-strong);
            border-radius: 9px;
            font-size: 14px;
            background: rgba(5, 8, 17, 0.78);
            color: var(--ink);
            outline: none;
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        input::placeholder { color: #64748b; }
        input:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2); }
        .btn {
            width: 100%;
            margin-top: 22px;
            padding: 11px 14px;
            background: var(--accent);
            color: #fff;
            border: none;
            border-radius: 9px;
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
            transition: background 0.15s;
        }
        .btn:hover { background: var(--accent-hover); }
        .err {
            background: rgba(239, 68, 68, 0.14);
            border: 1px solid rgba(239, 68, 68, 0.35);
            color: #fca5a5;
            padding: 10px 12px;
            border-radius: 9px;
            font-size: 12.5px;
            margin-bottom: 14px;
        }
        .foot {
            margin-top: 20px;
            padding-top: 16px;
            border-top: 1px solid var(--line);
            font-size: 12px;
            color: var(--muted);
            text-align: center;
            line-height: 1.5;
        }
    </style>
</head>
<body>
<div class="box">
    <div class="brand-row">
        <a href="{{ route('landing') }}" class="brand">
            <div class="mark">CS</div>
            <span class="brand-name">CampusSphere</span>
        </a>
        <a href="{{ route('landing') }}" class="back">&larr; Back Home</a>
    </div>

    <h1>Welcome back</h1>
    <p class="sub">Sign in with your campus email to book rooms and manage your reservations.</p>

    @if($errors->any())
        <div class="err">
            @foreach($errors->all() as $e)
                <div>{{ $e }}</div>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('login.post') }}">
        @csrf
        <label for="email">Campus Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="you@campussphere.edu" autocomplete="username" required autofocus>

        <label for="password">Password</label>
        <input id="password" type="password" name="password" placeholder="Enter your password" autocomplete="current-password" required>

        <button type="submit" class="btn">Sign In</button>
    </form>

    <div class="foot">
        New here? <a href="{{ route('register') }}">Create an account with your institutional email</a>.<br>Forgot your password? Contact your campus administrator.
    </div>
</div>
</body>
</html>