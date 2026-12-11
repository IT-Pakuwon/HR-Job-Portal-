<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #111827; }
    h1 { font-size: 14px; margin: 0 0 2px; }
    p.sub { margin: 0 0 8px; color: #6b7280; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
    th { background: #f3f4f6; text-align: left; font-size: 8px; text-transform: uppercase; }
    th, td { border: 1px solid #d1d5db; padding: 4px 5px; vertical-align: top; }
    .red { background: #fee2e2; } .redt { color: #b91c1c; font-weight: bold; } .amber { color: #b45309; font-weight: bold; } .green { color: #15803d; font-weight: bold; }
    .kpi td { border: 1px solid #d1d5db; width: 25%; } .kpi b { font-size: 13px; }
    .muted { color: #6b7280; }
</style>
</head>
<body>
    <h1>{{ $d['title'] }}</h1>
    <p class="sub">{{ $d['label'] }} &middot; {{ $d['mall'] }} &middot; {{ $v ? 'Versi v' . $v : 'Draft' }}</p>

    @if ($d['type'] === 'T')
        @php $h = $d['head']; $m = $d['sum']; @endphp
        <table>
            <tr><td><b>Unit</b> {{ $h['unit'] }} &mdash; {{ $h['tenant'] }}</td><td><b>Lantai</b> {{ $h['floor'] }}</td><td><b>Tipe</b> {{ $h['type'] }} ({{ $h['items'] }} item)</td><td><b>PIC FO</b> {{ $h['pic'] ?? '-' }}</td><td><b>Durasi</b> {{ $h['week_no'] ? 'Minggu ke-' . $h['week_no'] : '-' }}</td><td><b>Target selesai</b> {{ $h['target'] ?? '-' }}</td></tr>
        </table>
        <table>
            <thead><tr><th>Tanggal</th><th>% Progress</th><th>Progress per item</th><th>Foto</th><th>Catatan</th><th>PIC FO</th></tr></thead>
            <tbody>
                @foreach ($d['days'] as $x)
                    <tr class="{{ $x['has'] ? '' : 'red' }}">
                        <td>{{ $x['label'] }}<br><span class="muted">{{ $x['kind'] }}</span></td>
                        <td><b>{{ $x['progress'] }}%</b>@if ($x['carried'])<br><span class="muted">(% terakhir sebelumnya)</span>@endif</td>
                        <td>@if ($x['total']){{ $x['done'] }} selesai &middot; {{ $x['on'] }} on progress &middot; {{ $x['total'] - $x['done'] - $x['on'] }} belum<br>@foreach ($x['items'] as $i){{ $i['label'] }}: {{ $i['name'] }}<br>@endforeach @else - @endif</td>
                        <td>{{ $x['photos'] ?: '-' }}</td>
                        <td class="{{ $x['has'] ? '' : 'redt' }}">{{ $x['has'] ? ($x['notes'] ?: '-') : 'Tidak Ada Laporan' }}</td>
                        <td>{{ $x['by'] ?? ($h['pic'] ?? '-') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <table class="kpi"><tr>
            <td>% Awal minggu<br><b>{{ $m['awal'] }}%</b></td><td>% Akhir minggu<br><b>{{ $m['akhir'] }}%</b></td>
            <td>Total kenaikan<br><b>{{ $m['rise'] >= 0 ? '+' : '' }}{{ $m['rise'] }}%</b></td>
            <td>Kepatuhan PIC (hari kerja)<br><b>{{ $m['reported_work'] }}/{{ $m['effective'] }}</b> &middot; Bolos {{ $m['missed'] }} &middot; Laporan {{ $m['reports'] }}</td>
        </tr></table>
        <p><b>Item checklist baru selesai minggu ini:</b> {{ count($m['finished']) ? implode(', ', $m['finished']) : 'Belum ada.' }}</p>
    @else
        @php $k = $d['kpi']; @endphp
        <p class="sub">Cakupan PIC FO: {{ $d['scope_name'] }}. % Akhir, foto, catatan, PIC dan tanggal diambil dari 1 Daily Report paling terakhir di minggu tersebut.</p>
        <table class="kpi"><tr>
            @if ($d['type'] === 'P')
                <td>Tenant dipegang<br><b>{{ $k['total'] }}</b></td><td>Laporan seminggu<br><b>{{ $k['reports'] }}</b></td><td>Tenant bolong laporan<br><b>{{ $k['no_report'] }}</b></td><td>Rata-rata kenaikan<br><b>{{ $k['avg_rise'] }}%</b></td>
            @else
                <td>Total tenant aktif<br><b>{{ $k['total'] }}</b></td><td>Rata-rata progress akhir<br><b>{{ $k['avg'] }}%</b></td><td>Tanpa laporan minggu ini<br><b>{{ $k['no_report'] }}</b></td><td>Progress stuck (selisih 0%)<br><b>{{ $k['stuck'] }}</b></td>
            @endif
        </tr></table>
        <table>
            <thead><tr><th>#</th><th>Unit &amp; Tenant</th><th>PIC FO</th><th>% Awal</th><th>% Akhir</th><th>Selisih %</th><th>Tanggal terakhir</th><th>Foto</th><th>Catatan terakhir</th></tr></thead>
            <tbody>
                @forelse ($d['rows'] as $i => $r)
                    <tr class="{{ $r['no_report'] ? 'red' : '' }}">
                        <td>{{ $i + 1 }}</td>
                        <td><b>{{ $r['unit'] }} &mdash; {{ $r['tenant'] }}</b><br><span class="muted">{{ implode(' · ', array_filter([$r['floor'], $r['type'], $r['status']])) }}</span></td>
                        <td>{{ $r['pic'] ?? '-- Belum Ditugaskan --' }}</td>
                        <td>{{ $r['awal'] }}%</td><td>{{ $r['akhir'] }}%</td>
                        <td class="{{ $r['selisih'] > 0 ? 'green' : ($r['stuck'] ? 'amber' : '') }}">{{ $r['selisih'] >= 0 ? '+' : '' }}{{ $r['selisih'] }}%{{ $r['stuck'] ? ' (Stuck)' : '' }}</td>
                        <td>{{ $r['last_date'] ?? '-' }}</td><td>{{ $r['photos'] ?: '-' }}</td>
                        <td class="{{ $r['no_report'] ? 'redt' : '' }}">{{ $r['no_report'] ? 'Tidak Ada Laporan Minggu Ini' : ($r['notes'] ?: '-') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" style="text-align:center;color:#6b7280">Tidak ada tenant berstatus Renovation / Under Fit Out / Pull Out.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif
</body>
</html>
