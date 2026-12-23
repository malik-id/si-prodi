@extends('workspace.layout')
@section('title','Monitoring Kegiatan')
@section('content')
<a href="{{ route('workspace.execution.index') }}">← Ruang kerja realisasi</a>
<h1>{{ $unit->unit->name }}</h1><p class="sub">{{ $unit->academicPeriod->label() }} @if($active) · Rencana aktif versi {{ $active->version_no }} @endif</p>
@if($blocked)<p class="alert">{{ $blocked }}</p>@endif
@if($summary)
<section class="card"><h2>Rekap rencana dan realisasi</h2><div class="grid">
@foreach(['baseline'=>'Baseline awal','active'=>'Rencana aktif','added'=>'Tambahan aktif','removed'=>'Baseline dikeluarkan','completed_baseline'=>'Baseline selesai'] as $key=>$label)
<div><h3>{{ $label }}</h3>{{ $summary[$key] }}</div>
@endforeach
<div><h3>TKP baseline</h3>{{ $summary['baseline_completion'] === null ? 'N/A' : number_format($summary['baseline_completion'],2,',','.').'%' }}</div></div>
<p class="sub">TKP = baseline berstatus COMPLETED / seluruh baseline awal × 100%. Kegiatan tambahan dan yang dikeluarkan ditampilkan terpisah. M3a belum mengaktifkan penyelesaian berbukti; progres 100% tidak otomatis selesai.</p>
<p>Rencana aktif: {{ $summary['status_counts']['NOT_STARTED'] ?? 0 }} belum mulai · {{ $summary['status_counts']['IN_PROGRESS'] ?? 0 }} berjalan · {{ $summary['status_counts']['POSTPONED'] ?? 0 }} ditunda · {{ $summary['status_counts']['CANCELLED'] ?? 0 }} dibatalkan.</p>
</section>
@endif
<section class="card"><h2>Daftar kegiatan</h2><div class="table-wrap"><table><thead><tr><th>Kode / program</th><th>Rencana</th><th>Status</th><th>Progres</th><th>Catatan terakhir</th><th>Aksi</th></tr></thead><tbody>
@forelse($rows as $row)
<tr><td>{{ $row['code'] }} — {{ $row['title'] }}<p class="sub">{{ $row['category'] }}</p></td><td>{{ $row['baseline'] ? 'Baseline' : 'Tambahan' }} · {{ $row['active'] ? 'Aktif' : 'Dikeluarkan' }}</td><td>{{ $row['status'] }} @if($row['pending_change'])<p class="sub">Menunggu otorisasi</p>@endif</td><td>{{ $row['progress'] }}% @if($row['status']==='IN_PROGRESS' && (float)$row['progress']===100.0)<p class="sub">Menunggu validasi hasil/bukti</p>@endif</td><td>{{ $row['actual_date'] ?? '—' }}</td><td><a href="{{ route('workspace.execution.detail',[$unit->id,$row['program_id']]) }}">{{ $row['editable'] ? 'Catat / riwayat' : 'Lihat riwayat' }}</a></td></tr>
@empty<tr><td colspan="6">Tidak ada kegiatan yang dapat ditampilkan.</td></tr>@endforelse
</tbody></table></div></section>
@endsection
