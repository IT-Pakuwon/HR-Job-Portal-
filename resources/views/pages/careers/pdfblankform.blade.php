<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Application Form</title>
<style>
    @page { margin: 30px 34px 38px; }
    * { box-sizing: border-box; }
    body { font-family: Helvetica, Arial, sans-serif; font-size: 9.5px; color: #1f2937; }
    .head { border-bottom: 3px solid #0369a1; padding-bottom: 10px; margin-bottom: 6px; }
    .head h1 { font-size: 20px; letter-spacing: 2.5px; margin: 0; color: #0f172a; }
    .head .sub { font-size: 8.5px; color: #6b7280; letter-spacing: 1.5px; margin: 4px 0 0; text-transform: uppercase; }
    .head .pos { width: 190px; vertical-align: bottom; font-size: 8px; color: #6b7280; letter-spacing: .6px; }
    .head .pos div { border-bottom: 1px solid #9ca3af; height: 20px; margin-top: 2px; }
    .sec { margin-top: 14px; page-break-inside: avoid; }
    .sec.pb { page-break-before: always; margin-top: 0; }
    .foot { position: fixed; left: 0; right: 0; bottom: -26px; border-top: 1px solid #d1d5db; padding-top: 5px; font-size: 8px; color: #9ca3af; letter-spacing: .5px; }
    .foot .pg { float: right; }
    .foot .pg:after { content: "Page " counter(page); }
    .sec h2 { font-size: 9px; letter-spacing: 1.6px; text-transform: uppercase; color: #0369a1; border-bottom: 1px solid #cbd5e1; padding: 0 0 4px; margin: 0 0 5px; }
    table { width: 100%; border-collapse: collapse; }
    table.g th, table.g td { border: 1px solid #d1d5db; padding: 5px; }
    table.g th { background: #f1f5f9; color: #334155; border-bottom: 1.5px solid #64748b; font-size: 8.5px; text-align: left; }
    table.g td { color: #9ca3af; font-size: 8px; }
    table.r { width: 100%; table-layout: fixed; margin-top: 9px; }
    table.r td { vertical-align: top; }
    .fl { font-size: 8px; color: #6b7280; letter-spacing: .3px; margin-bottom: 2px; white-space: nowrap; }
    .fv { border-bottom: 1px solid #9ca3af; height: 15px; }
    .nw { white-space: nowrap; display: inline-block; margin-right: 12px; }
    .nw .ot { margin-right: 0; }
    .ln2 { margin-top: 5px; }
    .fo { min-height: 15px; font-size: 9px; padding-top: 2px; }
    .fo.np { border-bottom: 0; height: auto; padding-top: 0; }
    table.pt { width: 100%; table-layout: fixed; }
    td.pg { width: 8px; }
    .pv { border-bottom: 1px solid #9ca3af; height: 15px; }
    .pc { font-size: 7px; color: #9ca3af; text-align: center; padding-top: 1px; }
    .ot { font-size: 9px; color: #1f2937; margin-right: 14px; }
    .sm .ot { font-size: 8.5px; margin-right: 8px; }
    .chip { display: inline-block; white-space: nowrap; padding: 3px 0; margin: 2px 14px 0 0; }
    .chip .ot { margin-right: 0; }
    td.ra { text-align: right; }
    td.ra .ot { margin-right: 0; margin-left: 0; }
    td.ra .cb { margin-left: 14px; margin-right: 4px; }
    .cb { display: inline-block; width: 9px; height: 9px; border: 1px solid #475569; margin: 0 4px 0 0; vertical-align: middle; }
    .photo { width: 82px; height: 108px; border: 1px dashed #94a3b8; text-align: center; color: #94a3b8; font-size: 8px; padding-top: 44px; }
    .en { font-weight: normal; font-style: italic; color: #6b7280; font-size: 7.5px; letter-spacing: 0; text-transform: none; }
    td.lb { color: #334155; font-size: 8.5px; font-weight: bold; }
    .ms { margin: 4px 0 8px; }
    td.wl { color: #334155; font-size: 8.5px; vertical-align: top; }
    table.wk th { font-size: 8px; }
    .sub2 { font-size: 8.5px; font-weight: bold; color: #334155; margin: 8px 0 4px; }
    .rq { color: #e11d48; font-weight: bold; }
    .note { color: #6b7280; font-size: 8px; margin: 4px 0 0; }
</style>
</head>
<body>
@php
    // English is the main text everywhere; the Indonesian translation follows in small grey italics.
    // Required fields (match the online form) get a red asterisk.
    $req = ["Birth Place","Date of Birth","Height (cm)","Weight (kg)","Gender","Religion","Marital Status","Full Name","Nick Name","KTP ID (required if WNI)","Citizenship","Domicile Address (as on KTP / ID Card)","Residential Address","City / Regency","Home Phone","Mobile Phone","Email Address","Urgent Contact Name","Urgent Contact Relation","Expected Salary Gross / THP","Expectations if accepted","Ever applied or worked at this company before?","Currently applying at another company?"];
    // Field label => Indonesian translation.
    $tr = [
        'Full Name' => 'Nama Lengkap', 'Nick Name' => 'Nama Panggilan', 'Gender' => 'Jenis Kelamin',
        'Birth Place' => 'Tempat Lahir', 'Date of Birth' => 'Tanggal Lahir', 'Age' => 'Usia',
        'Height (cm)' => 'Tinggi', 'Weight (kg)' => 'Berat', 'Blood Type' => 'Gol. Darah',
        'Citizenship' => 'Kewarganegaraan', 'KTP ID (required if WNI)' => 'No. KTP (wajib jika WNI)',
        'Domicile Address (as on KTP / ID Card)' => 'Alamat Domisili (sesuai KTP)',
        'Residential Address' => 'Alamat Tempat Tinggal', 'City / Regency' => 'Kota / Kabupaten', 'Postal Code' => 'Kode Pos',
        'Religion' => 'Agama', 'Marital Status' => 'Status Pernikahan',
        'Do you have a driver license?' => 'Apakah Anda memiliki SIM?',
        'License type (select all that apply, skip if No)' => 'Jenis SIM (pilih semua yang sesuai, lewati jika Tidak)',
        'Home Phone' => 'Telepon Rumah', 'Mobile Phone' => 'Telepon Seluler', 'Email Address' => 'Alamat Email',
        'Facebook Account' => 'Akun Facebook', 'Instagram Account' => 'Akun Instagram', 'X Account' => 'Akun X', 'LinkedIn Account' => 'Akun LinkedIn',
        'Urgent Contact Name' => 'Nama Kontak Darurat', 'Urgent Contact Relation' => 'Hubungan Kontak Darurat',
        'How did you find out about this job vacancy?' => 'Dari mana Anda mengetahui lowongan ini?',
        'If Colleague / Referral, please write the name' => 'Jika Rekan / Referensi, tuliskan namanya',
        'Have you ever had a serious illness, surgery or been hospitalized?' => 'Pernahkah Anda menderita sakit serius, operasi, atau dirawat inap?',
        'If yes, please explain (illness, year, current condition)' => 'Jika ya, jelaskan (penyakit, tahun, kondisi saat ini)',
        'Have you ever been involved in or convicted of a criminal case?' => 'Pernahkah Anda terlibat atau dihukum dalam kasus pidana?',
        'If yes, please explain (case, year, status)' => 'Jika ya, jelaskan (kasus, tahun, status)',
        'Career Achievement' => 'Pencapaian Karier', 'Expected Salary Gross / THP' => 'Gaji yang Diharapkan (Bruto / THP)',
        'Expectations if accepted' => 'Harapan jika diterima',
        'Ever applied or worked at this company before?' => 'Pernah melamar / bekerja di perusahaan ini?',
        'If yes, when / where' => 'Jika ya, kapan / di mana',
        'Currently applying at another company?' => 'Sedang melamar di perusahaan lain?',
        'If yes, which' => 'Jika ya, yang mana',
    ];
    // Checkbox option => Indonesian (only shown where the row has room).
    $trO = ['Yes' => 'Ya', 'No' => 'Tidak', 'Male' => 'Pria', 'Female' => 'Wanita', 'Strength' => 'Kelebihan', 'Weakness' => 'Kekurangan',
            'Parent' => 'Orang Tua', 'Spouse' => 'Pasangan', 'Sibling' => 'Saudara', 'Relative' => 'Kerabat', 'Friend' => 'Teman', 'Other' => 'Lainnya',
            'Colleague / Referral' => 'Rekan / Referensi', 'Not Married' => 'Belum Menikah', 'Married' => 'Menikah', 'Divorced' => 'Cerai',
            'Indonesian Citizen (WNI)' => '', 'Foreign National (WNA)' => ''];
    // Row heights (px) per page, tuned so the form fills exactly 4 pages.
    $H1 = 20; $H2 = 28; $H3 = 12; $HW = 10;
    $lab = fn ($t) => e($t).(in_array($t, $req) ? ' <span class="rq">*</span>' : '').(isset($tr[$t]) ? ' <span class="en">'.e($tr[$t]).'</span>' : '');
    $opt = fn ($o, bool $t) => e($o).($t && ! empty($trO[$o]) ? ' <span class="en">'.e($trO[$o]).'</span>' : '');
    $cb = fn (array $opts, bool $t = false) => implode('', array_map(fn ($o) => '<span class="nw"><span class="cb"></span><span class="ot">'.$opt($o, $t).'</span></span>', $opts));
    // Checkbox options as light outlined chips.
    $chips = fn (array $opts, bool $t = false) => implode('', array_map(fn ($o) => '<span class="chip"><span class="cb"></span><span class="ot">'.$opt($o, $t).'</span></span>', $opts));
    // Split blank: small underlined boxes with a caption under each (e.g. Day / Month / Year).
    $parts = function (array $caps, array $w) {
        $o = '<table class="pt"><tr>';
        foreach ($caps as $i => $c) { $o .= '<td style="width:'.$w[$i].'%"><div class="pv"></div><div class="pc">'.e($c).'</div></td>'.($i < count($caps) - 1 ? '<td class="pg"></td>' : ''); }
        return $o.'</tr></table>';
    };
    // One row of stacked fields: small label on top, writing line (or checkbox options) below.
    // $cells: [label, width %, optional html for the answer area, optional right-align flag].
    $row = function (array $cells) use ($lab) {
        $out = '<table class="r"><tr>';
        $n = count($cells);
        foreach ($cells as $i => $c) {
            $out .= '<td'.(isset($c[3]) ? ' class="ra"' : '').' style="width:'.$c[1].'%;'.($i < $n - 1 ? 'padding-right:14px' : '').'"><div class="fl">'.$lab($c[0]).'</div>'
                .(isset($c[2]) ? '<div class="fo'.(str_starts_with($c[2], '<table') ? ' np' : '').'">'.$c[2].'</div>' : '<div class="fv"></div>').'</td>';
        }
        return $out.'</tr></table>';
    };
    $pairs = function (array $items) use ($row) {
        $out = '';
        foreach (array_chunk($items, 2) as $r) {
            $out .= $row(array_map(fn ($l) => [$l, 50], $r) + (count($r) === 1 ? [1 => ['', 50, '&nbsp;']] : []));
        }
        return $out;
    };
    $full = fn (array $items) => implode('', array_map(fn ($l) => $row([[$l, 100]]), $items));
    // Bilingual caption helper: English + small Indonesian italics.
    $bi = fn ($en, $id) => e($en).' <span class="en">'.e($id).'</span>';
    // Table header cell: English on top, Indonesian under it.
    $th = fn ($en, $id, $w = null, $extra = '') => '<th'.($w ? ' style="width:'.$w.'%"' : '').' '.$extra.'>'.e($en).'<br><span class="en">'.e($id).'</span></th>';
@endphp

<div class="foot">Pakuwon Group - Application Form <span class="en">Formulir Lamaran Kerja</span><span class="pg"></span></div>

<div class="head">
    <table><tr>
        <td><h1>APPLICATION FORM</h1><p class="sub">Formulir Lamaran Kerja</p></td>
        <td class="pos">Position applied <span class="en">Posisi yang dilamar</span><div></div></td>
    </tr></table>
</div>

<div class="sec">
    <h2>Personal Information <span class="en">Data Pribadi</span></h2>
    <table><tr><td style="padding-right:18px">
        {!! $row([['Full Name',40],['Nick Name',34],['Gender',26,$cb(['Male','Female'], true)]]) !!}
        {!! $row([['Birth Place',30],['Date of Birth',44,$parts(['Day','Month','Year'],[25,25,50])],['Age',26]]) !!}
        {!! $row([['Height (cm)',34],['Weight (kg)',34],['Blood Type',32,$cb(['A','AB','B','O','Other'])]]) !!}
    </td><td style="width:84px; vertical-align:top; padding-top:4px"><div class="photo">Photo 3x4 <span class="rq">*</span></div></td></tr></table>
    {!! $row([['Citizenship',42,$cb(['Indonesian Citizen (WNI)','Foreign National (WNA)'])],['KTP ID (required if WNI)',58]]) !!}
    {!! $row([['Domicile Address (as on KTP / ID Card)',100]]) !!}
    {!! $row([['Residential Address',100]]) !!}
    {!! $row([['City / Regency',60],['Postal Code',40]]) !!}
    {!! $row([['Religion',60,'<span class="sm">'.$cb(['Islam','Christian','Catholic','Hinduism','Buddhism','Confucianism']).'</span>'],['Marital Status',40,'<span class="sm">'.$cb(['Single','Married','Divorced','Widowed']).'</span>']]) !!}
</div>

<div class="sec">
    <h2>Driver License <span class="en">Surat Izin Mengemudi (SIM)</span></h2>
    {!! $row([['Do you have a driver license?',28,$chips(['Yes','No'], true)],['License type (select all that apply, skip if No)',72,$chips(['SIM A (Car)','SIM C (Motorcycle)','SIM B1 (Light Truck)','SIM B2 (Heavy Vehicle)'])]]) !!}
</div>

<div class="sec">
    <h2>Contact Information <span class="en">Informasi Kontak</span></h2>
    {!! $row([['Home Phone',30],['Mobile Phone',30],['Email Address',40]]) !!}
    {!! $row([['Facebook Account',50],['Instagram Account',50]]) !!}
    {!! $row([['X Account',50],['LinkedIn Account',50]]) !!}
    {!! $row([['Urgent Contact Name',36],['Urgent Contact Relation',64,$cb(['Parent','Spouse','Sibling','Relative','Friend','Other'])]]) !!}
</div>

<div class="sec">
    <h2>Family Background <span class="en">Latar Belakang Keluarga</span></h2>
    <table class="g">
        <tr>
            {!! $th('Parent', 'Orang Tua', 22) !!}
            {!! $th('Name', 'Nama', 28) !!}
            {!! $th('Age', 'Umur', 12) !!}
            {!! $th('Education', 'Pendidikan', 19) !!}
            {!! $th('Profession', 'Pekerjaan', 19) !!}
        </tr>
        <tr><td class="lb">Father <span class="en">Ayah</span></td><td></td><td></td><td></td><td></td></tr>
        <tr><td class="lb">Mother <span class="en">Ibu</span></td><td></td><td></td><td></td><td></td></tr>
    </table>
    <p class="sub2">Brothers / Sisters, including yourself <span class="en">Saudara termasuk Anda sendiri</span></p>
    <table class="g">
        <tr>
            <th style="width:22px">No</th>
            {!! $th('Name', 'Nama', 32) !!}
            {!! $th('Sex', 'L/P', 10) !!}
            {!! $th('Age', 'Umur', 11) !!}
            {!! $th('Education', 'Pendidikan', 21) !!}
            {!! $th('Profession', 'Pekerjaan', 21) !!}
        </tr>
        @for ($i = 1; $i <= 5; $i++)
        <tr><td style="height:{{ $H1 }}px">{{ $i }}</td><td></td><td></td><td></td><td></td><td></td></tr>
        @endfor
    </table>
    <p class="note">If the one has passed away, just mention the educational background &amp; the job when the one was still alive.<br><span class="en">Bila sudah meninggal dunia sebutkan pendidikan dan pekerjaan ketika masa hidupnya.</span></p>
</div>
<div class="sec pb">
    <h2>Marital Status <span class="en">Status Pernikahan</span></h2>
    <p class="ms">{!! $cb(['Not Married','Married','Divorced'], true) !!}</p>
    <table class="g">
        <tr>
            <th style="width:19%">&nbsp;</th>
            {!! $th('Name', 'Nama', 27) !!}
            {!! $th('Sex', 'L/P', 9) !!}
            {!! $th('Birth Date', 'Tgl Lahir', 15) !!}
            {!! $th('Education', 'Pendidikan', 15) !!}
            {!! $th('Profession', 'Pekerjaan', 15) !!}
        </tr>
        @foreach ([['Spouse', 'Istri / Suami'], ['First Child', 'Anak I'], ['Second Child', 'Anak II'], ['Third Child', 'Anak III']] as $m)
        <tr><td class="lb" style="height:{{ $H2 }}px">{{ $m[0] }}<br><span class="en">{{ $m[1] }}</span></td><td></td><td></td><td></td><td></td><td></td></tr>
        @endforeach
    </table>
</div>
<div class="sec">
    <h2>Education &amp; Skill <span class="en">Pendidikan dan Keterampilan</span></h2>
    <p class="sub2">1. Formal <span class="en">Formal</span> &nbsp;<span class="en">- fill in your last 3 education levels / isi 3 pendidikan terakhir</span></p>
    <table class="g">
        <tr>
            {!! $th('Type of School', 'Jenis Sekolah', 19, 'rowspan="2"') !!}
            {!! $th('Name / Address of School', 'Nama / Alamat Sekolah', 41, 'rowspan="2"') !!}
            <th colspan="2" style="text-align:center">Year <span class="en">Tahun</span></th>
            {!! $th('GPA', 'Nilai', 12, 'rowspan="2"') !!}
        </tr>
        <tr>
            <th style="width:14%">From <span class="en">Dari</span></th>
            <th style="width:14%">To <span class="en">Hingga</span></th>
        </tr>
        @for ($i = 1; $i <= 3; $i++)
        <tr><td style="height:{{ $H2 }}px">{{ $i }}</td><td></td><td></td><td></td><td></td></tr>
        @endfor
    </table>
    <p class="sub2">2. Courses <span class="en">Kursus / Penataran</span></p>
    <table class="g">
        <tr>
            {!! $th('Courses', 'Kursus / Penataran', 33, 'rowspan="2"') !!}
            <th colspan="2" style="text-align:center">Year <span class="en">Tahun</span></th>
            {!! $th('Diplomas / Remarks', 'Ijazah / Keterangan', 20, 'rowspan="2"') !!}
            {!! $th('Paid by', 'Dibiayai oleh', 19, 'rowspan="2"') !!}
        </tr>
        <tr>
            <th style="width:14%">From <span class="en">Dari</span></th>
            <th style="width:14%">To <span class="en">Sampai</span></th>
        </tr>
        @for ($i = 1; $i <= 4; $i++)
        <tr><td style="height:{{ $H2 }}px">{{ $i }}</td><td></td><td></td><td></td><td></td></tr>
        @endfor
    </table>
    <p class="sub2">3. Language Proficiency <span class="en">Kemampuan Berbahasa Asing</span></p>
    <table class="g">
        <tr>
            {!! $th('Language', 'Bahasa', 40) !!}
            {!! $th('Active', 'Aktif', 30) !!}
            {!! $th('Passive', 'Pasif', 30) !!}
        </tr>
        @foreach ([['1. Mother Language', 'Bahasa Ibu'], ['2. Other Language', 'Bahasa Lain'], ['3. Other Language', 'Bahasa Lain']] as $l)
        <tr><td class="lb" style="height:{{ $H2 }}px">{{ $l[0] }} <span class="en">{{ $l[1] }}</span> :</td><td></td><td></td></tr>
        @endforeach
    </table>
</div>
<div class="sec pb" style="page-break-inside: auto">
    <h2>Work Experience <span class="en">Pekerjaan dan Pengalaman</span></h2>
    <p class="sub2" style="margin-top:2px">Starting from the most recent <span class="en">Dimulai dari yang terakhir</span></p>
    @for ($w = 1; $w <= 4; $w++)
    <table class="g wk">
        <tr>
            <th colspan="2" style="width:34%">Month &amp; Year <span class="en">Bulan &amp; Tahun</span></th>
            {!! $th('Company Name & Address', 'Nama & Alamat Perusahaan', 40) !!}
            {!! $th('Position', 'Jabatan', 26) !!}
        </tr>
        <tr>
            <th style="width:17%">From <span class="en">Dari</span></th>
            <th style="width:17%">Until <span class="en">Hingga</span></th>
            <td rowspan="2" style="height:{{ $HW * 2 }}px"></td>
            <td rowspan="2"></td>
        </tr>
        <tr><td style="height:{{ $HW }}px"></td><td></td></tr>
        <tr><td colspan="4" class="wl" style="height:{{ $HW }}px">Supervisor Name <span class="en">Nama Atasan Anda</span> :</td></tr>
        <tr><td colspan="4" class="wl" style="height:{{ $HW }}px">Description of Duties <span class="en">Ringkasan Tugas</span> :</td></tr>
        <tr><td colspan="4" class="wl" style="height:{{ $HW }}px">Salary &amp; Allowance Received <span class="en">Gaji dan Tunjangan yang Diterima</span> :</td></tr>
        <tr><td colspan="4" class="wl" style="height:{{ $HW }}px">Reason for Leaving <span class="en">Alasan Berhenti</span> :</td></tr>
    </table>
    <div style="height:7px"></div>
    @endfor
</div>
<div class="sec">
    <h2>Strengths &amp; Weaknesses <span class="en">Kelebihan &amp; Kekurangan</span></h2>
    <table class="g">
        <tr><th style="width:22px">No</th>{!! $th('Type', 'Jenis', 30) !!}{!! $th('Description', 'Deskripsi') !!}</tr>
        @for ($i = 1; $i <= 4; $i++)
        <tr><td style="height:{{ $H3 }}px">{{ $i }}</td><td style="color:#1f2937">{!! $cb(['Strength', 'Weakness'], true) !!}</td><td></td></tr>
        @endfor
    </table>
</div>
<div class="sec">
    <h2>Skills <span class="en">Keterampilan</span></h2>
    <table class="g">
        <tr><th style="width:22px">No</th>{!! $th('Description', 'Deskripsi') !!}</tr>
        @for ($i = 1; $i <= 5; $i++)
        <tr><td style="height:{{ $H3 }}px">{{ $i }}</td><td></td></tr>
        @endfor
    </table>
</div>

<div class="sec">
    <h2>Source Information <span class="en">Sumber Informasi</span></h2>
    {!! $row([['How did you find out about this job vacancy?',100,$cb(['LinkedIn','Jobstreet','Instagram','Telegram','Colleague / Referral'])]]) !!}
    {!! $row([['If Colleague / Referral, please write the name',100]]) !!}
</div>

<div class="sec">
    <h2>Illness History <span class="en">Riwayat Penyakit</span></h2>
    {!! $row([['Have you ever had a serious illness, surgery or been hospitalized?',100,$cb(['Yes','No'], true)]]) !!}
    {!! $row([['If yes, please explain (illness, year, current condition)',100]]) !!}
</div>

<div class="sec">
    <h2>Criminal History <span class="en">Riwayat Kriminal</span></h2>
    {!! $row([['Have you ever been involved in or convicted of a criminal case?',100,$cb(['Yes','No'], true)]]) !!}
    {!! $row([['If yes, please explain (case, year, status)',100]]) !!}
</div>

<div class="sec">
    <h2>Career &amp; Salary <span class="en">Karier &amp; Gaji</span></h2>
    {!! $full(['Career Achievement']) !!}
    {!! $full(['Expected Salary Gross / THP']) !!}
    {!! $full(['Expectations if accepted']) !!}
    {!! $row([['Ever applied or worked at this company before?',62,$cb(['Yes','No'], true)],['If yes, when / where',38]]) !!}
    {!! $row([['Currently applying at another company?',62,$cb(['Yes','No'], true)],['If yes, which',38]]) !!}
</div>

<div class="sec">
    <h2>Reference Information <span class="en">Informasi Referensi</span></h2>
    <p style="margin:0 0 3px;font-size:8px;color:#6b7280">Your reference and recommendation can be gotten from <span class="en">Referensi dan rekomendasi dapat diperoleh dari</span></p>
    <table class="g">
        <tr>
            {!! $th('Name', 'Nama', 22) !!}
            {!! $th('Address & Phone Number', 'Alamat & No. Telepon', 44) !!}
            {!! $th('Position', 'Jabatan', 20) !!}
            {!! $th('Relation', 'Hubungan', 14) !!}
        </tr>
        @for ($i = 0; $i < 2; $i++)
            <tr>@for ($j = 0; $j < 4; $j++)<td style="height:{{ $H3 }}px"></td>@endfor</tr>
        @endfor
    </table>
</div>

<div class="sec">
    <h2>Relative Information <span class="en">Informasi Kerabat</span></h2>
    <p style="margin:0 0 3px;font-size:8px;color:#6b7280">Relative working in Pakuwon Group? <span class="en">Apakah ada saudara yang bekerja di Pakuwon Group?</span> <span style="color:#1f2937">{!! $cb(['Yes','No'], true) !!}</span></p>
    <table class="g">
        <tr>
            {!! $th('Name', 'Nama', 50) !!}
            {!! $th('Division', 'Divisi', 50) !!}
        </tr>
        <tr><td style="height:{{ $H3 }}px"></td><td></td></tr>
    </table>
</div>

<div class="sec" style="page-break-inside: avoid">
    <h2>Declaration <span class="en">Pernyataan</span></h2>
    <div style="border:1px solid #d1d5db;border-left:3px solid #2c6aa0;background:#f8fafc;padding:6px 8px;margin:5px 0 10px;line-height:1.45">
        <div style="font-size:9px;color:#1f2937">I declare that all information given above is true and correct.</div>
        <div style="font-size:8.5px;color:#6b7280;font-style:italic">Saya menyatakan bahwa semua data yang saya isi di atas adalah benar dan dapat dipertanggungjawabkan.</div>
    </div>
    <table style="width:100%;border-collapse:collapse">
        <tr>
            <td style="width:54%"></td>
            <td style="width:46%;vertical-align:bottom">
                <table style="width:100%;border-collapse:collapse">
                    <tr><td style="width:92px;font-size:8.5px;color:#6b7280;padding-bottom:2px">Place, Date <span class="en">Tempat, Tanggal</span></td><td style="border-bottom:1px solid #64748b;height:22px;font-size:9px;color:#9ca3af;text-align:right">,&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;/&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;/&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</td></tr>
                </table>
                <div style="height:50px"></div>
                <div style="border-top:1px solid #64748b;padding-top:3px;font-size:8.5px;color:#6b7280">Applicant Signature <span class="en">Tanda Tangan Pelamar</span></div>
                <div style="font-size:8px;color:#9ca3af;padding-top:2px">( Full Name <span class="en">Nama Lengkap</span> )</div>
            </td>
        </tr>
    </table>
</div>
</body>
</html>
