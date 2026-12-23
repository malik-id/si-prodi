@extends('workspace.layout')
@section('title', 'Periode Akademik')
@section('content')
<h1>Periode Akademik</h1>
<p class="sub">Konteks: {{ $context->role->name }} · {{ $context->unit->name }}. Beberapa semester dapat terbuka bersamaan.</p>
@if($canManage)
    <section class="card">
        <h2>Buat periode draft</h2>
        <form method="post" action="{{ route('workspace.periods.create') }}">@csrf
            @include('workspace.periods.schedule')
            <button type="submit">Simpan periode draft</button>
        </form>
    </section>
@endif
<section class="card">
    <h2>Daftar periode dalam cakupan Anda</h2>
    <div class="table-wrap"><table><thead><tr><th>Tahun / semester</th><th>Rentang akademik</th><th>Tenggat usulan (WITA)</th><th>Tenggat LPJ (WITA)</th><th>Status universitas</th><th>Aksi</th></tr></thead>
        <tbody>
            @forelse($periods as $period)
                <tr><td>{{ $period->label() }}</td>
                    <td>{{ $period->start_date->format('d/m/Y') }} – {{ $period->end_date->format('d/m/Y') }}</td>
                    <td>{{ $period->proposal_due_at?->timezone(config('siprodi.display_timezone'))->format('d/m/Y H:i') ?? 'Belum diisi' }}</td>
                    <td>{{ $period->report_due_at?->timezone(config('siprodi.display_timezone'))->format('d/m/Y H:i') ?? 'Belum diisi' }}</td>
                    <td>{{ $period->status->label() }}</td>
                    <td><a href="{{ route('workspace.periods.show', $period->id) }}">Detail</a></td></tr>
            @empty<tr><td colspan="6">Belum ada periode dalam cakupan ini.</td></tr>@endforelse
        </tbody>
    </table></div>
</section>
@endsection
