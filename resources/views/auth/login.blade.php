<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in - NexCampus</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/nexcampus.css') }}">
</head>
<body>
<div class="auth">
    <section class="auth-brand">
        <div class="brand">
            <span class="brand-mark" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 36 36"><path d="M10 26V10l16 16V10" fill="none" stroke="#0A3B36" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </span>
            <div class="brand-name">NexCampus</div>
        </div>
        <div>
            <h1>One login for everything at your college</h1>
            <p>Fees, exams, results, e-learning, library and hostel, all from one account.</p>
        </div>
        <div class="brand-sub">Powered by Nexcore Systems</div>
    </section>

    <section class="auth-form-wrap">
        <form class="auth-form" method="POST" action="{{ route('login.store') }}">
            @csrf
            <div>
                <h2>Sign in</h2>
                <p class="hint">Use your email, or your admission or staff number.</p>
            </div>

            <div class="field">
                <label for="login">Email or number</label>
                <input id="login" name="login" type="text" value="{{ old('login') }}" required autofocus autocomplete="username">
                @error('login')
                    <span class="field-error" role="alert">{{ $message }}</span>
                @enderror
            </div>

            <div class="field">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" required autocomplete="current-password">
                @error('password')
                    <span class="field-error" role="alert">{{ $message }}</span>
                @enderror
            </div>

            <label class="check"><input type="checkbox" name="remember" value="1">Keep me signed in on this device</label>

            <button type="submit" class="btn">Sign in</button>

            <p class="hint">Applying to join? <a href="{{ route('applicant.register') }}">Create an applicant account</a></p>
        </form>
    </section>
</div>
</body>
</html>
