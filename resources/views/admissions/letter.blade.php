<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admission letter - NexCampus</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/nexcampus.css') }}">
</head>
<body>
@use('App\Support\Money')
<main class="letter">
    <p class="muted">{{ $application->campus->name }}</p>
    <h1>Letter of admission</h1>
    <p>{{ now()->format('d F Y') }}</p>

    <p>Dear {{ $application->user->name }},</p>

    <p>
        We are pleased to offer you a place on the <strong>{{ $application->programme->name }}</strong>
        programme for the {{ $application->intake }} intake.
        @if ($application->user->reference_no && $application->status === \App\Enums\ApplicationStatus::Converted)
            Your admission number is <strong>{{ $application->user->reference_no }}</strong>.
        @endif
    </p>

    <h2>Joining instructions</h2>
    <p>{{ $instructions }}</p>

    <h2>First semester fees</h2>
    @if ($structure && $items->isNotEmpty())
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Item</th><th class="right">Amount</th></tr>
                </thead>
                <tbody>
                    @foreach ($items as $item)
                        <tr><td>{{ $item->name }}</td><td class="right">{{ Money::format($item->amount_cents) }}</td></tr>
                    @endforeach
                    <tr><td><strong>Total</strong></td><td class="right"><strong>{{ Money::format($totalCents) }}</strong></td></tr>
                </tbody>
            </table>
        </div>
    @else
        <p>The fee statement for your first semester will be sent to you separately.</p>
    @endif

    <p>We look forward to welcoming you.</p>
    <p>The Admissions Office</p>

    <p class="no-print"><button type="button" class="btn" onclick="window.print()">Print or save as PDF</button></p>
</main>
</body>
</html>
