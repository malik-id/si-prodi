@extends('workspace.layout')
@section('title', 'Preview Impor')
@section('content')
<a href="{{ route('workspace.academic.show', $unit->id) }}">← Kembali ke data akademik</a>
<h1>Batch impor #{{ $record->id }}</h1><p>{{ $unit->unit->name }} · {{ $unit->academicPeriod->label() }}</p>
<section class="card"><h2>{{ $record->status }} · {{ $record->dataset }}</h2>
    <div class="grid">@foreach($record->summary ?? [] as $key => $count)<div><strong>{{ $count }}</strong><p>{{ $key }}</p></div>@endforeach</div>
    <p>Preview tidak mengubah master atau catatan semester. Baris identik yang sudah tercatat dilewati. Jika ada baris invalid, perbaiki file asal lalu buat preview baru.</p>
    @if($record->status === 'VALIDATED' && !$expired)
        <form method="post" action="{{ route('workspace.academic.commit', [$unit->id, $record->id]) }}" onsubmit="return confirm('Commit seluruh data yang sudah divalidasi?')">@csrf<button type="submit">Commit impor</button></form>
    @endif
    @if(in_array($record->status, ['PREVIEW', 'VALIDATED'], true))
        @if($expired)<p>Preview kedaluwarsa; buat preview baru.</p>@endif
        <form method="post" action="{{ route('workspace.academic.discard', [$unit->id, $record->id]) }}" onsubmit="return confirm('Hapus payload sementara batch ini?')">@csrf<button class="secondary" type="submit">Batalkan dan bersihkan</button></form>
    @endif
</section>
<section class="card"><h2>Validasi per baris</h2><div class="table-wrap"><table><thead><tr><th>Baris data</th><th>Status</th><th>Pesan validasi</th></tr></thead><tbody>@foreach($rows as $row)<tr><td>{{ $row->row_no }}</td><td>{{ $row->status }}</td><td>@foreach($row->errors ?? [] as $messages) @foreach($messages as $message)<div>{{ $message }}</div>@endforeach @endforeach</td></tr>@endforeach</tbody></table></div><div class="pagination">{{ $rows->links() }}</div></section>
@endsection
