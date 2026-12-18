<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Terlalu Banyak Percobaan Login</title>
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; font: 16px Arial, sans-serif; background: #111827; color: #f9fafb; text-align: center; }
        main { padding: 2rem; max-width: 32rem; }
        p { line-height: 1.6; color: #d1d5db; }
        a { display: inline-block; margin-top: 1rem; color: #93c5fd; }
    </style>
</head>
<body>
    <main>
        <h1>Terlalu Banyak Percobaan Login</h1>
        <p>{{ $message }}</p>
        <a href="{{ route('login') }}">Kembali ke halaman login</a>
    </main>
</body>
</html>
