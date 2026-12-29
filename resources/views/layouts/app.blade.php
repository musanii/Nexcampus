<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'NexCampus')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/nexcampus.css') }}">
</head>
<body>
<div class="shell">
    <nav class="sidebar" aria-label="Main">
        <div class="brand">
            <span class="brand-mark" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 36 36"><path d="M10 26V10l16 16V10" fill="none" stroke="#0A3B36" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </span>
            <div>
                <div class="brand-name">NexCampus</div>
                <div class="brand-sub">{{ auth()->user()->campus->name ?? 'All campuses' }}</div>
            </div>
        </div>

        <div class="nav">
            <a href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>Dashboard</a>
            @if (auth()->user()->hasRole('applicant'))
                <a href="{{ route('applications.show') }}" @if (request()->routeIs('applications.show')) aria-current="page" @endif>My application</a>
            @endif
            @if (auth()->user()->hasAnyRole(['admissions_officer', 'admin', 'super_admin']))
                <a href="{{ route('admissions.index') }}" @if (request()->routeIs('admissions.*')) aria-current="page" @endif>Applications</a>
            @endif
            @if (auth()->user()->hasRole('student'))
                <a href="{{ route('fees.mine') }}" @if (request()->routeIs('fees.mine')) aria-current="page" @endif>My fees</a>
            @endif
            @if (auth()->user()->hasAnyRole(['accountant', 'admin', 'super_admin']))
                <a href="{{ route('fees.structures.index') }}" @if (request()->routeIs('fees.structures.*')) aria-current="page" @endif>Fee structures</a>
                <a href="{{ route('fees.invoices.index') }}" @if (request()->routeIs('fees.invoices.index')) aria-current="page" @endif>Invoices</a>
                <a href="{{ route('fees.payments.index') }}" @if (request()->routeIs('fees.payments.*')) aria-current="page" @endif>Payments</a>
            @endif
            @if (auth()->user()->hasAnyRole(['admin', 'super_admin']))
                <a href="{{ route('programmes.index') }}" @if (request()->routeIs('programmes.*')) aria-current="page" @endif>Programmes</a>
                <a href="{{ route('campuses.index') }}" @if (request()->routeIs('campuses.*')) aria-current="page" @endif>Campuses</a>
            @endif
        </div>

        <div class="sidebar-foot">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-quiet">Sign out</button>
            </form>
            <p>Powered by Nexcore Systems</p>
        </div>
    </nav>

    <main class="content">
        <header class="topbar">
            <div>
                <div class="eyebrow">@yield('eyebrow')</div>
                <h1 class="page-title">@yield('heading')</h1>
            </div>
            <div class="user-chip">
                <div class="avatar" aria-hidden="true">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
                <div>
                    <div class="user-name">{{ auth()->user()->name }}</div>
                    <div class="user-meta">{{ auth()->user()->reference_no ?? auth()->user()->email }}</div>
                </div>
            </div>
        </header>

        @if (session('status'))
            <div class="notice" role="status">{{ session('status') }}</div>
        @endif

        @yield('content')
    </main>
</div>
</body>
</html>
