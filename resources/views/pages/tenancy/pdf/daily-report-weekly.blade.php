<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #111827; }
    h1 { font-size: 14px; margin: 0 0 2px; }
    p.sub { margin: 0 0 10px; color: #6b7280; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #f3f4f6; text-align: left; font-size: 8px; text-transform: uppercase; }
    th, td { border: 1px solid #d1d5db; padding: 4px 5px; vertical-align: top; }
</style>
</head>
<body>
    <h1>Weekly Report - PIC Fit Out</h1>
    <p class="sub">{{ $from }} to {{ $to }} &middot; {{ count($rows) }} daily reports</p>
    <table>
        <thead>
            <tr><th>Date</th><th>Mall</th><th>Unit</th><th>Tenant</th><th>Type</th><th>PIC FO</th><th>Progress</th><th>Items</th><th>On Progress</th><th>Belum Mulai</th><th>Notes</th></tr>
        </thead>
        <tbody>
            @forelse ($rows as $r)
                <tr>
                    <td>{{ $r['date'] }}</td><td>{{ $r['mall'] }}</td><td>{{ $r['unit'] }}<br>{{ $r['floor'] }}</td><td>{{ $r['tenant'] }}</td><td>{{ $r['type'] }}</td><td>{{ $r['pic'] }}</td>
                    <td>{{ $r['progress'] }}%</td><td>{{ $r['total'] ? $r['done'] . ' / ' . $r['total'] . ' done' : '-' }}</td><td>{{ $r['onprogress'] }}</td><td>{{ $r['notyet'] }}</td><td>{{ $r['notes'] }}</td>
                </tr>
            @empty
                <tr><td colspan="11" style="text-align:center;color:#6b7280">No Daily Report in this period.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
