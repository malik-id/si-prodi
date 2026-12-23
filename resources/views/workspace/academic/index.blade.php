@extends('workspace.layout')
@section('title', 'Data Akademik')
@section('content')
<h1>Data Akademik</h1>
<p class="sub">Konteks: {{ $context->role->name }} · {{ $context->unit->name }}</p>
<section class="card">
    <h2>Unit dan semester yang dapat diakses</h2>
    <div class="table-wrap"><table><thead><tr><th>Periode</th><th>Unit</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
        @forelse($items as $item)
            <tr><td>{{ $item['period']->label() }}</td><td>{{ $item['unit']->unit->name }}</td><td>{{ $item['unit']->status->label() }}</td><td><a href="{{ route('workspace.academic.show', $item['unit']->id) }}">Buka data akademik</a></td></tr>
        @empty<tr><td colspan="4">Belum ada unit periode dengan izin akademik. Pilih konteks yang sah.</td></tr>@endforelse
    </tbody></table></div>
</section>
@endsection
