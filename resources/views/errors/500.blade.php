<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>500 — Terjadi Kesalahan Server</title>
    <style>
        :root { color-scheme: light; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: #fdf7f9;
            color: #3b1f2b;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            line-height: 1.5;
        }
        .card {
            width: 100%;
            max-width: 520px;
            padding: 40px 28px;
            text-align: center;
            background: #ffffff;
            border: 1px solid #f3d4de;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(59, 31, 43, 0.08);
        }
        .code {
            display: inline-block;
            margin-bottom: 16px;
            padding: 4px 12px;
            border-radius: 999px;
            background: #fce7ef;
            color: #b4235a;
            font-size: 13px;
            font-weight: 600;
        }
        h1 { margin: 0 0 10px; font-size: 24px; }
        p { margin: 0 0 24px; color: #6b4a58; font-size: 15px; }
        a {
            display: inline-block;
            padding: 12px 22px;
            border-radius: 12px;
            background: #be185d;
            color: #ffffff;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
        }
        a:hover, a:focus { background: #9d174d; }
    </style>
</head>
<body>
    <main class="card">
        <span class="code">500</span>
        <h1>Terjadi Kesalahan Server</h1>
        <p>Maaf, permintaan Anda belum dapat diproses saat ini. Silakan coba lagi beberapa saat lagi.</p>
        <a href="{{ url('/') }}">Kembali ke Beranda</a>
    </main>
</body>
</html>
