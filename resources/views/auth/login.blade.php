<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Masuk — SI-PRODI</title>
<style>
    * { box-sizing: border-box; }
    body { margin:0; font-family: system-ui, sans-serif; background:#f5f7fb; color:#1f2937; }
    main { min-height:100vh; display:grid; place-items:center; padding:24px; }
    section { background:white; width:min(100%,420px); border:1px solid #dbe3ef; border-radius:12px; padding:32px; }
    h1 { color:#17365d; font-size:26px; margin:8px 0; }
    p { color:#475569; line-height:1.5; }
    label { display:block; margin-top:18px; font-weight:600; }
    input { width:100%; border:1px solid #94a3b8; border-radius:6px; padding:12px; margin-top:6px; font:inherit; }
    button { margin:20px 0 14px; width:100%; background:#17365d; border:0; border-radius:6px; padding:12px; color:white; font:inherit; cursor:pointer; }
    a { color:#17365d; } input:focus-visible, button:focus-visible, a:focus-visible { outline:3px solid #2563eb; outline-offset:2px; }
    .error { color:#991b1b; background:#fef2f2; padding:12px; border-radius:6px; }
    small { color:#475569; }
</style>
</head>
<body><main><section aria-labelledby="heading">
<small>SI-PRODI · Lingkungan pengembangan</small>
<h1 id="heading">Masuk ke ruang kerja</h1>
<p>Gunakan akun dengan penugasan aktif. Akses produksi belum diaktifkan.</p>
@if($errors->any())<div role="alert" class="error">@foreach($errors->all() as $message)<p>{{ $message }}</p>@endforeach</div>@endif
<form method="post" action="{{ route('auth.authenticate') }}">
@csrf
<label for="email">Email</label>
<input id="email" name="email" type="email" autocomplete="username" value="{{ old('email') }}" maxlength="191" required>
<label for="password">Kata sandi</label>
<input id="password" name="password" type="password" autocomplete="current-password" maxlength="72" required>
<button type="submit">Masuk</button>
</form>
<a href="{{ route('home') }}">Kembali ke halaman awal</a>
</section></main></body>
</html>
