@extends('layouts.app')

@section('title', 'Fee structures - NexCampus')
@section('eyebrow', 'Fee management')
@section('heading', 'Fee structures')

@section('content')
    <div class="actions">
        <a class="btn" href="{{ route('fees.structures.create') }}">New fee structure</a>
    </div>

    <section class="card" aria-label="Fee structures">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Programme</th>
                        <th>Academic year</th>
                        <th>Year</th>
                        <th>Semester</th>
                        <th>Items</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($structures as $structure)
                        <tr>
                            <td><a href="{{ route('fees.structures.show', $structure) }}">{{ $structure->name }}</a></td>
                            <td>{{ $structure->programme->name }}</td>
                            <td>{{ $structure->academic_year }}</td>
                            <td>{{ $structure->year_of_study }}</td>
                            <td>{{ $structure->semester }}</td>
                            <td>{{ $structure->items_count }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6">No fee structures yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
