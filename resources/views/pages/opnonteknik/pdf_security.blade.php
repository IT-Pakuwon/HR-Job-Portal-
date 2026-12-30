<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Daily Security {{ $d['report']['doc_no'] }}</title>
    <style>
        @page { size: A4 portrait; margin: 12mm; }
        body { font-family: Arial, sans-serif; font-size: 9px; color: #111; }
        h1 { font-size: 18px; margin: 0; }
        h2 { font-size: 11px; margin: 14px 0 4px; padding-bottom: 2px; border-bottom: 1px solid #999; }
        h3 { font-size: 9.5px; margin: 8px 0 3px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #bbb; padding: 3px 4px; }
        th { background: #f0f0f0; text-align: center; font-weight: bold; }
        td.l, th.l { text-align: left; }
        td.l p { margin: 0; }
        td.l ol, td.l ul { margin: 0; padding-left: 14px; }
        li[data-list="bullet"] { list-style-type: disc; }
        td.n { text-align: right; }
        tr.tot td { font-weight: bold; background: #f7f7f7; }
        table.head { border-bottom: 2px solid #111; margin-bottom: 6px; }
        table.head td { border: 0; padding: 0 0 6px; vertical-align: bottom; }
        table.head td.right { text-align: right; }
        .eyebrow { font-size: 8px; letter-spacing: 1px; text-transform: uppercase; color: #777; margin-bottom: 2px; }
        .docno { font-size: 12px; font-weight: bold; }
        .status { font-size: 9px; color: #555; margin-top: 2px; }
        table.info td { border: 0; border-bottom: 1px solid #e5e5e5; padding: 5px 8px 5px 0; vertical-align: top; width: 33.33%; }
        table.info .k { font-size: 7.5px; letter-spacing: .6px; text-transform: uppercase; color: #888; margin-bottom: 1px; }
        table.info .v { font-size: 10px; font-weight: bold; }
        .muted { color: #666; }
        .small { font-size: 8px; }
        .nobreak { page-break-inside: avoid; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        table.approval-table { margin-top: 18px; font-size: 10.5px; }
        table.approval-table th, table.approval-table td { border: 1px solid #000; padding: 6px; vertical-align: top; text-align: left; }
        .sig-name { font-weight: bold; }
        .sig-status { margin-top: 3px; font-weight: bold; }
        .sig-num { font-weight: bold; margin-right: 4px; }
        .blue { color: blue; } .red { color: red; } .orange { color: orange; } .black { color: #000; }
    </style>
</head>
<body>
@php
    $r = $d['report'];
    $num = fn ($v) => ($v === '' || $v === null) ? 0 : (float) $v;
    $show = fn ($v) => ($v === '' || $v === null) ? '-' : $v;
    $nf = fn ($v) => number_format((float) $v, 0, ',', '.');
    $dt = fn ($v) => $v ? \Carbon\Carbon::parse($v)->format('d M Y H:i') : '-';
    $company = $d['scope']['cpny_id'].' - '.($d['company_name'] ?? '');
    $date = \Carbon\Carbon::parse($d['scope']['report_date'])->format('d F Y');
    
@endphp

<table class="head">
    <tr>
        <td>
            <div class="eyebrow">Operation Non Teknik</div>
            <h1>Daily Security Report</h1>
        </td>
        <td class="right">
            <div class="docno">{{ $r['doc_no'] }}</div>
            <div class="status">{{ $r['status_name'] }}</div>
        </td>
    </tr>
</table>
<table class="info">
    <tr>
        <td><div class="k">Company</div><div class="v">{{ $company }}</div></td>
        <td><div class="k">Department</div><div class="v">{{ $dept }}</div></td>
        <td><div class="k">Date</div><div class="v">{{ $date }}</div></td>
    </tr>
    <tr>
        <td><div class="k">Day</div><div class="v">{{ $d['day']['type'] }}@if ($d['day']['holiday']) · {{ $d['day']['holiday'] }}@endif</div></td>
        <td><div class="k">Created By</div><div class="v">{{ $r['created_by'] ?: '-' }}</div></td>
        <td><div class="k">Created At</div><div class="v">{{ $dt($r['created_at']) }}</div></td>
    </tr>
</table>


@php
    $all = fn ($g) => collect($g['groups'])->flatMap(fn ($x) => $x['positions']);
    $sumP = fn ($p) => collect($p['values'])->sum(fn ($v) => $num($v));
    $people = collect($d['manpower'])->sum(fn ($g) => $all($g)->sum($sumP));
    $photoCtl = app(\App\Http\Controllers\OpNonTeknikSecurityController::class);
    $photo = fn ($p) => $photoCtl->photoPdfSrc($p['path'] ?? '');
@endphp

{{-- Man Power --}}
<h2>Man Power <span class="muted">({{ $people }} people)</span></h2>
@foreach ($d['manpower'] as $g)
    @continue(! count($g['groups']) || ! count($g['shifts']))
    @php $out = $g['emp_type'] === 'Outsource'; $ex = fn ($list) => collect($list)->filter(fn ($p) => $p['existing'] !== '' && $p['existing'] !== null); $diff = fn ($a, $e) => $e->isNotEmpty() ? (($d = $a - $e->sum(fn ($p) => (int) $p['existing'])) > 0 ? '+'.$d : $d) : '-'; @endphp
    <h3>{{ $g["emp_type"] }}</h3>
    <table>
        <thead>
            <tr>
                <th class="l">Description</th>
                @foreach ($g['shifts'] as $s)
                    <th>{{ $s['name'] }}@if ($s['time'])<br><span class="small muted">{{ $s['time'] }}</span>@endif</th>
                @endforeach
                <th>Actual</th>
                @if ($out)<th>Contract</th><th>Diff</th>@endif
                <th class="l">Note</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($g['groups'] as $grp)
                <tr><td class="l" colspan="{{ count($g['shifts']) + ($out ? 5 : 3) }}"><b>{{ $grp['name'] }}</b></td></tr>
                @foreach ($grp['positions'] as $p)
                    <tr>
                        <td class="l">&nbsp;&nbsp;{{ $p['name'] }}</td>
                        @foreach ($g['shifts'] as $s)<td class="n">{{ $show($p['values'][$s['id']] ?? '') }}</td>@endforeach
                        <td class="n"><b>{{ $sumP($p) }}</b></td>
                        @if ($out)
                            <td class="n">{{ $show($p['existing']) }}</td>
                            <td class="n">{{ $diff($sumP($p), $ex([$p])) }}</td>
                        @endif
                        <td class="l">{{ $p['remark'] ?: '-' }}</td>
                    </tr>
                @endforeach
                @if (count($g['groups']) > 1)
                    <tr class="tot">
                        <td class="l">Total {{ $grp['name'] }}</td>
                        @foreach ($g['shifts'] as $s)<td class="n">{{ collect($grp['positions'])->sum(fn ($p) => $num($p['values'][$s['id']] ?? 0)) }}</td>@endforeach
                        <td class="n">{{ collect($grp['positions'])->sum($sumP) }}</td>
                        @if ($out)
                            <td class="n">{{ $ex($grp['positions'])->isNotEmpty() ? $ex($grp['positions'])->sum(fn ($p) => (int) $p['existing']) : '-' }}</td>
                            <td class="n">{{ $diff(collect($grp['positions'])->sum($sumP), $ex($grp['positions'])) }}</td>
                        @endif
                        <td></td>
                    </tr>
                @endif
            @endforeach
            <tr class="tot">
                <td class="l">Total {{ $g['emp_type'] }}</td>
                @foreach ($g['shifts'] as $s)<td class="n">{{ $all($g)->sum(fn ($p) => $num($p['values'][$s['id']] ?? 0)) }}</td>@endforeach
                <td class="n">{{ $all($g)->sum($sumP) }}</td>
                @if ($out)
                    <td class="n">{{ $ex($all($g))->isNotEmpty() ? $ex($all($g))->sum(fn ($p) => (int) $p['existing']) : '-' }}</td>
                    <td class="n">{{ $diff($all($g)->sum($sumP), $ex($all($g))) }}</td>
                @endif
                <td></td>
            </tr>
        </tbody>
    </table>
@endforeach

{{-- Building Access / Perlengkapan Ring Dalam / Ring Luar / Equipment: Baik and Rusak --}}
@foreach ($d['section_titles'] as $key => $title)
    <h2>{{ $title }}</h2>
    @if (in_array($key, ['EQ_IN', 'EQ_OUT']))<p>Vendor: <strong>{{ ($d['vendor'][$key] ?? '') ?: '-' }}</strong></p>@endif
    @if (empty($d['items'][$key]))
        <p class="muted">Nothing set up.</p>
    @else
        <table>
            <thead><tr><th class="l">Item</th><th style="width:10%">Total QTY</th><th style="width:10%">Baik</th><th style="width:10%">Rusak</th><th class="l" style="width:32%">Note</th></tr></thead>
            <tbody>
                @foreach ($d['items'][$key] as $i)
                    <tr>
                        <td class="l">{{ $i['name'] }}</td>
                        <td class="n">{{ $num($i['ok']) + $num($i['notok']) }}</td>
                        <td class="n">{{ $show($i['ok']) }}</td>
                        <td class="n">{{ $show($i['notok']) }}</td>
                        <td class="l">{{ $i['remark'] ?: '-' }}</td>
                    </tr>
                @endforeach
                <tr class="tot">
                    <td class="l">Total</td>
                    <td class="n">{{ collect($d['items'][$key])->sum(fn ($i) => $num($i['ok']) + $num($i['notok'])) }}</td>
                    <td class="n">{{ collect($d['items'][$key])->sum(fn ($i) => $num($i['ok'])) }}</td>
                    <td class="n">{{ collect($d['items'][$key])->sum(fn ($i) => $num($i['notok'])) }}</td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    @endif
@endforeach

{{-- A-C: Glitch, Incident, Daily Briefing --}}
@foreach ($d['line_defs'] as $di => $def)
    @php $rows = collect($d['lines'][$def['key']])->filter(fn ($r) => $r['sub_label'] || $r['description'] || $r['remark'] || count($r['photos'])); $linked = $def['key'] === 'INCIDENT' ? ($d['incidents'] ?? []) : []; @endphp
    <h2>{{ ['A', 'B', 'C'][$di] }}. {{ $def['label'] }}</h2>
    @if ($rows->isEmpty() && ! $linked)
        <p class="muted">Nothing was entered.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th style="width:5%">No</th>
                    @if ($def['fixed'] || $def['category'])<th class="l" style="width:16%">{{ $def['fixed'] ? 'Item' : 'Category' }}</th>@endif
                    @if ($def['category'])<th class="l" style="width:16%">Sub Category</th>@endif
                    <th class="l">{{ $def['fixed'] ? 'Activity' : 'Deskripsi' }}</th>
                    <th class="l" style="width:26%">{{ $def['fixed'] ? 'Attachment' : 'Foto' }}</th>
                    @if (! $def['fixed'])<th class="l" style="width:22%">Note</th>@endif
                </tr>
            </thead>
            <tbody>
                @foreach ($linked as $xi => $x)
                    <tr>
                        <td class="n">{{ $xi + 1 }}</td>
                        <td class="l">{{ $x['label'] }}</td>
                        <td class="l">{{ $x['sub_label'] ?: '-' }}</td>
                        <td class="l">{!! $x['description'] ?: '-' !!}</td>
                        <td class="l">-</td>
                        <td class="l">Incident Report {{ $x['doc_no'] }}</td>
                    </tr>
                @endforeach
                @foreach ($rows->values() as $ri => $row)
                    <tr>
                        <td class="n">{{ count($linked) + $ri + 1 }}</td>
                        @if ($def['fixed'] || $def['category'])<td class="l">{{ $row['label'] ?: '-' }}</td>@endif
                        @if ($def['category'])<td class="l">{{ $row['sub_label'] ?: '-' }}</td>@endif
                        <td class="l">{!! $row['description'] ?: '-' !!}</td>
                        <td class="l">
                            @forelse ($row['photos'] as $p)
                                @if (preg_match("/\.(jpe?g|png|webp|gif)\$/i", $p["name"] ?? $p["path"] ?? ""))@php $src = $photo($p); @endphp @if ($src)<img src="{{ $src }}" style="width:52px;height:52px;object-fit:cover;margin:0 2px 2px 0;border:1px solid #ccc">@endif@else<div>&bull; {{ $p["name"] ?? basename($p["path"] ?? "") }}</div>@endif
                            @empty - @endforelse
                        </td>
                        @if (! $def['fixed'])<td class="l" style="white-space: pre-line;">{{ $row['remark'] ?: '-' }}</td>@endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endforeach

{{-- Notes --}}
@if ($notes->isNotEmpty())
    <h2>Notes</h2>
    @foreach ($notes as $n)
        <div class="nobreak" style="margin-bottom: 5px;">
            <b>{{ $n->name ?: $n->username }}</b> <span class="muted">· {{ $dt($n->message_date ?: $n->created_at) }}</span>
            <div style="white-space: pre-wrap;">{!! $n->message !!}</div>
        </div>
    @endforeach
@endif

{{-- Approval (same block as the other documents: status, creator, then the approvers in a grid) --}}
@php
    $statusColor = match (true) {
        in_array($r['status_name'], ['Completed', 'Approved']) => 'blue',
        in_array($r['status_name'], ['Rejected', 'Cancelled']) => 'red',
        in_array($r['status_name'], ['On Progress', 'Draft', 'Revise']) => 'orange',
        default => 'black',
    };
    $colsPerRow = $approval->count() > 5 ? 4 : 3;
    $chunks = $approval->values()->chunk($colsPerRow);
    $idx = 1;
@endphp
<table class="approval-table nobreak">
    <thead>
        <tr><th colspan="{{ 1 + $colsPerRow }}">Status: <span class="{{ $statusColor }}">{{ $r['status_name'] }}</span></th></tr>
    </thead>
    <tbody>
        @forelse ($chunks as $rowIndex => $chunk)
            <tr>
                @if ($rowIndex === 0)
                    <td rowspan="{{ $chunks->count() }}" style="width: 25%;">
                        <div class="sig-name">{{ $r['created_by'] ?: '-' }}</div>
                        <div class="sig-status blue">Created</div>
                        <div>{{ $dt($r['created_at']) }}</div>
                    </td>
                @endif
                @foreach ($chunk as $a)
                    @php
                        $label = ['A' => 'Approved', 'R' => 'Rejected', 'D' => 'Revised'][$a->status] ?? 'Waiting';
                        $color = ['A' => 'blue', 'R' => 'red', 'D' => 'red'][$a->status] ?? 'orange';
                    @endphp
                    <td>
                        <div><span class="sig-num">{{ $idx++ }}.</span><span class="sig-name">{{ $a->aprv_name }}</span></div>
                        <div class="sig-status {{ $color }}">{{ $label }}</div>
                        <div>{{ $a->aprv_dateafter ? $dt($a->aprv_dateafter) : '' }}</div>
                    </td>
                @endforeach
                @for ($i = $chunk->count(); $i < $colsPerRow; $i++)<td>&nbsp;</td>@endfor
            </tr>
        @empty
            <tr>
                <td>
                    <div class="sig-name">{{ $r['created_by'] ?: '-' }}</div>
                    <div class="sig-status blue">Created</div>
                    <div>{{ $dt($r['created_at']) }}</div>
                </td>
            </tr>
        @endforelse
    </tbody>
</table>
</body>
</html>
