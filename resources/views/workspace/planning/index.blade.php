@extends('workspace.layout')
@section('title', 'Usulan Program Kerja')
@section('content')
<h1>Usulan Program Kerja</h1>
<p class="sub">{{ $context->role->name }} · {{ $context->unit->name }}</p>
@if($roots->isNotEmpty())
    <section class="card"><h2>Katalog institusi</h2><p>Inisialisasi satu kali per universitas: 11 kategori B01–B11 dan template pratinjau pilot versi 1. Tidak menimpa versi yang sudah ada.</p>
        @foreach($roots as $root)
            <form method="post" action="{{ route('workspace.planning.catalog', $root->id) }}">@csrf
                <button type="submit">Siapkan katalog · {{ $root->academicPeriod->label() }}</button>
            </form>
        @endforeach
    </section>
@endif
<section class="card"><h2>Pilih ruang kerja usulan</h2>
    <div class="table-wrap"><table><thead><tr><th>Unit</th><th>Semester</th><th>Status periode</th><th>Aksi</th></tr></thead><tbody>
        @forelse($items as $unit)
            <tr><td>{{ $unit->unit->name }}</td><td>{{ $unit->academicPeriod->label() }}</td><td>{{ $unit->status->label() }}</td><td><a href="{{ route('workspace.planning.show', $unit->id) }}">Buka usulan</a></td></tr>
        @empty<tr><td colspan="4">Tidak ada ruang kerja usulan dalam cakupan penugasan ini.</td></tr>@endforelse
    </tbody></table></div>
</section>
@endsection
