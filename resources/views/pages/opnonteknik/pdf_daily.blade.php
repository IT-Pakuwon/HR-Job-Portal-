<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Daily Parking {{ $d['report']['doc_no'] }}</title>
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
    $lot = $d['day']['type'] === 'Weekend' ? $r['lot_weekend'] : $r['lot_weekday'];
    $groupSum = fn ($g) => collect($g['items'])->sum(fn ($i) => $num($i['value']));
    $people = collect($d['manpower'])->sum(fn ($g) => collect($g['positions'])->sum(fn ($p) => collect($p['values'])->sum(fn ($v) => $num($v))));
@endphp

<table class="head">
    <tr>
        <td>
            <div class="eyebrow">Operation Non Teknik</div>
            <h1>Daily Parking Report</h1>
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

{{-- Man Power --}}
<h2>Man Power <span class="muted">({{ $people }} people)</span></h2>
@foreach ($d['manpower'] as $g)
    @continue(! count($g['positions']) || ! count($g['shifts']))
    @php $out = $g['emp_type'] === 'Outsource'; @endphp
    <h3>{{ $g['emp_type'] }}</h3>
    <table class="nobreak">
        <thead>
            <tr>
                <th class="l">Position</th>
                @foreach ($g['shifts'] as $s)
                    <th>{{ $s['name'] }}@if ($s['time'])<br><span class="small muted">{{ $s['time'] }}</span>@endif</th>
                @endforeach
                <th>Actual</th>
                @if ($out)<th>Contract</th><th>Diff</th>@endif
                <th class="l">Note</th>
            </tr>
        </thead>
        <tbody>
            @php $lastGrp = null; @endphp
            @foreach ($g['positions'] as $p)
                @if (($p['group'] ?? '') !== '' && $p['group'] !== $lastGrp)
                    <tr><td class="l" colspan="{{ count($g['shifts']) + ($out ? 5 : 3) }}"><b>{{ $p['group'] }}</b></td></tr>
                @endif
                @php $lastGrp = $p['group'] ?? ''; @endphp
                @php
                    $act = collect($p['values'])->sum(fn ($v) => $num($v));
                    $has = $p['existing'] !== '' && $p['existing'] !== null;
                    $diff = $has ? $act - (int) $p['existing'] : null;
                @endphp
                <tr>
                    <td class="l">{{ $p['name'] }}</td>
                    @foreach ($g['shifts'] as $s)
                        <td class="n">{{ $show($p['values'][$s['id']] ?? '') }}</td>
                    @endforeach
                    <td class="n"><b>{{ $act }}</b></td>
                    @if ($out)
                        <td class="n">{{ $show($p['existing']) }}</td>
                        <td class="n">{{ $has ? ($diff > 0 ? '+'.$diff : $diff) : '-' }}</td>
                    @endif
                    <td class="l">{{ $p['remark'] ?: '-' }}</td>
                </tr>
            @endforeach
            <tr class="tot">
                <td class="l">Total {{ $g['emp_type'] }}</td>
                @foreach ($g['shifts'] as $s)
                    <td class="n">{{ collect($g['positions'])->sum(fn ($p) => $num($p['values'][$s['id']] ?? 0)) }}</td>
                @endforeach
                @php
                    $gAct = collect($g['positions'])->sum(fn ($p) => collect($p['values'])->sum(fn ($v) => $num($v)));
                    $gEx = collect($g['positions'])->filter(fn ($p) => $p['existing'] !== '' && $p['existing'] !== null);
                @endphp
                <td class="n">{{ $gAct }}</td>
                @if ($out)
                    <td class="n">{{ $gEx->isNotEmpty() ? $gEx->sum(fn ($p) => (int) $p['existing']) : '-' }}</td>
                    @php $gd = $gAct - $gEx->sum(fn ($p) => (int) $p['existing']); @endphp
                    <td class="n">{{ $gEx->isNotEmpty() ? ($gd > 0 ? '+'.$gd : $gd) : '-' }}</td>
                @endif
                <td></td>
            </tr>
        </tbody>
    </table>
@endforeach

{{-- Quantity / Income --}}
@foreach ([['key' => 'qty', 'title' => 'Quantity'], ['key' => 'income', 'title' => 'Income']] as $blk)
    @php $isInc = $blk['key'] === 'income'; $grand = collect($d[$blk['key']])->sum(fn ($g) => $groupSum($g)); @endphp
    <h2>{{ $blk['title'] }} <span class="muted">(Total {{ $isInc ? 'Rp '.$nf($grand) : $nf($grand) }})</span></h2>
    @if (! count($d[$blk['key']]))
        <p class="muted">Nothing set up.</p>
    @else
        <table>
            <thead><tr><th class="l" style="width:30%">Group</th><th class="l">Item</th><th style="width:22%">{{ $isInc ? 'Amount (Rp)' : 'Qty' }}</th></tr></thead>
            <tbody>
                @foreach ($d[$blk['key']] as $g)
                    @foreach ($g['items'] as $i => $it)
                        <tr>
                            @if ($i === 0)<td class="l" rowspan="{{ count($g['items']) + 1 }}"><b>{{ $g['name'] }}</b></td>@endif
                            <td class="l">{{ $it['name'] }}@if (! empty($it['is_auto'])) *@endif</td>
                            <td class="n">{{ ($it['value'] === '' || $it['value'] === null) ? '-' : $nf($it['value']) }}</td>
                        </tr>
                    @endforeach
                    <tr class="tot"><td class="l">Total {{ $g['name'] }}</td><td class="n">{{ $nf($groupSum($g)) }}</td></tr>
                @endforeach
                <tr class="tot"><td class="l" colspan="2">Grand Total</td><td class="n">{{ $isInc ? 'Rp ' : '' }}{{ $nf($grand) }}</td></tr>
            </tbody>
        </table>
    @endif
@endforeach

{{-- Statistik Lama Parkir --}}
<h2>Statistik Lama Parkir <span class="muted">(Total Lot Parkir {{ $d['day']['type'] }}: @if (isset($r['lot_car']) || isset($r['lot_motorcycle']) || isset($r['lot_truck']))Car {{ $show($r['lot_car'] ?? null) }} · Motorcycle {{ $show($r['lot_motorcycle'] ?? null) }} · Box/Truck {{ $show($r['lot_truck'] ?? null) }} = @endif{{ $show($lot) }})</span></h2>
@php
    $cols = collect($d['stat']['columns']);
    $vals = $d['stat']['values'];
    $cell = fn ($b, $c) => $num($vals[$b['code'].'|'.$c['id']] ?? 0);
@endphp
@if ($cols->isEmpty())
    <p class="muted">Nothing set up.</p>
@else
    @foreach ($cols->pluck('kind')->unique() as $k)
        @php $kc = $cols->where('kind', $k)->values(); @endphp
        <h3>{{ $k }}</h3>
        <table class="nobreak">
            <thead><tr><th class="l">Duration</th>@foreach ($kc as $c)<th>{{ $c['vehicle'] }}</th>@endforeach<th>Total</th></tr></thead>
            <tbody>
                @foreach ($d['stat']['buckets'] as $b)
                    <tr>
                        <td class="l">{{ $b['label'] }}</td>
                        @foreach ($kc as $c)<td class="n">{{ isset($vals[$b['code'].'|'.$c['id']]) ? $vals[$b['code'].'|'.$c['id']] : '-' }}</td>@endforeach
                        <td class="n"><b>{{ $kc->sum(fn ($c) => $cell($b, $c)) }}</b></td>
                    </tr>
                @endforeach
                <tr class="tot">
                    <td class="l">Total</td>
                    @foreach ($kc as $c)<td class="n">{{ collect($d['stat']['buckets'])->sum(fn ($b) => $cell($b, $c)) }}</td>@endforeach
                    <td class="n">{{ $kc->sum(fn ($c) => collect($d['stat']['buckets'])->sum(fn ($b) => $cell($b, $c))) }}</td>
                </tr>
            </tbody>
        </table>
    @endforeach
@endif

{{-- Parking Equipment --}}
<h2>Parking Equipment</h2>
@if (! count($d['equipment']))
    <p class="muted">Nothing set up.</p>
@else
    <table>
        <thead><tr><th class="l">Item</th><th style="width:11%">Baik</th><th style="width:11%">Rusak</th><th style="width:11%">Total</th><th class="l">Remark</th></tr></thead>
        <tbody>
            @foreach ($d['equipment'] as $e)
                <tr>
                    <td class="l">{{ $e['name'] }}</td>
                    <td class="n">{{ $show($e['baik']) }}</td>
                    <td class="n">{{ $show($e['rusak']) }}</td>
                    <td class="n">{{ $num($e['baik']) + $num($e['rusak']) }}</td>
                    <td class="l">{{ $e['remark'] ?: '-' }}</td>
                </tr>
            @endforeach
            <tr class="tot">
                <td class="l">Total</td>
                <td class="n">{{ collect($d['equipment'])->sum(fn ($e) => $num($e['baik'])) }}</td>
                <td class="n">{{ collect($d['equipment'])->sum(fn ($e) => $num($e['rusak'])) }}</td>
                <td class="n">{{ collect($d['equipment'])->sum(fn ($e) => $num($e['baik']) + $num($e['rusak'])) }}</td>
                <td></td>
            </tr>
        </tbody>
    </table>
@endif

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
