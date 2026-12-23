@extends('workspace.layout')
@section('title','Realisasi Program Kerja')
@section('content')
<h1>Realisasi dan Monitoring Program Kerja</h1>
<p>Pilih ruang kerja semester sesuai mandat aktif. PIC hanya memperoleh akses ke kegiatan yang ditugaskan pada rencana yang disahkan.</p>
<section class="card"><h2>Ruang kerja realisasi</h2><div class="table-wrap"><table><thead><tr><th>Unit</th><th>Semester</th><th>Status periode</th><th>Aksi</th></tr></thead><tbody>
@forelse($units as $unit)<tr><td>{{ $unit->unit->name }}</td><td>{{ $unit->academicPeriod->label() }}</td><td>{{ $unit->status->label() }}</td><td><a href="{{ route('workspace.execution.show',$unit->id) }}">Buka monitoring</a></td></tr>
@empty<tr><td colspan="4">Belum ada ruang kerja dalam cakupan.</td></tr>@endforelse
</tbody></table></div></section>
@endsection
