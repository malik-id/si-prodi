@extends('workspace.layout')
@section('title','Review Usulan')
@section('content')
<a href="{{ route('workspace.review.index') }}">← Review dan notifikasi</a>
<h1>Review Usulan</h1><p>{{ $snapshot['unit_name'] ?? $unit->unit->name }} · {{ $snapshot['period_label'] ?? $unit->academicPeriod->label() }} · Versi {{ $version->version_no }}</p>
<section class="card"><h2>{{ $version->status }} · {{ $version->version_kind }}</h2>
    <p class="sub">Pilot lokal. Pengesahan internal prodi memerlukan dua berkas tervalidasi dan pemeriksaan Dekan; bukan tanda tangan elektronik resmi.</p>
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
@include('workspace.planning.addendum-summary')
@if($sourceActive || $requests->isNotEmpty())
<section class="card"><h2>Permohonan dan otorisasi addendum</h2>
    <p>Otorisasi hanya membuka draft pengganti; rencana aktif tidak berubah sampai pengesahan final.</p>
    @if($canRequestAddendum)
        <form method="post" action="{{ route('workspace.review.addendum.request',[$unit->id,$version->id]) }}">@csrf
            <input type="hidden" name="lock_version" value="{{ $version->lock_version }}">
            <label>Alasan permohonan<textarea name="reason" rows="4" required minlength="3" maxlength="4000"></textarea></label><button type="submit">Ajukan permohonan addendum</button>
        </form>
    @endif
    @if($requests->isNotEmpty())
        <div class="table-wrap"><table><thead><tr><th>Permohonan</th><th>Alasan</th><th>Status</th><th>Catatan keputusan</th></tr></thead><tbody>
        @foreach($requests as $item)<tr><td>#{{ $item->id }}<br>{{ $item->created_at }} UTC<br>Pemohon #{{ $item->requested_by }}</td><td style="white-space:pre-wrap">{{ $item->reason }}</td><td>{{ $item->status }}</td><td style="white-space:pre-wrap">{{ $item->decision_note ?? '—' }}@if($item->decided_assignment_id)<br>Mandat #{{ $item->decided_assignment_id }} · {{ $item->decided_at }} UTC @endif</td></tr>@endforeach
        </tbody></table></div>
    @endif
    @if($canDecideAddendum)
        <form method="post" action="{{ route('workspace.review.addendum.decide',[$unit->id,$version->id,$pending->id]) }}">@csrf
            <input type="hidden" name="lock_version" value="{{ $version->lock_version }}">
            <label>Keputusan<select name="decision" required><option value="authorize">Otorisasi pembuatan draft addendum</option><option value="reject">Tolak permohonan</option></select></label>
            <label>Catatan keputusan<textarea name="note" rows="3" required minlength="3" maxlength="4000"></textarea></label><button type="submit">Simpan keputusan otorisasi</button>
        </form>
    @endif
</section>
@endif
@if($artifactStatus)
<section class="card"><h2>Word dan PDF dari snapshot</h2>
    <p class="sub">Kandidat final baru menjadi arsip sah internal setelah versi APPROVED. Berkas tidak memuat klaim tanda tangan atau persetujuan sebelum keputusan tercatat.</p>
    @if($artifactStatus['rows']->isNotEmpty())
    <div class="table-wrap"><table><thead><tr><th>Format</th><th>Status</th><th>Percobaan</th><th>Hash SHA-256</th></tr></thead><tbody>
    @foreach($artifactStatus['rows'] as $artifact)<tr><td>{{ $artifact->format }}</td><td>{{ $artifact->status }}</td><td>{{ $artifact->attempts }}</td><td style="overflow-wrap:anywhere">{{ $artifact->sha256 ?? '—' }}</td></tr>@endforeach
    </tbody></table></div>
    @endif
    @if($artifactStatus['error'])<p class="alert">{{ $artifactStatus['error'] }}</p>@endif
    @if($artifactStatus['token'])
        <div class="inline"><a class="button" href="{{ route('workspace.review.download',[$unit->id,$version->id,'docx']) }}">Unduh Word</a><a class="button" href="{{ route('workspace.review.download',[$unit->id,$version->id,'pdf']) }}">Unduh PDF</a></div>
        @if($canDecide && $version->status === 'IN_REVIEW')
            <form method="post" action="{{ route('workspace.review.decision',[$unit->id,$version->id]) }}" onsubmit="return confirm('Sahkan versi ini sebagai rencana aktif program kerja pilot?')">@csrf
                <input type="hidden" name="lock_version" value="{{ $version->lock_version }}">
                <input type="hidden" name="action" value="approve">
                <input type="hidden" name="artifact_token" value="{{ $artifactStatus['token'] }}">
                <label><input type="checkbox" name="qa_reviewed" value="1" style="width:auto" required> Saya telah memeriksa seluruh halaman PDF dan Word ini, termasuk isi, tabel, daftar isi dan penomoran, dan menyatakan layak.</label>
                <label>Catatan pengesahan<textarea name="note" rows="3" required minlength="3" maxlength="4000"></textarea></label>
                <button type="submit">{{ $version->version_kind === 'ADDENDUM' ? 'Sahkan addendum sebagai versi aktif' : 'Sahkan usulan sebagai baseline pilot' }}</button>
            </form>
        @endif
    @elseif($canDecide && $version->status === 'IN_REVIEW' && !$artifactStatus['error'])
        <form method="post" action="{{ route('workspace.review.prepare',[$unit->id,$version->id]) }}">@csrf<input type="hidden" name="lock_version" value="{{ $version->lock_version }}"><button type="submit">Siapkan Word dan PDF / ulangi render</button></form>
        <p class="sub">Render sinkron lokal; jika percobaan terputus, status RUNNING dapat diulang setelah 5 menit. Maksimum 50 halaman.</p>
    @endif
    @if(in_array($version->status,['APPROVED','SUPERSEDED'],true))<p class="alert ok">Versi disahkan pada {{ $version->approved_at }} UTC. Baseline: #{{ $document->baseline_version_id }} · Aktif: #{{ $document->active_version_id }}.</p>@endif
</section>
@endif
<section class="card"><h2>Riwayat versi</h2><ul>@foreach($history as $item)<li><a href="{{ route('workspace.review.show',[$unit->id,$item->id]) }}">Versi {{ $item->version_no }} · {{ $item->status }}</a>@if($item->id === $version->id) (dipilih) @endif</li>@endforeach</ul></section>
<section class="card"><h2>Log tindakan versi ini</h2><div class="table-wrap"><table><thead><tr><th>Waktu (UTC)</th><th>Tindakan</th><th>Status</th><th>Mandat aktor</th><th>Catatan</th></tr></thead><tbody>
@forelse($events as $event)<tr><td>{{ $event->occurred_at }}</td><td>{{ $event->event_type }}</td><td>{{ $event->from_status ?? '—' }} → {{ $event->to_status }}</td><td>#{{ $event->actor_assignment_id }}</td><td style="white-space:pre-wrap">{{ $event->note ?? '—' }}</td></tr>@empty<tr><td colspan="5">Belum ada tindakan.</td></tr>@endforelse
</tbody></table></div></section>
@endsection
