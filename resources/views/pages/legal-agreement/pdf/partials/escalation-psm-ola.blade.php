{{-- Tindak Lanjut (escalation) to Marketing/Leasing for a PSM (Mall), OLA (Office) or Addendum. Shared by the PDF
     (surat-escalation) and the email (emails.agreement-letter).
     Needs $docLabel, $sentDate, $agreement, $profile, $docs, $unitText. --}}
@php
    $buildingE = $profile['building'] ?: (\App\Services\AgreementLetterService::isOffice($agreement) ? 'gedung kami' : 'mal kami');
    $unitE = trim((string) $unitText);
    $pE = 'margin:0 0 10px; text-align:justify;';
@endphp

<div style="{{ $pE }}">Jakarta, {{ \Carbon\Carbon::parse($sentDate)->translatedFormat('j F Y') }}</div>

<div style="{{ $pE }}">
    Lampiran:<br>
    - 1 (satu) berkas tanda terima pengiriman {{ $docLabel }}<br>
    - 1 (satu) berkas Surat 1 &amp; 2
</div>

<div style="margin:0 0 20px; font-weight:bold;">
    Kepada<br>
    Departemen Marketing/Leasing
</div>

<div style="margin:0 0 20px; font-weight:bold;">
    <u>Perihal: Tindak Lanjut Permohonan Pengembalian {{ $docLabel }}</u>
</div>

<p style="{{ $pE }}">Dengan hormat,</p>

<p style="{{ $pE }}">
    Menindaklanjuti surat 1 dan 2 perihal permohonan pengembalian {{ $docLabel }} yang telah kami kirimkan kepada
    <strong>{{ $agreement->business_name }}</strong> (terlampir), sehubungan dengan sewa menyewa di
    {{ $buildingE }}@if ($unitE !== '') {{ $unitE }}@endif,
    kami mohon bantuan dan kerjasama Bapak/Ibu untuk turut melakukan <em>follow up</em> dan mengingatkan
    <strong>{{ $agreement->business_name }}</strong> untuk menandatangani dan mengembalikan 2 (dua) set {{ $docLabel }} sebagai berikut:
</p>

@include('pages.legal-agreement.pdf.partials.doc-table')

<p style="{{ $pE }}">Demikian kami sampaikan, atas perhatian dan kerjasamanya kami ucapkan terima kasih.</p>

<div style="margin-top:24px; border-top:1px solid #333; padding-top:6px; font-size:0.85em;">
    *Disclaimer:<br>
    <em>Surat ini diterbitkan secara otomatis oleh Legal Lease Module System. Mohon abaikan surat ini apabila Penyewa telah menandatangani dan mengembalikan {{ $docLabel }} sebelum surat ini diterima.</em>
</div>

@include('pages.legal-agreement.pdf.partials.auto-footer')
