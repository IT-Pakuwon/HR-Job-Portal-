<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Pakta Integritas {{ $s['siknbr'] }}</title>
<style>
    @page { margin: 40px 50px 56px 50px; }
    .foot { position: fixed; left: 0; right: 0; bottom: -34px; text-align: center; font-size: 9px; color: #475569; border-top: 1px solid #cbd5e1; padding-top: 5px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #000; line-height: 1.4; }
    .head { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
    .head td { vertical-align: middle; }
    h1 { font-size: 15px; margin: 0; text-align: center; }
    h2 { font-size: 15px; margin: 12px 0 10px; text-align: center; text-decoration: underline; }
    p { margin: 0 0 8px; text-align: justify; }
    ol { margin: 0 0 0 0; padding-left: 22px; }
    ol ol { margin-top: 2px; margin-bottom: 4px; }
    li { margin-bottom: 2px; text-align: justify; }
    li.h { font-weight: bold; margin-top: 9px; }
    li.h > * { font-weight: normal; }
    table.ok { width: 100%; border-collapse: collapse; margin-top: 22px; page-break-inside: avoid; }
    table.ok > tbody > tr > td { vertical-align: top; padding: 0; }
    td.info { width: 58%; padding-top: 22px; }
    table.det { border-collapse: collapse; }
    table.det td { padding: 3px 0; font-size: 10.5px; vertical-align: top; }
    table.det td.k { width: 150px; }
    table.det td.c { width: 14px; }
    table.det td.v { font-weight: bold; }
    td.signcol { width: 42%; text-align: center; }
    .ttl { font-size: 11px; font-weight: bold; margin-bottom: 8px; }
    .materai { width: 112px; height: 62px; margin: 0 auto; border: 1px dotted #64748b; color: #64748b; font-size: 8.5px; text-align: center; }
    .materai div { padding-top: 24px; }
    .sigline { border-bottom: 1px solid #000; height: 22px; margin: 0 30px; }
    .signname { margin-top: 4px; font-size: 10.5px; font-weight: bold; }
</style>
</head>
<body>
<div class="foot">Nomor Perizinan: {{ $s['siknbr'] ?? '' }} untuk {{ $s['sitename'] ?? '' }}</div>
@php
    $logo = public_path('images/sites/' . strtoupper($s['siteid'] ?? '') . '.png');
    $logo = is_file($logo) ? $logo : null;
@endphp
<table class="head"><tr>
    <td style="width:25%">@if (is_file(public_path('images/k3-logo.jpg')))<img src="{{ public_path('images/k3-logo.jpg') }}" style="height:56px">@endif</td>
    <td style="width:50%"><h1>PAKTA INTEGRITAS</h1></td>
    <td style="width:25%; text-align:right">@if ($logo)<img src="{{ $logo }}" style="height:46px">@endif</td>
</tr></table>

<h2>Keselamatan untuk Pekerja / Tenant / Kontraktor / Sub Kontraktor</h2>

<p>Seluruh pekerja / Tenant / Kontraktor / Sub-Kontraktor harus dapat memenuhi persyaratan keselamatan sebelum memulai pekerjaan agar ijin bekerja di area {{ $s['sitename'] ?? 'mall' }} dapat diterbitkan.</p>

<ol>
    <li class="h">Kondisi Pekerja, Kondisi Peralatan, Perlengkapan serta alat bantu Kerja
        <ol type="a">
            <li>Seluruh pekerja dan pengawas pekerja dalam kondisi sehat jasmani dan rohani.</li>
            <li>Pihak Tenant atau Kontraktor wajib menyediakan Kotak P3K dan isinya.</li>
            <li>Jika terjadi kecelakaan kerja terhadap pekerja / Tenant / Kontraktor / Sub Kontraktor dan memerlukan penanganan lebih lanjut, maka pihak Tenant / Kontraktor / Sub kontraktor berkewajiban membawa pekerja / korban ke Rumah Sakit Terdekat.</li>
            <li>Seluruh perkakas, peralatan, perlengkapan dan alat bantu kerja WAJIB dalam kondisi baik, siap pakai dan sah menurut regulasi, masih berlaku bila ada masa berlakunya serta dapat dibuktikan keabsahannya.</li>
            <li>Khusus peralatan atau alat bantu sejenis alat angkat dan angkut seperti GONDOLA, OMME Lift dan sejenisnya WAJIB dilakukan pengecekan secara bersama sebelum melaksanakan pekerjaan.</li>
        </ol>
    </li>
    <li class="h">Alat Pelindung Diri
        <div style="font-weight:normal">Seluruh pekerja WAJIB dilengkapi dengan alat pelindung diri ( APD,PPE,PPJP ) sesuai dengan kebutuhan pekerjaan seperti :</div>
        <ol>
            <li>Helm Kerja</li>
            <li>Rompi pekerja</li>
            <li>Safety Belt / Body harness ( untuk kegiatan pekerjaan di ketinggian &gt; 1,8 dari lantai )</li>
            <li>Sepatu kerja</li>
            <li>Sarung tangan kerja</li>
            <li>Kaca mata kerja</li>
            <li>Masker</li>
            <li>Ear Plug</li>
        </ol>
    </li>
    <li class="h">Proteksi kebakaran area kerja
        <div style="font-weight:normal">Menyediakan Alat Pemadam Api Ringan (APAR) dengan Pressure Gauge sesuai dengan kebutuhan dan jenis potensi kelas kebakaran yang mungkin timbul pada saat pekerjaan dengan kondisi :</div>
        <ol>
            <li>Ukuran Minimal 3 Kg berjenis Clean agent/DCP per 100 m².</li>
            <li>Pressure APAR dalam kondisi baik ( jarum pressure gauge berada dalam batas toleransi ).</li>
            <li>Masa berlaku APAR belum habis dan dapat dibuktikan sesuai regulasi.</li>
            <li>Tabung dan aksesoris APAR dalam kondisi baik dan berfungsi.</li>
            <li>Fire Blanket untuk pekerjaan yang membutuhkan proteksi percikan api</li>
        </ol>
    </li>
    <li class="h">Kondisi lingkungan kerja
        <ol>
            <li>Lingkungan kerja WAJIB bersih dan rapih bebas dari tumpukan sampah, material kerja, makanan dan minuman pekerja.</li>
            <li>Lingkungan kerja WAJIB memiliki penerangan dan pencahayaan yang cukup.</li>
            <li>Lingkungan kerja WAJIB memiliki sirkulasi udara yang cukup ( untuk pekerjaan diruang terbatas perlu pembahasan terlebih dahulu terkait penilaian risiko dan kontrolnya ).</li>
            <li>Memisahkan barang yang mudah terbakar dari potensi panas, percikan atau nyala api.</li>
            <li>Pemasangan Instalasi listrik dan kebutuhan air yang digunakan untuk bekerja WAJIB mengikuti standard pihak Engineering Gedung.</li>
            <li>Pekerja / Tenant / Kontraktor / Sub Kontraktor wajib memberikan Rambu Peringatan sebagai tanda Bahaya di area kerja.</li>
            <li>Pekerjaan yang dilakukan diluar ruangan wajib memperhatikan kondisi cuaca termasuk kecepatan Angin, Hujan, Petir dan ergonomi.</li>
            <li>Dilarang Merokok diarea Kerja, Tangga Darurat dan Area Umum.</li>
            <li>Segera melapor ke Posko Security jika terjadi keadaan darurat{{ ($posko['number'] ?? '') !== '' ? ' nomor telepon ' . $posko['name'] . ' ' . $posko['number'] : '' }}.</li>
        </ol>
    </li>
    <li class="h">Metode dan keahlian pekerja
        <ol>
            <li>Setiap pekerja WAJIB memiliki keterampilan yang dibutuhkan dengan memiliki sertifikasi atau izin operasional yang dikeluarkan dinas terkait dan masih berlaku ( contoh : Gas =PGN, Gondola = SIO, Scafolding= SIO dan pekerjaan di ketinggian lainnya = TKBT Kemenaker ).</li>
            <li>Menyediakan tenaga pengawas dengan keahlian khusus dan memiliki sertifikasi yang masih berlaku sesuai dengan kebutuhan pekerjaan dan dapat dibuktikan keabsahannya.</li>
            <li>Metode kerja yang dilakukan tidak membahayakan diri pekerja, orang sekitar, lingkungan kerja serta tidak merusak properti gedung.</li>
            <li>Apabila pekerjaan yang dilakukan memerlukan metode khusus, pekerja atau penanggung jawab pekerja WAJIB membicarakan metode tersebut sebelum pelaksanaan kerja kepada pihak Building Management.</li>
        </ol>
    </li>
</ol>

<p style="margin-top:14px">Demikian persyaratan keselamatan ini dimaksudkan sebagai upaya pencegahan kecelakaan kerja di lingkungan kerja namun perlu ditegaskan dengan persyaratan ini tidak serta merta membebaskan tanggung jawab Kontraktor / Sub- Kontraktor / Tenant terhadap para pekerjanya maupun lingkungan kerjanya.</p>

<p>Dengan ini kami sebagai Penanggung jawab Pelaksana / Kontraktor / Sub-Kontraktor / Pekerja telah membaca, mengerti dan memahami segala persyaratan keselamatan yang WAJIB dipenuhi, dipatuhi dan dilaksanakan. Segala bentuk kecelakaan, kerusakan dan dampak kerugian yang timbul terhadap manusia maupun properti gedung beserta area sekitarnya dari pekerjaan atau pelanggaran persyaratan menjadi <b>TANGGUNG JAWAB PELAKSANA / KONTRAKTOR / SUB-KONTRAKTOR / PEKERJA.</b></p>


    <table class="ok"><tr>
    <td class="info">
        <table class="det">
            <tr><td class="k">Tenant / Kontraktor</td><td class="c">:</td><td class="v">{{ $s['storename'] ?? '' }}</td></tr>
            <tr><td class="k">Nama penanggung Jawab</td><td class="c">:</td><td class="v">{{ $s['requestpenanggungjawab'] ?? '' }}</td></tr>
            <tr><td class="k">Tenant / Perusahaan</td><td class="c">:</td><td class="v">{{ $s['companyname'] ?? '' }}</td></tr>
            <tr><td class="k">No. Telpon/HP</td><td class="c">:</td><td class="v">{{ $s['requestphone'] ?? '' }}</td></tr>
        </table>
    </td>
    <td class="signcol">
        <div class="ttl">Menyetujui</div>
        <div class="materai"><div>Materai Rp.10.000</div></div>
        <div class="sigline"></div>
        <div class="signname">{{ $s['requestpenanggungjawab'] ?? '' }}</div>
    </td>
</tr></table>
</body>
</html>
