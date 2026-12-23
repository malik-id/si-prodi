@extends('workspace.layout')
@section('title', 'Pratinjau Usulan')
@section('content')
<style>
@media print {header, .no-print, main > .alert {display:none!important} body{background:white;color:black} main{max-width:none;margin:0;padding:0} .card{border:0;padding:0;break-inside:auto} .table-wrap{overflow:visible} h2,h3{break-after:avoid} .program-preview{break-inside:avoid} }
</style>
<div class="no-print"><a href="{{ route('workspace.planning.show', $unit->id) }}">← Kembali ke usulan</a><button class="secondary" type="button" onclick="window.print()">Cetak pratinjau</button></div>
<section class="card">
    <p class="sub">PRATINJAU PILOT — {{ $version->status }} — BUKAN DOKUMEN RESMI</p>
    <h1>{{ $templateConfig['title'] ?? 'Usulan Program Kerja Semester' }}</h1>
    <h2>{{ $snapshot['unit_name'] ?? $unit->unit->name }}</h2><p>{{ $snapshot['period_label'] ?? $unit->academicPeriod->label() }} · Versi {{ $version->version_no }}</p>
    @if($snapshot)<p>Snapshot pengajuan · cut-off {{ \Carbon\CarbonImmutable::parse($snapshot['cutoff_at'], 'UTC')->timezone(config('siprodi.display_timezone'))->format('d/m/Y H:i:s') }} WITA @if($snapshot['late_submission']) · Terlambat (pilot) @endif</p><p>Pengaju: {{ $snapshot['submitter_name'] }}</p>@endif
    <p class="sub">Template #{{ $version->template_version_id }} · {{ $templateConfig['note'] ?? 'Template belum ditetapkan.' }}</p>
</section>
@include('workspace.planning.addendum-summary')
@foreach($templateConfig['sections'] ?? [] as $section)
    <section class="card">
        <h2>{{ $loop->iteration }}. {{ $section['label'] }}</h2>
        @if($section['key'] === 'programs')
            @forelse($programs->where('disposition','INCLUDED')->groupBy('category_name') as $category=>$items)
                <h3>{{ $category }}</h3>
                @foreach($items as $program)
                    <div class="program-preview" style="border-top:1px solid #dbe3ef;padding-top:12px;margin:16px 0">
                        <h3>{{ $program->code }} — {{ $program->title }}</h3>
                        <p class="sub">Prioritas {{ $program->priority }}</p>
                        @foreach(['background'=>'Latar belakang','objective'=>'Tujuan','planned_output'=>'Luaran','support_needed'=>'Dukungan'] as $key=>$label)
                            <p><strong>{{ $label }}:</strong> {{ $program->$key ?: 'Belum diisi' }}</p>
                        @endforeach
                        <p><strong>Jadwal:</strong></p><ul>@forelse($program->schedules as $item)<li>{{ $item->start_date }} – {{ $item->end_date }} {{ $item->description }}</li>@empty<li>Belum diisi.</li>@endforelse</ul>
                        <p><strong>Target:</strong></p><ul>@forelse($program->targets as $item)<li>{{ $item->label }}: {{ $item->target_value !== null ? $item->target_value.' '.$item->unit : $item->target_text }}</li>@empty<li>Belum diisi.</li>@endforelse</ul>
                        <p><strong>PIC:</strong></p><ul>@forelse($program->pics as $item)<li>{{ $item->user_name }} — {{ $item->responsibility }} ({{ $item->participant_unit_period_id ? 'peserta' : 'pemilik' }})</li>@empty<li>Belum diisi.</li>@endforelse</ul>
                        @if($program->participants->isNotEmpty())<p><strong>Unit peserta:</strong></p><ul>@foreach($program->participants as $item)<li>{{ $item->unit_name }} — {{ $item->planned_contribution }}</li>@endforeach</ul>@endif
                    </div>
                @endforeach
            @empty<p>Belum ada kegiatan yang disertakan.</p>@endforelse
        @else
            @if($snapshot && $section['key'] === 'academic_context')
                <p><strong>Rekap tercatat pada cut-off:</strong> {{ $snapshot['academic']['students'] }} catatan mahasiswa; {{ $snapshot['academic']['lecturers'] }} dosen unik ditugaskan. Angka tercatat bukan bukti kelengkapan populasi.</p>
                <table><thead><tr><th>Angkatan</th><th>Jalur</th><th>Status</th><th>Jumlah</th></tr></thead><tbody>@forelse($snapshot['academic']['groups'] as $group)<tr><td>{{ $group['cohort_year'] }}</td><td>{{ $group['entry_path'] }}</td><td>{{ $group['status'] }}</td><td>{{ $group['total'] }}</td></tr>@empty<tr><td colspan="4">Belum ada catatan semester.</td></tr>@endforelse</tbody></table>
            @endif
            <p style="white-space:pre-wrap">{{ ($narrative[$section['key']] ?? '') !== '' ? $narrative[$section['key']] : 'Belum diisi' }}</p>
        @endif
    </section>
@endforeach
@if($issues)<section class="card no-print"><h2>Catatan kelengkapan awal</h2><ul>@foreach($issues as $issue)<li>{{ $issue }}</li>@endforeach</ul></section>@endif
@endsection
