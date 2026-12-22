@extends('layouts.app')

@section('title', 'Campuses - NexCampus')
@section('eyebrow', 'Administration')
@section('heading', 'Campuses')

@section('content')
    <section class="card" aria-label="Campus list">
        <h2>All campuses</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Code</th>
                        <th>Phone</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($campuses as $campus)
                        <tr>
                            <td>{{ $campus->name }}</td>
                            <td>{{ $campus->code }}</td>
                            <td>{{ $campus->phone ?? '-' }}</td>
                            <td>
                                @if ($campus->is_active)
                                    <span class="badge badge-ok">Active</span>
                                @else
                                    <span class="badge badge-bad">Inactive</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4">No campuses yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card" aria-label="Add a campus">
        <h2>Add a campus</h2>
        <form method="POST" action="{{ route('campuses.store') }}" class="form-grid">
            @csrf
            <div class="field">
                <label for="name">Name</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required>
                @error('name') <span class="field-error" role="alert">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label for="code">Code</label>
                <input id="code" name="code" type="text" value="{{ old('code') }}" required>
                @error('code') <span class="field-error" role="alert">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label for="phone">Phone</label>
                <input id="phone" name="phone" type="text" value="{{ old('phone') }}">
                @error('phone') <span class="field-error" role="alert">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}">
                @error('email') <span class="field-error" role="alert">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label for="address">Address</label>
                <input id="address" name="address" type="text" value="{{ old('address') }}">
                @error('address') <span class="field-error" role="alert">{{ $message }}</span> @enderror
            </div>
            <div class="field" style="justify-content:flex-end">
                <button type="submit" class="btn">Add campus</button>
            </div>
        </form>
    </section>
@endsection
