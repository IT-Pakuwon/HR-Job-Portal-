{{-- Surat 1 / Surat 2 for a PSM (Mall), OLA (Office) or Addendum: "Permohonan Pengembalian ...". Shared by the PDF
     (surat-letter) and the email (emails.agreement-letter), styled inline so it does not depend on the host's CSS.
     Needs $kind (1 | 2), $docLabel ('PSM' | 'OLA' | 'Addendum'), $letterDate, $agreement, $company, $profile, $docs,
     $unitText, $returnAddress. --}}
@php
    $companyNameP = $company->cpny_name ?? $agreement->cpny_id;
    $buildingP = $profile['building'] ?: (\App\Services\AgreementLetterService::isOffice($agreement) ? 'gedung kami' : 'mal kami');
    $unitP = trim((string) $unitText);
    $pP = 'margin:0 0 10px; text-align:justify;';
@endphp

<div style="{{ $pP }}">Jakarta, {{ \Carbon\Carbon::parse($letterDate)->translatedFormat('j F Y') }}</div>

@if ($kind === 2)
    <div style="{{ $pP }}">
        Lampiran:<br>
        - 1 (satu) berkas tanda terima pengiriman {{ $docLabel }}<br>
        - 1 (satu) berkas Surat 1
    </div>
@else
    <div style="{{ $pP }}">Lampiran: 1 (satu) berkas tanda terima pengiriman {{ $docLabel }}</div>
@endif

<div style="margin:0 0 10px; font-weight:bold;">
    Kepada Yth.<br>
    {{ $agreement->business_name }}
    @if ($agreement->business_address)
        <br>{{ $agreement->business_address }}
    @endif
</div>

<div style="margin:0 0 10px; font-weight:bold;">Up. Direksi</div>

<div style="margin:0 0 12px; font-weight:bold;">
    <u>Perihal: Surat {{ $kind }}- Permohonan Pengembalian @if ($docLabel === 'Addendum'){{ $docLabel }}@else Perjanjian Sewa Menyewa (&ldquo;{{ $docLabel }}&rdquo;)@endif</u>
</div>

<p style="{{ $pP }}">Dengan hormat,</p>

<p style="{{ $pP }}">Sebelumnya kami mengucapkan terima kasih atas dukungan Bapak/Ibu dengan menjadi salah satu tenant kami di {{ $buildingP }}.</p>

<p style="{{ $pP }}">
    @if ($kind === 2)Menindaklanjuti surat kami perihal permohonan pengembalian {{ $docLabel }} (terlampir), sehubungan dengan @else Sehubungan dengan @endif sewa menyewa di {{ $unitP !== '' ? $unitP : 'unit Bapak/Ibu' }}
    kami mohon bantuan dan kerjasama Bapak/Ibu untuk menandatangani dan mengembalikan 2 (dua) set {{ $docLabel }} yang telah kami
    kirimkan kepada pihak Bapak/Ibu (sebagaimana tanda terima terlampir), yaitu sebagai berikut:
</p>

@include('pages.legal-agreement.pdf.partials.doc-table')

<p style="{{ $pP }}">Mohon masing-masing 2 (dua) set {{ $docLabel }} tersebut dikirimkan kepada kami ke alamat sebagai berikut:</p>

<div style="margin:0 0 10px 30px;">
    @foreach ($returnAddress as $line)
        @if (!empty($line['bold']))<strong>{{ $line['text'] }}</strong>@else{{ $line['text'] }}@endif<br>
    @endforeach
</div>

<p style="{{ $pP }}">
    Apabila setelah lewat jangka waktu tersebut kami belum menerima 2 (dua) set {{ $docLabel }} yang telah ditandatangani, maka
    dengan lewatnya waktu 2 (dua) minggu tersebut kami anggap Bapak/Ibu telah menandatangani dan menyetujui {{ $docLabel }} tersebut
    dan dengan demikian seluruh ketentuan dalam {{ $docLabel }} secara otomatis berlaku sah dan mengikat para pihak.
</p>

<p style="{{ $pP }}">Demikian kami sampaikan, atas perhatian dan kerjasamanya kami ucapkan terima kasih.</p>

<div style="margin-top:12px;">
    Hormat kami,<br>
    <strong>{{ $companyNameP }}</strong>
    <div style="height:46px;"></div>
</div>

<div style="margin-top:12px; border-top:1px solid #333; padding-top:6px; font-size:0.85em;">
    *Disclaimer:<br>
    <em>Surat ini diterbitkan secara otomatis oleh Legal Lease Module System. Mohon abaikan surat ini apabila Bapak/Ibu telah menandatangani dan mengembalikan {{ $docLabel }} sebelum surat ini diterima.</em>
</div>

@include('pages.legal-agreement.pdf.partials.auto-footer')
