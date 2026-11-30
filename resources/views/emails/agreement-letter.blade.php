{{-- Email of a PSM (Mall) / OLA (Office) / Addendum Surat 1, Surat 2 or Tindak Lanjut: the letter itself, with no
     banner, so it reads the same as the attached PDF. $letterPartial picks the letter. --}}
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>

<body style="margin:0;padding:24px 16px;background:#ffffff;">
    <div style="max-width:680px;margin:0 auto;font-family:Calibri,Arial,Helvetica,sans-serif;font-size:14.5px;line-height:1.5;color:#111111;">
        @include($letterPartial)
    </div>
</body>

</html>
