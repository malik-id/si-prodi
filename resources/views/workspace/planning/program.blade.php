@extends('workspace.layout')
@section('title', 'Program Kerja')
@section('content')
<a href="{{ route('workspace.planning.show', $unit->id) }}">← Kembali ke draft</a>
<h1>{{ $record ? 'Ubah program kerja' : 'Tambah program kerja' }}</h1><p class="sub">{{ $unit->unit->name }} · {{ $unit->academicPeriod->label() }} · Versi {{ $version->version_no }}</p>
<p>Isi data sesuai rencana. Jadwal, target dan PIC boleh dilengkapi kemudian, tetapi dibutuhkan sebelum pengajuan. Kosongkan seluruh kolom baris yang tidak digunakan.</p>
<form method="post" action="{{ route('workspace.planning.save', [$unit->id, $version->id, $record?->work_program_id]) }}">@csrf
    <input type="hidden" name="lock_version" value="{{ $version->lock_version }}">
    <section class="card"><h2>Identitas dan rencana</h2>
        <div class="grid">
            <div><label>Kode kegiatan<input name="code" required maxlength="60" value="{{ $record?->code ?? '' }}" @readonly($record)></label></div>
            <div><label>Kategori<select name="category_id" required>@foreach($categories as $category)<option value="{{ $category->id }}" @selected($record?->category_id === $category->id)>{{ $category->code }} · {{ $category->name }}</option>@endforeach</select></label></div>
            <div><label>Prioritas<select name="priority">@foreach(['LOW'=>'Rendah','MEDIUM'=>'Sedang','HIGH'=>'Tinggi'] as $value=>$label)<option value="{{ $value }}" @selected(($record?->priority ?? 'MEDIUM') === $value)>{{ $label }}</option>@endforeach</select></label></div>
        </div>
        <label>Nama program<input name="title" required maxlength="191" value="{{ $record?->title ?? '' }}"></label>
        @foreach(['background'=>'Latar belakang','objective'=>'Tujuan','planned_output'=>'Luaran yang direncanakan','support_needed'=>'Kebutuhan dukungan (bukan transaksi anggaran)'] as $key=>$label)
            <label>{{ $label }}<textarea name="{{ $key }}" rows="4" maxlength="12000" @required(in_array($key,['objective','planned_output'],true))>{{ $record?->$key ?? '' }}</textarea></label>
        @endforeach
    </section>
    @foreach(['schedules'=>'Jadwal kegiatan','targets'=>'Target dan indikator','participants'=>'Unit peserta dan kontribusi','pics'=>'Penanggung jawab (PIC)'] as $kind=>$heading)
        @if($kind !== 'participants' || $participants->isNotEmpty() || ($record && $record->participants->isNotEmpty()))
        <section class="card" data-repeat-group><h2>{{ $heading }}</h2>
            @if($kind === 'targets')<p class="sub">Isi target numerik dan satuan, atau target naratif saja. Nilai nol diperbolehkan.</p>@endif
            @if($kind === 'pics')<p class="sub">Minimal satu PIC utama unit pemilik diperlukan saat pengajuan. PIC peserta harus berada pada prodi yang dipilih di bagian peserta.</p>@endif
            @if($kind === 'participants')<p class="sub">Kegiatan bersama tetap dimiliki satu fakultas; pilih prodi anak dan uraikan kontribusi masing-masing.</p>@endif
            @php($entries = $record?->$kind ?? collect())
            @php($count = min(20, max(2, $entries->count()+1)))
            <div data-repeat-list>
                @for($i=0;$i<$count;$i++)
                    @include('workspace.planning.program-row',['kind'=>$kind,'i'=>$i,'entry'=>$entries->get($i)])
                @endfor
            </div>
            <template data-repeat-template>@include('workspace.planning.program-row',['kind'=>$kind,'i'=>'__INDEX__','entry'=>null])</template>
            <button class="secondary" type="button" data-add-row>Tambah baris (maks. 20)</button>
        </section>
        @endif
    @endforeach
    <button type="submit">Simpan program kerja</button>
</form>
<script>
document.querySelectorAll('[data-repeat-group]').forEach(group => {
    const list = group.querySelector('[data-repeat-list]');
    const template = group.querySelector('[data-repeat-template]');
    group.querySelector('[data-add-row]').addEventListener('click', () => {
        const n = list.children.length;
        if (n < 20) list.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(n)));
    });
    group.addEventListener('click', event => {
        if (event.target.closest('[data-clear-row]')) {
            event.target.closest('[data-repeat-row]').querySelectorAll('input,select,textarea').forEach(input => input.value = '');
        }
    });
});
</script>
@endsection
