{{-- The PSM / OLA / Addendum table of the Surat 1 / Surat 2 / Tindak Lanjut letters. Needs $docLabel, $agreement, $docs. --}}
@php
    $docT = $docs[0] ?? ['no' => '-', 'date' => null];
    $tradeT = trim((string) $agreement->trade_name);
    $cellT = 'border:1px solid #000; padding:1px 8px; vertical-align:top; text-align:left;';
@endphp

<table cellpadding="0" cellspacing="0" style="width:100%; border-collapse:collapse; margin:0 0 12px;">
    <tr>
        <td style="{{ $cellT }} width:26%; font-weight:bold;">{{ $docLabel }}</td>
        <td style="{{ $cellT }}">Nomor {{ $docT['no'] }}@if ($docT['date']) tanggal {{ \Carbon\Carbon::parse($docT['date'])->translatedFormat('j F Y') }}@endif</td>
    </tr>
    <tr>
        <td style="{{ $cellT }} font-weight:bold;">Nama Penyewa</td>
        <td style="{{ $cellT }}">{{ $agreement->business_name }}</td>
    </tr>
    <tr>
        <td style="{{ $cellT }} font-weight:bold;">Nama Toko</td>
        <td style="{{ $cellT }}">{{ $tradeT !== '' ? $tradeT : $agreement->business_name }}</td>
    </tr>
</table>
