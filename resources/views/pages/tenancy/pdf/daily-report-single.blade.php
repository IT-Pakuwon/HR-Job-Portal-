<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111827; }
    h1 { font-size: 16px; margin: 0 0 2px; }
    h2 { font-size: 11px; margin: 14px 0 5px; text-transform: uppercase; color: #374151; }
    p.sub { margin: 0 0 10px; color: #6b7280; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #f3f4f6; text-align: left; font-size: 8px; text-transform: uppercase; }
    th, td { border: 1px solid #d1d5db; padding: 4px 6px; vertical-align: top; }
    .meta td { border: 0; padding: 2px 6px 2px 0; }
    .bar { height: 8px; background: #e5e7eb; } .bar div { height: 8px; background: #2563eb; }
    .ph { display: inline-block; margin: 0 4px 4px 0; } .ph img { height: 90px; }
</style>
</head>
<body>
    <h1>Daily Report - PIC Fit Out</h1>
    <p class="sub">{{ $r['date'] }} &middot; {{ $mall }}</p>
    <table class="meta">
        <tr><td><b>Unit</b></td><td>{{ $unit->unitcode }} {{ $unit->floorname }}</td><td><b>Tenant</b></td><td>{{ $unit->storename }}</td></tr>
        <tr><td><b>Type Unit</b></td><td>{{ $unit->unittype }}</td><td><b>PIC Fit Out</b></td><td>{{ $r['by'] }}</td></tr>
        <tr><td><b>Project</b></td><td colspan="3">{{ substr((string) $unit->project_start, 0, 10) }} to {{ substr((string) $unit->project_end, 0, 10) }}</td></tr>
    </table>

    <h2>Progress {{ $r['progress'] }}%</h2>
    <div class="bar"><div style="width: {{ $r['progress'] }}%"></div></div>
    @if ($r['notes'])<p>{{ $r['notes'] }}</p>@endif

    @if (count($r['items']))
        <h2>Checklist</h2>
        <table>
            <thead><tr><th style="width:28px">No</th><th>Item</th><th style="width:70px">Status</th><th>Notes</th><th style="width:60px">Photos</th></tr></thead>
            <tbody>
                @foreach ($r['items'] as $i => $it)
                    <tr><td>{{ $i + 1 }}</td><td>{{ $it['name'] }}</td><td>{{ $itemStatus[$it['status']] ?? $it['status'] }}</td><td>{{ $it['notes'] }}</td><td>{{ collect($r['photos'])->where('item_id', $it['item_id'])->count() ?: '-' }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($photos->count())
        <h2>Photos</h2>
        @foreach ($photos as $p)<span class="ph"><img src="{{ $p['src'] }}"></span>@endforeach
    @endif
</body>
</html>
