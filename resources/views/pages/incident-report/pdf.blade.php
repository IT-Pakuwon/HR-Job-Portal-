<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Berita Acara Kejadian {{ $r->incident_id }}</title>
<style>
    @page { margin: 56px 40px 46px 40px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 8pt; line-height: 1.3; color: #1e293b; }

    /* running header / footer */
    .top { position: fixed; top: -34px; left: 0; right: 0; height: 18px; border-bottom: 1px solid #e2e8f0; font-size: 7.5pt; color: #64748b; }
    .top .r { position: absolute; right: 0; top: 0; }
    .foot { position: fixed; bottom: -32px; left: 0; right: 0; font-size: 7pt; color: #94a3b8; border-top: 1px solid #e2e8f0; padding-top: 4px; }
    .foot .r { position: absolute; right: 0; top: 4px; }
    .pn:before { content: counter(page); }
    .pt:before { content: counter(pages); }

    /* title */
    .head { border-left: 4px solid #0284c7; padding: 1px 0 1px 11px; margin: 2px 0 8px 0; }
    .title { font-size: 16pt; font-weight: bold; letter-spacing: 0.5px; color: #0f172a; }
    .no { margin-top: 3px; font-size: 9pt; font-weight: bold; color: #0284c7; }

    /* facts */
    table.info { width: 100%; border-collapse: separate; border-spacing: 4px; margin: 0 -4px 0 -4px; }
    table.info td { width: 50%; vertical-align: top; background: #f4f7fb; border-radius: 5px; padding: 3px 8px 4px 8px; }
    .lb { font-size: 6.5pt; letter-spacing: 0.6px; text-transform: uppercase; color: #64748b; }
    .vl { margin-top: 0; font-size: 8pt; color: #0f172a; }

    /* numbered sections */
    .sec { margin-top: 7px; page-break-inside: auto; }
    .sh { border-bottom: 1px solid #e2e8f0; padding-bottom: 3px; margin-bottom: 5px; }
    .num { display: inline-block; min-width: 13px; padding: 1px 3px; border-radius: 3px; background: #0284c7; color: #fff; font-size: 7pt; font-weight: bold; text-align: center; }
    .ttl { margin-left: 5px; font-size: 9pt; font-weight: bold; color: #0f172a; }
    .body { text-align: justify; }
    .body p { margin: 0 0 2px 0; }
    .body ul, .body ol { margin: 1px 0 3px 0; padding-left: 16px; }
    .body li { margin-bottom: 1px; text-align: justify; }
    .body strong { font-weight: bold; color: #0f172a; }

    /* photos */
    .grp { page-break-inside: avoid; }
    table.ph { border-collapse: separate; border-spacing: 5px; margin: 0 -5px; }
    table.ph td { vertical-align: top; }
    table.ph img { width: 140px; border: 1px solid #e2e8f0; border-radius: 3px; }
    .cap { font-weight: bold; font-size: 7.5pt; color: #475569; margin: 1px 0 6px 0; }

    /* sign-off */
    .sign { margin-top: 8px; page-break-inside: avoid; }
    .sign-date { margin-bottom: 4px; color: #475569; }
    table.sg { border-collapse: separate; border-spacing: 5px 0; width: 100%; margin-left: -5px; }
    td.sig { vertical-align: top; text-align: left; padding: 5px 8px 6px 8px; border: 1px solid #dbe3ec; border-radius: 6px; background: #fbfcfe; }
    td.sig.ok { border-top: 3px solid #16a34a; }
    td.sig.mk { border-top: 3px solid #94a3b8; }
    .sig .role { font-size: 6.5pt; letter-spacing: 0.6px; text-transform: uppercase; color: #64748b; }
    .sig .who { font-size: 9pt; font-weight: bold; margin-top: 3px; color: #0f172a; }
    .sig .dt { font-size: 7.5pt; color: #64748b; margin-top: 1px; }
    .pill { display: inline-block; margin-top: 5px; padding: 1px 7px; border-radius: 9px; font-size: 7pt; font-weight: bold; }
    .pill.green { background: #dcfce7; color: #15803d; }
    .pill.gray { background: #e2e8f0; color: #475569; }
</style>
</head>
<body>
<div class="top">{{ $r->incident_id }}<span class="r">{{ $formNo }}</span></div>
<div class="foot">Dokumen ini dihasilkan dari sistem &middot; {{ $r->report_no }}<span class="r">Halaman <span class="pn"></span> dari <span class="pt"></span></span></div>

<div class="head">
    <div class="title">BERITA ACARA KEJADIAN</div>
    <div class="no">NO: {{ $r->report_no }}</div>
</div>

<table class="info">
    <tr>
        <td><div class="lb">Hari / Tanggal Kejadian</div><div class="vl">{{ $day }}</div></td>
        <td><div class="lb">Jenis Kejadian</div><div class="vl">{{ $categoryName ?: '-' }}{{ $subCategoryName ? ' - '.$subCategoryName : '' }}</div></td>
    </tr>
    <tr>
        <td><div class="lb">Jam Pelaporan Kejadian</div><div class="vl">{{ $day }}{{ $reportTime ? ' · '.$reportTime : '' }}</div></td>
        <td><div class="lb">Waktu Kejadian</div><div class="vl">{{ $day }}{{ $incidentTime ? ' · '.$incidentTime : '' }}</div></td>
    </tr>
    <tr>
        <td colspan="2"><div class="lb">Tempat Kejadian</div><div class="vl">{{ $r->incident_place ?: '-' }}</div></td>
    </tr>
    <tr>
        <td><div class="lb">Korban &middot; Manusia</div><div class="vl">{{ $victims['human'] }}</div></td>
        <td><div class="lb">Korban &middot; Benda</div><div class="vl">{{ $victims['object'] }}</div></td>
    </tr>
    @if($r->suspect || $r->witness)
        <tr>
            <td><div class="lb">Pelaku yang Dicurigai</div><div class="vl">{{ $r->suspect ?: '-' }}</div></td>
            <td><div class="lb">Saksi</div><div class="vl">{{ $r->witness ?: '-' }}</div></td>
        </tr>
    @endif
</table>

@php
    $n = 7;
    $sections = [
        ['Kronologis', $chronology],
        ['Langkah-langkah penyelesaian', $actionTaken],
        ['Analisa kejadian', $analysis],
        ['Tindakan lanjutan pasca kejadian', $followUp],
        ['Rekomendasi dari sisi keamanan', $disposition],
    ];
@endphp
@foreach($sections as [$label, $html])
    @if($html !== '')
        <div class="sec">
            <div class="sh"><span class="num">{{ $n }}</span><span class="ttl">{{ $label }}</span></div>
            <div class="body">{!! $html !!}</div>
        </div>
        @php $n++; @endphp
    @endif
@endforeach

@if(count($groups) || count($files))
    <div class="sec">
        @foreach($groups as $gi => $g)
            <div class="grp">
                @if($gi === 0)<div class="sh"><span class="num">{{ $n }}</span><span class="ttl">Gambar kejadian</span></div>@endif
                <table class="ph">
                    @foreach(array_chunk($g['images'], 3) as $row)
                        <tr>@foreach($row as $src)<td><img src="{{ $src }}" alt=""></td>@endforeach</tr>
                    @endforeach
                </table>
                @if(!empty($g['note']))<div class="cap">{{ $g['note'] }}</div>@endif
            </div>
        @endforeach
        @if(count($files))
            <div style="margin-top:4px"><b>Lampiran:</b> {{ implode(', ', $files) }}</div>
        @endif
    </div>
@endif

<div class="sign">
    <div class="sign-date">Jakarta , {{ $signDate }}</div>
    <table class="sg">
        <tr>
            <td class="sig mk">
                <div class="role">Dibuat Oleh</div>
                <div class="who">{{ $creatorName }}</div>
                <div class="dt">{{ optional($r->created_at)->format('d M Y, H:i') }}</div>
                <span class="pill gray">Dibuat</span>
            </td>
            @foreach($lines as $l)
                <td class="sig ok">
                    <div class="role">Disetujui &middot; Level {{ (float) $l->aprv_leveling }}</div>
                    <div class="who">{{ $l->aprv_name }}</div>
                    <div class="dt">{{ $l->aprv_dateafter ? \Carbon\Carbon::parse($l->aprv_dateafter)->format('d M Y, H:i') : '-' }}</div>
                    <span class="pill green">&#10003; Approved</span>
                </td>
            @endforeach
        </tr>
    </table>
</div>
</body>
</html>
