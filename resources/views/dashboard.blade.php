@extends('layouts.app')
@use('App\Support\Money')

@section('title', 'Dashboard - NexCampus')
@section('eyebrow', $user->campus->name ?? 'All campuses')
@section('heading', 'Welcome back, '.$user->name)

@section('content')
    @if ($account)
        <section class="stats" aria-label="Your fees">
            <div class="card">
                <div class="stat-label">Fee balance</div>
                <div class="stat-value">{{ Money::format($account->balanceCents()) }}</div>
                <div>
                    @if ($account->isCleared())
                        <span class="badge badge-ok">Cleared</span>
                    @else
                        <span class="badge badge-warn">Not cleared</span>
                    @endif
                </div>
                <a href="{{ route('fees.mine') }}">View fee statement</a>
            </div>
        </section>
    @endif

    <section class="grid" aria-label="Your account">
        <div class="card">
            <h2>Your account</h2>
            <div>
                <div class="eyebrow">Signed in as</div>
                <div class="user-name">{{ $user->email }}</div>
            </div>
            <div>
                <div class="eyebrow">Campus</div>
                <div class="user-name">{{ $user->campus->name ?? 'All campuses' }}</div>
            </div>
            <div>
                <div class="eyebrow">Roles</div>
                <div>
                    @forelse ($roles as $role)
                        <span class="badge badge-info">{{ str_replace('_', ' ', $role) }}</span>
                    @empty
                        <span class="badge badge-warn">No role assigned</span>
                    @endforelse
                </div>
            </div>
        </div>
    </section>
@endsection
