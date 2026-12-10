<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title>Persiapan Data | Atlas Banjir Tuban</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <style>
        :root { color-scheme: light dark; --bg: #f4f5f7; --card: #ffffff; --ink: #09090b; --muted: #52525b; --inset: #eceef2; --border: #e4e5e9; --accent: #3448a8; }
        @media (prefers-color-scheme: dark) {
            :root { --bg: #0a0b0e; --card: #13151a; --ink: #f4f4f5; --muted: #a1a1aa; --inset: #1c1f26; --border: #23262f; --accent: #93a8ff; }
        }
        body { margin: 0; padding: 1.5rem; background: var(--bg); color: var(--ink); font-family: "DM Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; line-height: 1.6; }
        main { max-width: 40rem; margin: 10vh auto; padding: 2rem; background: var(--card); border: 1px solid var(--border); border-radius: 20px; box-shadow: 0 4px 16px rgb(9 9 11 / 0.04); }
        h1 { margin-top: 0; font-size: 1.5rem; letter-spacing: -0.025em; }
        p { color: var(--muted); }
        code, pre { font-family: "IBM Plex Mono", ui-monospace, SFMono-Regular, Menlo, monospace; }
        pre { background: var(--inset); padding: 0.9rem 1rem; border: 1px solid var(--border); border-radius: 10px; overflow-x: auto; font-size: 0.9rem; color: var(--accent); font-weight: 600; }
    </style>
</head>
<body>
    <main>
        <h1>Data analisis belum disiapkan</h1>
        <p>{{ $message }}</p>
        <p>Pastikan virtual environment Python sudah terpasang dengan dependensi pada <code>requirements.txt</code>, lalu jalankan perintah berikut di folder utama proyek:</p>
        <pre>php artisan flood:prepare</pre>
        <p>Perintah ini menjalankan inferensi pada model <code>fcm_ninit20</code> tersimpan tanpa melatih ulang model, lalu menyimpan hasilnya ke <code>storage/app/flood/results.json</code>.</p>
    </main>
</body>
</html>
