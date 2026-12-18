<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Action Plan {{ $year }} {{ $deptName }}</title>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        body { font-family: Arial, sans-serif; font-size: 9px; color: #111; }
        h1 { font-size: 18px; margin: 0; }
        h2 { font-size: 11px; margin: 14px 0 4px; padding-bottom: 2px; border-bottom: 1px solid #999; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #bbb; padding: 3px 5px; vertical-align: top; }
        th { background: #f0f0f0; text-align: left; font-weight: bold; }
        tr { page-break-inside: avoid; }
        thead { display: table-header-group; }
        .head td { border: 0; padding: 0 0 6px; }
        .head { border-bottom: 2px solid #111; margin-bottom: 8px; }
        .muted { color: #666; }
        .eyebrow { font-size: 8px; letter-spacing: 1px; text-transform: uppercase; color: #777; }
        .parent td { background: #f6f6f6; font-weight: bold; }
        .done { color: #15803d; font-weight: bold; }
        .late { color: #b91c1c; font-weight: bold; }
        .up { color: #0e7490; font-weight: bold; }
        .sum td { border: 0; padding: 0 18px 0 0; font-size: 10px; }
        .sum b { font-size: 14px; }
        .month { margin-top: 6px; page-break-inside: avoid; }
        .month h3 { font-size: 10px; margin: 8px 0 2px; }
    </style>
</head>
<body>
    <table class="head">
        <tr>
            <td>
                <div class="eyebrow">Operation Non Teknik · Action Plan</div>
                <h1>{{ $deptName }} · {{ $year }}</h1>
                <div class="muted">{{ $company->cpny_id ?? '' }} {{ $company ? '- '.$company->cpny_name : '' }}</div>
            </td>
            <td style="text-align:right" class="muted">Printed {{ \Carbon\Carbon::parse($today)->format('d M Y') }}</td>
        </tr>
    </table>

    <table class="sum" style="margin-bottom:6px">
        <tr>
            <td><b>{{ $counts['total'] ? round($counts['done'] * 100 / $counts['total']) : 0 }}%</b><br><span class="muted">progress</span></td>
            <td><b>{{ $counts['done'] }}</b> / {{ $counts['total'] }}<br><span class="muted">activities done</span></td>
            <td><b class="late">{{ $counts['outstanding'] }}</b><br><span class="muted">outstanding</span></td>
            <td><b class="up">{{ $counts['upcoming'] }}</b><br><span class="muted">upcoming</span></td>
        </tr>
    </table>

    <h2>Targets and activities</h2>
    <table>
        <thead><tr><th style="width:5%">No</th><th>Target / Activity</th><th style="width:12%">PIC</th><th style="width:28%">Planned dates</th><th style="width:15%">Status</th></tr></thead>
        <tbody>
        @forelse ($rows as $r)
            @php($i = $r['i'])
            <tr class="{{ $i['leaf'] ? '' : 'parent' }}">
                <td>{{ $r['num'] }}</td>
                <td style="padding-left: {{ 5 + $r['depth'] * 14 }}px">{{ $i['name'] }}</td>
                <td>{{ $i['pic_name'] ?? $i['pic'] }}</td>
                <td>
                    @foreach ($i['dates'] as $d)
                        <span class="{{ $d['state'] === 'done' ? 'done' : ($d['state'] === 'outstanding' ? 'late' : '') }}">{{ \Carbon\Carbon::parse($d['plan_date'])->format('d M') }}{{ $d['state'] === 'done' ? ' ✓' : '' }}</span>{{ ! $loop->last ? ', ' : '' }}
                    @endforeach
                </td>
                <td>
                    @if ($i['leaf'])
                        @php($total = count($i['dates']))
                        @php($doneN = collect($i['dates'])->where('state', 'done')->count())
                        @if ($i['state'] === 'done')<span class="done">Done ({{ $doneN }}/{{ $total }})</span>
                        @elseif ($i['state'] === 'outstanding')<span class="late">Outstanding ({{ $doneN }}/{{ $total }})</span>
                        @elseif ($i['state'] === 'upcoming')<span class="up">Upcoming ({{ $doneN }}/{{ $total }})</span>
                        @else<span class="muted">No date</span>@endif
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted" style="text-align:center">No plan for this year.</td></tr>
        @endforelse
        </tbody>
    </table>

    <h2>Schedule by month</h2>
    @forelse ($byMonth as $m => $list)
        <div class="month">
            <h3>{{ \Carbon\Carbon::create($year, $m, 1)->format('F Y') }} · {{ $list->count() }} activities</h3>
            <table>
                <tbody>
                @foreach ($list as $i)
                    <tr>
                        <td style="width:11%">{{ \Carbon\Carbon::parse($i['plan_date'])->format('D, d M') }}</td>
                        <td>{{ $i['name'] }} @if ($i['path'])<span class="muted">· {{ $i['path'] }}</span>@endif</td>
                        <td style="width:12%">{{ $i['pic_name'] ?? $i['pic'] }}</td>
                        <td style="width:10%" class="{{ $i['state'] === 'done' ? 'done' : ($i['state'] === 'outstanding' ? 'late' : 'up') }}">{{ ucfirst($i['state']) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @empty
        <p class="muted">Nothing is scheduled yet.</p>
    @endforelse
</body>
</html>
