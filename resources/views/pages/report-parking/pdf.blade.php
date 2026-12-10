<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Report Detail Parking</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #111827; }
        h1 { font-size: 16px; margin: 0 0 2px; }
        .sub { color: #6b7280; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #111827; padding: 3px 4px; text-align: left; vertical-align: top; }
        th { background: #f3f4f6; text-align: center; }
    </style>
</head>
<body>
    <h1>Report Detail Parking</h1>
    <div class="sub">
        @if ($year) Year: {{ $year }} &middot; @endif
        Period: {{ $from ? \Carbon\Carbon::parse($from)->format('d-M-Y') : 'All' }}
        - {{ $to ? \Carbon\Carbon::parse($to)->format('d-M-Y') : 'All' }}
        &middot; {{ $rows->count() }} rows
    </div>

    <table>
        <thead>
            <tr>
                @foreach (\App\Exports\ParkingDetailExport::HEADINGS as $h)
                    <th>{{ $h }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $r)
                <tr>
                    @foreach ($r as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="11" style="text-align:center">No data</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
