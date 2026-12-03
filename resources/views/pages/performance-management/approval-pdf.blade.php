<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #1e293b; }
        h1 { font-size: 13px; margin: 0 0 2px; }
        .sub { color: #64748b; margin-bottom: 8px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #f1f5f9; text-align: left; font-size: 7px; text-transform: uppercase; }
        th, td { border: 1px solid #e2e8f0; padding: 3px 4px; vertical-align: top; }
    </style>
</head>
<body>
    <h1>KPI Approval Master Data</h1>
    <div class="sub">
        Generated {{ now()->format('d M Y H:i') }} · {{ $rows->count() }} rows
        @foreach (array_filter($filters) as $k => $v) · {{ ucfirst($k) }}: {{ $v }} @endforeach
    </div>
    <table>
        <thead>
            <tr><th>NPK</th><th>Name</th><th>Department</th><th>Company</th><th>Line 1</th><th>Line 2</th><th>Line 3</th><th>Line 4</th><th>Status</th></tr>
        </thead>
        <tbody>
            @foreach ($rows as $r)
                <tr>
                    <td>{{ $r['employee_id'] }}</td><td>{{ $r['name'] }}</td><td>{{ $r['department'] }}</td><td>{{ $r['company'] }}</td>
                    @foreach ($r['lines'] as $l)<td>{{ $l }}</td>@endforeach
                    <td>{{ $r['status'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
