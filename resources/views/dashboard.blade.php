@extends('layouts.app')

@section('title', 'Dashboard - NexCampus')
@section('eyebrow', $user->campus->name ?? 'All campuses')
@section('heading', 'Welcome back, '.$user->name)

@section('content')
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
