<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('title', 'Ruang Kerja') | SI-PRODI</title>
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f5f7fb;color:#172b49;font:15px/1.55 system-ui,sans-serif}
        header{background:#17365d;color:#fff;padding:18px 5%;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap}
        header small{color:#cdddf2}header a{color:#fff}main{max-width:1200px;margin:28px auto;padding:0 20px 40px}
        h1{font-size:clamp(24px,3vw,32px);margin:0 0 8px}h2{font-size:20px;margin:0 0 14px}h3{font-size:16px;margin:10px 0}
        p{margin:8px 0 14px}.sub{color:#5a6b80;font-size:13px}.card{background:white;border:1px solid #dbe3ef;border-radius:12px;padding:20px;margin:16px 0}
        .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(250px,100%),1fr));gap:16px}
        label{display:block;font-weight:600;margin-top:12px}input,select,textarea{width:100%;padding:10px;border:1px solid #9caec2;border-radius:6px;font:inherit;background:white;color:#172b49}
        button,.button{border:0;border-radius:6px;background:#17365d;color:white;padding:10px 14px;font:inherit;font-weight:600;cursor:pointer;display:inline-block;text-decoration:none;margin-top:12px}
        button.secondary{background:#e5edf8;color:#17365d}.danger{background:#b91c1c}a{color:#174f9b}a:focus-visible,button:focus-visible,input:focus-visible,select:focus-visible,textarea:focus-visible{outline:3px solid #2563eb;outline-offset:2px}
        table{width:100%;border-collapse:collapse;text-align:left}th,td{padding:10px;border-bottom:1px solid #e2e8f0;vertical-align:top}th{background:#edf2f8;font-size:13px}.table-wrap{overflow:auto}.inline{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.inline button{margin-top:0;font-size:13px}
        .alert{border-left:4px solid #b45309;background:#fff7ed;padding:12px 16px;border-radius:6px;margin:12px 0}.ok{border-left-color:#15803d;background:#f0fdf4}.error{border-left-color:#b91c1c;background:#fef2f2}
        .muted{color:#64748b}.status{font-size:12px;font-weight:700}.scroll{overflow:auto}.pagination{margin-top:12px}.pagination svg{width:18px;height:18px}details summary{cursor:pointer;font-weight:650}
    </style>
</head>
<body>
<header>
    <div><strong>SI-PRODI</strong><br><small>Universitas Mega Buana Palopo</small></div>
    <div class="inline"><span>{{ auth()->user()->name }}</span><a href="{{ route('workspace.index') }}">Ruang kerja</a><a href="{{ route('workspace.periods.index') }}">Periode akademik</a><a href="{{ route('workspace.academic.index') }}">Data akademik</a><a href="{{ route('workspace.planning.index') }}">Usulan program kerja</a><a href="{{ route('workspace.review.index') }}">Review &amp; notifikasi</a><a href="{{ route('workspace.execution.index') }}">Realisasi program kerja</a><a href="{{ route('filament.admin.pages.dashboard') }}">Panel Filament</a>
        <form method="post" action="{{ route('filament.admin.auth.logout') }}">@csrf<button class="secondary" type="submit">Keluar</button></form>
    </div>
</header>
<main>
    <div class="alert">M3a.2 · Lingkungan pengembangan. Akses produksi dan data institusi aktual belum diaktifkan.</div>
    @if(session('status'))<div class="alert ok" role="status">{{ session('status') }}</div>@endif
    @if($errors->any())
        <div class="alert error" role="alert"><strong>Perubahan tidak disimpan.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    @yield('content')
</main>
</body>
</html>
