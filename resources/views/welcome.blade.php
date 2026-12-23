<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>SI-PRODI | Universitas Mega Buana Palopo</title>
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f5f7fb;color:#172b49;font:16px/1.6 system-ui,sans-serif}
        header{background:#17365d;color:white;padding:24px max(24px,calc((100vw - 1040px)/2));display:flex;align-items:center;gap:16px}
        .mark{display:grid;place-items:center;width:48px;height:48px;border:1px solid #ffffff65;border-radius:12px;font-weight:800}
        header small{color:#cdddf2}main{max-width:1040px;margin:48px auto;padding:0 24px}
        .hero{background:white;border:1px solid #dbe3ef;border-radius:20px;padding:clamp(24px,5vw,56px)}
        .eyebrow{font-size:12px;letter-spacing:.12em;font-weight:700;color:#245b9d}h1{font-size:clamp(28px,4.5vw,46px);line-height:1.15;margin:14px 0}
        p{color:#53657a}.notice{border-left:4px solid #b45309;background:#fff8ed;padding:14px 18px;border-radius:6px;margin:24px 0}
        a{color:#17365d}.button{display:inline-block;background:#17365d;color:white;text-decoration:none;padding:11px 18px;border-radius:8px;font-weight:650}
        .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:14px;margin-top:20px}.card{background:white;border:1px solid #dbe3ef;border-radius:12px;padding:20px}.card h2{font-size:17px;margin:0}.card p{font-size:14px;margin-bottom:0}footer{margin-top:28px;font-size:13px;color:#65768c}
    </style>
</head>
<body>
<header><div class="mark" aria-hidden="true">SP</div><div><strong>SI-PRODI</strong><br><small>Universitas Mega Buana Palopo</small></div></header>
<main>
    <section class="hero">
        <span class="eyebrow">MILESTONE M1b · FONDASI AKSES</span>
        <h1>Sistem Informasi Perencanaan dan Pelaporan Program Studi</h1>
        <p>Perencanaan, monitoring, evaluasi, dan laporan program kerja semester dalam satu sistem multi-fakultas.</p>
        <div class="notice"><strong>Lingkungan pengembangan.</strong> Master organisasi dan penugasan pengguna tersedia untuk pengembangan. Akses panel memerlukan akun dengan penugasan aktif. Data operasional dan akses produksi belum tersedia.</div>
        @if (app()->environment(['local', 'testing']) && config('siprodi.bootstrap_panel_enabled'))
            <a class="button" href="{{ route('filament.admin.auth.login') }}">Masuk ke panel pengembangan</a>
        @endif
    </section>
    <section class="grid" aria-label="Rencana modul">
        <article class="card"><h2>Perencanaan</h2><p>Usulan program kerja dan target semester.</p></article>
        <article class="card"><h2>Monitoring</h2><p>Realisasi, bukti, indikator kinerja, dan tindak lanjut.</p></article>
        <article class="card"><h2>Pelaporan</h2><p>LPJ program studi, konsolidasi fakultas, dan arsip.</p></article>
    </section>
    <footer>SI-PRODI · Tahap 7 / M1b · Tidak untuk data produksi.</footer>
</main>
</body>
</html>
