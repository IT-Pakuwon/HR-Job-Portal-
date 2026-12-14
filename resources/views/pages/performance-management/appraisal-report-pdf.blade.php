<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 28px 24px; }
        body { font-family: DejaVu Sans, sans-serif; color: #24374b; font-size: 8px; }
        h1 { font-size: 15px; margin: 0 0 6px; }
        p { margin: 0 0 12px; color: #52677c; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th, td { padding: 6px 4px; border: 1px solid #dce5eb; text-align: left; overflow-wrap: break-word; word-wrap: break-word; }
        th { background: #edf5f6; font-weight: bold; }
        tbody tr:nth-child(even) { background: #f8fafb; }
    </style>
</head>
<body>
    <h1>Report Appraisal — {{ ['planning' => 'Planning', 'monitoring' => 'Monitoring', 'year-end' => 'Year-End Review', 'performance' => 'Performance Appraisal'][$stage] ?? $stage }}</h1>
    <p>Periode: {{ $period ?: 'Semua' }} | Branch: {{ $branch ?: 'Semua' }} | Employee Status: {{ $employmentStatus ?: 'Semua' }}@if($search) | Pencarian: {{ $search }}@endif</p>
    <table>
        <thead><tr>@foreach($headings as $heading)<th>{{ $heading }}</th>@endforeach</tr></thead>
        <tbody>
            @forelse($rows as $row)
                <tr>@foreach($row as $cell)<td>{{ $cell === null || $cell === '' ? '-' : $cell }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ count($headings) }}">Tidak ada data untuk filter ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
