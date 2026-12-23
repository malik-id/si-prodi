@extends('workspace.layout')
@section('title', 'Draft Usulan')
@section('content')
<a href="{{ route('workspace.planning.index') }}">← Daftar ruang kerja</a>
<h1>{{ $unit->unit->name }}</h1><p class="sub">{{ $unit->academicPeriod->label() }} · {{ $unit->status->label() }}</p>
@if(!$version)
    <section class="card"><h2>Usulan belum tersedia</h2>
        @if(!$templateReady || $categories->count() !== 11)<p class="alert">Administrator universitas harus menyiapkan katalog kategori dan template pilot.</p>@endif
        @if($editable && $templateReady && $categories->count() === 11)
            <form method="post" action="{{ route('workspace.planning.create', $unit->id) }}">@csrf<button type="submit">Buat draft usulan</button></form>
        @endif
    </section>
@else
    <section class="card">
        <div class="grid"><div><h3>Dokumen</h3>#{{ $document->id }} · Versi {{ $version->version_no }} ({{ $version->version_kind }})</div><div><h3>Status versi</h3>{{ $version->status }}</div><div><h3>Kegiatan disertakan</h3>{{ $programs->where('disposition','INCLUDED')->count() }}</div><div><h3>Tenggat usulan (WITA)</h3>{{ $unit->academicPeriod->proposal_due_at?->timezone(config('siprodi.display_timezone'))->format('d/m/Y H:i') ?? 'Belum ditetapkan' }}</div></div>
        <p class="sub">Pengajuan, review, dan pengesahan internal pilot tersedia; versi final terkunci. Pengesahan wajib melalui pemeriksaan artefak Word dan PDF.</p>
        <a class="button" href="{{ route('workspace.planning.preview', $unit->id) }}">Pratinjau dokumen</a>
        <a class="button" href="{{ route('workspace.review.show', [$unit->id, $version->id]) }}">Pengajuan dan riwayat review</a>
        @if($document->active_version_id)<p><a href="{{ route('workspace.review.show',[$unit->id,$document->active_version_id]) }}">Rencana aktif yang disahkan / permohonan addendum</a> · <a href="{{ route('workspace.review.show',[$unit->id,$document->baseline_version_id]) }}">Baseline awal</a></p>@endif
        @if($issues)<div class="alert"><strong>Catatan kelengkapan awal</strong><ul>@foreach($issues as $issue)<li>{{ $issue }}</li>@endforeach</ul></div>@elseif($version->status === 'DRAFT')<p class="sub">Pemeriksaan isi dasar terpenuhi; bukan izin pengajuan atau persetujuan.</p>@else<p class="sub">Isi versi terkunci; pratinjau memakai snapshot pengajuan.</p>@endif
    </section>
    @include('workspace.planning.addendum-summary')
    <section class="card"><h2>Narasi usulan</h2>
        @if($editable)
            <form method="post" action="{{ route('workspace.planning.narrative', [$unit->id, $version->id]) }}">@csrf
                <input type="hidden" name="lock_version" value="{{ $version->lock_version }}">
                @foreach(['background'=>'Latar belakang','objectives'=>'Tujuan','academic_context'=>'Kondisi akademik (berdasarkan data terverifikasi)','support'=>'Kebutuhan dukungan','closing'=>'Penutup'] as $key => $label)
                    <label for="narrative-{{ $key }}">{{ $label }}</label><textarea id="narrative-{{ $key }}" name="{{ $key }}" rows="4" maxlength="12000">{{ $narrative[$key] ?? '' }}</textarea>
                @endforeach
                <button type="submit">Simpan narasi</button>
            </form>
        @else
            @foreach(['background'=>'Latar belakang','objectives'=>'Tujuan','academic_context'=>'Kondisi akademik','support'=>'Kebutuhan dukungan','closing'=>'Penutup'] as $key=>$label)
                <h3>{{ $label }}</h3><p style="white-space:pre-wrap">{{ ($narrative[$key] ?? '') !== '' ? $narrative[$key] : 'Belum diisi' }}</p>
            @endforeach
        @endif
    </section>
    <section class="card"><h2>Daftar kegiatan</h2>
        @if($editable)<a class="button" href="{{ route('workspace.planning.program', $unit->id) }}">Tambah program kerja</a>@endif
        <div class="table-wrap"><table><thead><tr><th>Kode / bidang</th><th>Program kerja</th><th>Prioritas</th><th>Jadwal / target / PIC / peserta</th><th>Disposisi</th><th>Aksi</th></tr></thead><tbody>
            @forelse($programs as $program)
                <tr><td>{{ $program->code }}<br><span class="sub">{{ $program->category_code }} · {{ $program->category_name }}</span></td><td>{{ $program->title }}</td><td>{{ $program->priority }}</td><td>{{ $program->schedules->count() }} / {{ $program->targets->count() }} / {{ $program->pics->count() }} / {{ $program->participants->count() }}</td><td>{{ $program->disposition }}@if($program->removal_reason ?? null)<p class="sub">{{ $program->removal_reason }}</p>@endif</td>
                    <td>@if($editable)<a href="{{ route('workspace.planning.program', [$unit->id, $program->work_program_id]) }}">{{ $program->disposition === 'REMOVED' ? 'Pulihkan / ubah' : 'Ubah' }}</a>
                        @if($program->disposition === 'INCLUDED')
                            <form method="post" action="{{ route('workspace.planning.remove', [$unit->id, $version->id, $program->work_program_id]) }}" onsubmit="return confirm('Keluarkan kegiatan dari draft?')">@csrf
                                <input type="hidden" name="lock_version" value="{{ $version->lock_version }}">@if($version->version_kind === 'ADDENDUM')<label>Alasan pengeluaran<textarea name="removal_reason" rows="2" minlength="3" maxlength="4000" required></textarea></label>@endif<button class="danger" type="submit">Keluarkan</button>
                            </form>
                        @endif
                    @else — @endif</td>
                </tr>
            @empty<tr><td colspan="6">Belum ada kegiatan.</td></tr>@endforelse
        </tbody></table></div>
    </section>
@endif
<section class="card"><h2>Katalog kategori yang berlaku</h2><p class="sub">Diturunkan dari institusi; tidak dapat diubah oleh unit pada pilot.</p>
    <ol>@foreach($categories as $category)<li>{{ $category->code }} — {{ $category->name }}</li>@endforeach</ol>
</section>
@endsection
