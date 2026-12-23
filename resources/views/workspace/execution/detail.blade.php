@extends('workspace.layout')
@section('title','Riwayat Realisasi')
@section('content')
<a href="{{ route('workspace.execution.show',$unit->id) }}">← Monitoring kegiatan</a>
<h1>{{ $row['code'] }} — {{ $row['title'] }}</h1>
<p class="sub">{{ $unit->unit->name }} · {{ $unit->academicPeriod->label() }}</p>
<section class="card"><h2>Realisasi terkini</h2><p>{{ $row['status'] }} · {{ $row['progress'] }}% · Catatan #{{ $row['sequence_no'] }}</p>
@if($row['resume_on'])<p>Jadwal lanjut: {{ $row['resume_on'] }}</p>@endif
@if(!$row['active'])<p>Kegiatan dikeluarkan dari rencana aktif; hanya riwayat.</p>@endif
@if($blocked)<p class="alert">{{ $blocked }}</p>@endif
@if($row['pending_change'])<p class="alert">Permohonan perubahan aktual sedang diproses.</p>@endif
</section>
@if($row['editable'] && in_array($row['status'],['NOT_STARTED','IN_PROGRESS','POSTPONED'],true))
<section class="card"><h2>Tambahkan catatan</h2>
<p>Catatan tidak menimpa riwayat. Progres tidak dapat diturunkan; penundaan mempertahankan progres terakhir. Progres 100% masih IN_PROGRESS sampai bukti dan persetujuan penyelesaian tersedia.</p>
<form method="post" action="{{ route('workspace.execution.record',[$unit->id,$row['program_id']]) }}">@csrf
<input type="hidden" name="program_version_id" value="{{ $row['program_version_id'] }}"><input type="hidden" name="sequence_no" value="{{ $row['sequence_no'] }}">
<label>Tindakan<select name="action" required>
@if($row['status']==='NOT_STARTED')<option value="start">Mulai</option><option value="postpone">Tunda</option>
@elseif($row['status']==='IN_PROGRESS')<option value="update">Perbarui progres</option><option value="postpone">Tunda</option>
@elseif($row['status']==='POSTPONED')<option value="resume">Lanjutkan</option>@endif
</select></label>
<div class="grid"><div><label>Tanggal aktual (WITA)<input type="date" name="actual_date" required min="{{ $unit->academicPeriod->start_date->format('Y-m-d') }}" max="{{ $unit->academicPeriod->end_date->format('Y-m-d') }}" value="{{ old('actual_date', now(config('siprodi.display_timezone'))->format('Y-m-d')) }}"></label></div>
<div><label>Progres kumulatif (%)<input type="number" name="progress" required min="{{ $row['progress'] }}" max="100" step="0.01" value="{{ old('progress',$row['progress']) }}"></label></div></div>
@foreach(['result'=>'Catatan hasil pelaksanaan','output'=>'Luaran','obstacle'=>'Kendala','follow_up'=>'Rencana tindak lanjut','reason'=>'Alasan penundaan (wajib jika tunda)'] as $key=>$label)
<label>{{ $label }}<textarea name="{{ $key }}" rows="3" maxlength="{{ $key==='reason' ? 4000 : 12000 }}">{{ old($key) }}</textarea></label>
@endforeach
<label>Jadwal lanjut (wajib jika tunda)<input type="date" name="resume_on" value="{{ old('resume_on') }}"></label>
<button type="submit">Tambahkan catatan realisasi</button>
</form></section>
@endif
@include('workspace.execution.authorization')
<section class="card"><h2>Riwayat realisasi</h2><div class="table-wrap"><table><thead><tr><th>Urutan / tanggal aktual</th><th>Status / progres</th><th>Hasil dan luaran</th><th>Kendala / tindak lanjut</th><th>Aktor / waktu pencatatan</th></tr></thead><tbody>
@forelse($history as $log)<tr><td>#{{ $log->sequence_no }} · {{ $log->actual_date }}<p class="sub">Versi kegiatan #{{ $log->program_version_id }}</p>@if($log->authorization_request_id)<p class="sub">Otorisasi #{{ $log->authorization_request_id }}</p>@endif</td><td>{{ $log->status }} · {{ $log->progress }}%</td><td style="white-space:pre-wrap">{{ $log->result ?? '—' }}<p><strong>Luaran:</strong> {{ $log->output ?? '—' }}</p></td><td style="white-space:pre-wrap">{{ $log->obstacle ?? '—' }}<p>{{ $log->follow_up ?? '—' }}</p>@if($log->reason)<p>Alasan: {{ $log->reason }} · Jadwal lanjut {{ $log->resume_on }}</p>@endif</td><td>#{{ $log->created_by }} · Mandat #{{ $log->actor_assignment_id }}<p>{{ $log->created_at }} UTC</p></td></tr>
@empty<tr><td colspan="5">Belum ada catatan aktual.</td></tr>@endforelse
</tbody></table></div></section>
@endsection
