@extends('workspace.layout')
@section('title','Review Usulan')
@section('content')
<a href="{{ route('workspace.review.index') }}">← Review dan notifikasi</a>
<h1>Review Usulan</h1><p>{{ $snapshot['unit_name'] ?? $unit->unit->name }} · {{ $snapshot['period_label'] ?? $unit->academicPeriod->label() }} · Versi {{ $version->version_no }}</p>
<section class="card"><h2>{{ $version->status }}</h2>
    <p class="sub">Pilot lokal. Pengesahan final belum tersedia; DOCX dan PDF harus tervalidasi sebelum persetujuan.</p>
    <a class="button" href="{{ route('workspace.planning.preview',[$unit->id,$version->id]) }}">Pratinjau versi ini</a>
    @if($snapshot)<p>Snapshot terkunci · Cut-off UTC {{ $snapshot['cutoff_at'] }} @if($snapshot['late_submission']) · Pengajuan lewat tenggat (pilot) @endif</p>@endif
    @if($issues)<ul>@foreach($issues as $issue)<li>{{ $issue }}</li>@endforeach</ul>@endif
    @if($canSubmit)
        @if(!$configured)<p class="alert">Administrator perlu mengaktifkan alur pilot prodi terlebih dahulu.</p>@endif
        @if($configured && !$issues)<form method="post" action="{{ route('workspace.review.submit',[$unit->id,$version->id]) }}" onsubmit="return confirm('Ajukan dan bekukan isi versi ini?')">@csrf<input type="hidden" name="lock_version" value="{{ $version->lock_version }}"><button type="submit">Ajukan usulan</button></form>@endif
    @endif
    @if($canReview || $canDecide)
        <form method="post" action="{{ route('workspace.review.decision',[$unit->id,$version->id]) }}">@csrf<input type="hidden" name="lock_version" value="{{ $version->lock_version }}">
            <label>Tindakan<select name="action" required>
                @if($canReview && $version->status === 'SUBMITTED')<option value="start">Mulai review</option>@endif
                @if($canReview && $version->status === 'IN_REVIEW')<option value="comment">Tambah catatan</option>@endif
                @if($canReview)<option value="revise">Minta revisi</option>@endif
                @if($canDecide && $version->status === 'IN_REVIEW')<option value="reject">Tolak usulan</option>@endif
            </select></label><label>Catatan (wajib kecuali mulai review)<textarea name="note" rows="4" maxlength="4000"></textarea></label>
            <button type="submit">Simpan tindakan</button>
        </form>
    @endif
    @if($canRevise)<form method="post" action="{{ route('workspace.review.revise',[$unit->id,$version->id]) }}">@csrf<input type="hidden" name="lock_version" value="{{ $version->lock_version }}"><button type="submit">Buat draft revisi dari snapshot</button></form>@endif
    <a href="{{ route('workspace.planning.show',$unit->id) }}">Kembali ke ruang kerja usulan terbaru</a>
</section>
<section class="card"><h2>Riwayat versi</h2><ul>@foreach($history as $item)<li><a href="{{ route('workspace.review.show',[$unit->id,$item->id]) }}">Versi {{ $item->version_no }} · {{ $item->status }}</a>@if($item->id === $version->id) (dipilih) @endif</li>@endforeach</ul></section>
<section class="card"><h2>Log tindakan versi ini</h2><div class="table-wrap"><table><thead><tr><th>Waktu (UTC)</th><th>Tindakan</th><th>Status</th><th>Mandat aktor</th><th>Catatan</th></tr></thead><tbody>
@forelse($events as $event)<tr><td>{{ $event->occurred_at }}</td><td>{{ $event->event_type }}</td><td>{{ $event->from_status ?? '—' }} → {{ $event->to_status }}</td><td>#{{ $event->actor_assignment_id }}</td><td style="white-space:pre-wrap">{{ $event->note ?? '—' }}</td></tr>@empty<tr><td colspan="5">Belum ada tindakan.</td></tr>@endforelse
</tbody></table></div></section>
@endsection
