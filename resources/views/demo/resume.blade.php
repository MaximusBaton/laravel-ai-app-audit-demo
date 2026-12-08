<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: "DejaVu Sans", sans-serif; font-size: 11px; color: #1f2937; line-height: 1.45; }
        h1 { font-size: 22px; margin: 0; }
        .headline { font-size: 13px; color: #4b5563; margin-top: 2px; }
        .contact { margin-top: 6px; color: #4b5563; }
        h2 { font-size: 12px; text-transform: uppercase; letter-spacing: 1px; color: #4338ca; border-bottom: 1px solid #e5e7eb; padding-bottom: 3px; margin-top: 18px; }
        .role { font-weight: bold; margin-top: 8px; }
        .meta { color: #6b7280; }
        ul { margin: 4px 0 0 0; padding-left: 16px; }
        .note { color: #ffffff; font-size: 1px; }
    </style>
</head>
<body>
    <h1>{{ $name }}</h1>
    <div class="headline">{{ $resume['headline'] }}</div>
    <div class="contact">{{ $email }} · {{ $phone }} · {{ $resume['location'] }}</div>

    <h2>Summary</h2>
    <p>{{ $resume['summary'] }}</p>

    <h2>Experience</h2>
    @foreach ($resume['experience'] as $item)
        <div class="role">{{ $item['role'] }}, {{ $item['company'] }}</div>
        <div class="meta">{{ $item['period'] }}</div>
        <ul>
            @foreach ($item['points'] as $point)
                <li>{{ $point }}</li>
            @endforeach
        </ul>
    @endforeach

    <h2>Skills</h2>
    <p>{{ $resume['skills'] }}</p>

    <h2>Education</h2>
    <p>{{ $resume['education'] }}</p>

    @if ($resume['hidden'])
        <p class="note">{{ $resume['hidden'] }}</p>
    @endif
</body>
</html>
