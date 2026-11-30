<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Tindak Lanjut - {{ $agreement->agreement_id }}</title>
    <style>
        @page {
            size: A4;
            margin: 14mm 20mm 12mm;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 11.5px;
            color: #111;
            line-height: 1.42;
            margin: 0;
            padding: 0;
        }
    </style>
</head>

<body>

    @include('pages.legal-agreement.pdf.partials.escalation-psm-ola')

</body>

</html>
