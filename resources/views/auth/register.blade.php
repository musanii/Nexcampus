<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Apply - NexCampus</title>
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
            <h1>Apply to join the college</h1>
            <p>Create an account, fill in your details, upload your documents and follow your application until you hear from us.</p>
        </div>
        <div class="brand-sub">Powered by Nexcore Systems</div>
    </section>

    <section class="auth-form-wrap">
        <form class="auth-form" method="POST" action="{{ route('applicant.register.store') }}">
            @csrf
            <div>
                <h2>Create your account</h2>
                <p class="hint">Already have one? <a href="{{ route('login') }}">Sign in</a></p>
            </div>

            <div class="field">
                <label for="name">Full name</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus autocomplete="name">
                @error('name') <span class="field-error" role="alert">{{ $message }}</span> @enderror
            </div>

            <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">
                @error('email') <span class="field-error" role="alert">{{ $message }}</span> @enderror
            </div>

            <div class="field">
                <label for="phone">Phone</label>
                <input id="phone" name="phone" type="text" value="{{ old('phone') }}" required autocomplete="tel">
                @error('phone') <span class="field-error" role="alert">{{ $message }}</span> @enderror
            </div>

            <div class="field">
                <label for="campus_id">Campus</label>
                <select id="campus_id" name="campus_id" required>
                    @foreach ($campuses as $campus)
                        <option value="{{ $campus->id }}" @selected(old('campus_id') == $campus->id)>{{ $campus->name }}</option>
                    @endforeach
                </select>
                @error('campus_id') <span class="field-error" role="alert">{{ $message }}</span> @enderror
            </div>

            <div class="field">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" required autocomplete="new-password">
                @error('password') <span class="field-error" role="alert">{{ $message }}</span> @enderror
            </div>

            <div class="field">
                <label for="password_confirmation">Confirm password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
            </div>

            <button type="submit" class="btn">Create account</button>
        </form>
    </section>
</div>
</body>
</html>
