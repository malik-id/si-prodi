@extends('workspace.layout')
@section('title', 'Detail Periode')
@section('content')
<a href="{{ route('workspace.periods.index') }}">← Daftar periode</a>
<h1>{{ $record->label() }}</h1>
<p class="sub">{{ $context->role->name }} · {{ $context->unit->name }}</p>
<section class="card">
    <div class="grid">
        <div><h3>Status universitas</h3>{{ $record->status->label() }}</div>
        <div><h3>Rentang akademik</h3>{{ $record->start_date->format('d/m/Y') }} – {{ $record->end_date->format('d/m/Y') }}</div>
        <div><h3>Tenggat usulan (WITA)</h3>{{ $record->proposal_due_at?->timezone(config('siprodi.display_timezone'))->format('d/m/Y H:i') ?? 'Belum diisi' }}
            @if($record->deadlinePassed('PROPOSAL', $now))<p class="status">Tenggat terlewati</p>@endif</div>
        <div><h3>Tenggat LPJ (WITA)</h3>{{ $record->report_due_at?->timezone(config('siprodi.display_timezone'))->format('d/m/Y H:i') ?? 'Belum diisi' }}
            @if($record->deadlinePassed('LPJ', $now))<p class="status">Tenggat terlewati</p>@endif</div>
    </div>
    <p class="sub">Tenggat terlewati tidak mengubah status periode secara otomatis. Kebijakan keterlambatan pada pengajuan dokumen akan diatur dalam modul workflow.</p>
    @if($canManage && $record->status === \App\Enums\PeriodStatus::Draft)
        <details class="card"><summary>Ubah jadwal draft</summary>
            <form method="post" action="{{ route('workspace.periods.update', $record->id) }}">@csrf
                @include('workspace.periods.schedule')
                <button type="submit">Simpan jadwal</button>
            </form>
        </details>
        <form method="post" action="{{ route('workspace.periods.open', $record->id) }}" onsubmit="return confirm('Buka periode dan bekukan hierarki unit saat ini?')">@csrf
            <button type="submit">Buka periode</button>
        </form>
    @endif
</section>
<section class="card">
    <h2>Ruang kerja unit per periode</h2>
    <p class="sub">Induk menggunakan snapshot saat pembukaan awal. Tutup anak sebelum induk; buka kembali induk sebelum anak. Pemilihan periode tidak memberikan izin edit.</p>
    <div class="table-wrap"><table><thead><tr><th>Unit / induk historis</th><th>Status</th><th>Kewajiban usulan / LPJ</th><th>Aksi</th></tr></thead>
        <tbody>@forelse($units as $unitPeriod)
            <tr>
                <td>{{ $unitPeriod->unit->name }}<br><span class="sub">{{ $unitPeriod->parent_unit_period_id ? ($byId->get($unitPeriod->parent_unit_period_id)?->unit->name ?? 'Induk di luar konteks') : 'Akar' }}</span></td>
                <td>{{ $unitPeriod->status->label() }} @if($selectedId === $unitPeriod->id)<br><strong>Dipilih</strong>@endif</td>
                <td>{{ $unitPeriod->requires_proposal ? 'Wajib' : 'Tidak wajib' }} / {{ $unitPeriod->requires_report ? 'Wajib' : 'Tidak wajib' }}</td>
                <td>
                    <form method="post" action="{{ route('workspace.periods.select', [$record->id, $unitPeriod->id]) }}">@csrf<button class="secondary" type="submit">Pilih unit periode</button></form>
                    @if(in_array($unitPeriod->id, $manageable, true))
                        @if($unitPeriod->status === \App\Enums\PeriodStatus::Open)
                            <details class="card"><summary>Tutup periode unit</summary>
                                <form method="post" action="{{ route('workspace.periods.close', [$record->id, $unitPeriod->id]) }}">@csrf
                                    <label for="close-{{ $unitPeriod->id }}">Alasan penutupan (tanpa data pribadi)</label><textarea id="close-{{ $unitPeriod->id }}" name="reason" required minlength="3" maxlength="1000"></textarea>
                                    <label><input style="width:auto" type="checkbox" name="reviewed" value="1" required> Saya telah memeriksa periode pilot kosong, belum ada dokumen bisnis.</label>
                                    <button class="danger" type="submit">Tutup unit</button>
                                </form>
                            </details>
                        @elseif($unitPeriod->status === \App\Enums\PeriodStatus::Closed)
                            <details class="card"><summary>Ajukan buka kembali</summary>
                                <form method="post" action="{{ route('workspace.periods.reopen', [$record->id, $unitPeriod->id]) }}">@csrf
                                    <label for="reopen-{{ $unitPeriod->id }}">Alasan (tanpa data pribadi)</label><textarea id="reopen-{{ $unitPeriod->id }}" name="reason" required minlength="3" maxlength="1000"></textarea>
                                    <button type="submit">Ajukan permintaan</button>
                                </form>
                            </details>
                        @endif
                    @endif
                </td>
            </tr>
        @empty<tr><td colspan="4">Snapshot unit belum tersedia dalam cakupan ini.</td></tr>@endforelse</tbody>
    </table></div>
</section>
@if($canManage || $canReopen)
<section class="card">
    <h2>Riwayat permintaan pembukaan kembali</h2>
    <p class="sub">Hanya mandat dengan izin period.reopen dapat memutuskan. Persetujuan langsung dikonsumsi untuk satu unit; tidak membuka anak atau versi final.</p>
    <div class="table-wrap"><table><thead><tr><th>ID / unit</th><th>Alasan</th><th>Status / keputusan</th><th>Aksi</th></tr></thead>
        <tbody>@forelse($requests as $entry)
            <tr>
                <td>#{{ $entry->id }}<br>{{ $byId->get($entry->unit_period_id)?->unit->name ?? 'Unit #'.$entry->unit_period_id }}</td>
                <td>{{ $entry->reason }}<br><span class="sub">Pemohon ID {{ $entry->requested_by }}</span></td>
                <td>{{ $entry->status->value }}<br>{{ $entry->decision_note ?? 'Belum diputuskan' }}<br>{{ $entry->decided_at?->timezone(config('siprodi.display_timezone'))->format('d/m/Y H:i') }}</td>
                <td>@if($entry->status === \App\Enums\AuthorizationStatus::Pending && in_array($entry->unit_period_id, $reopenable, true))
                    <form method="post" action="{{ route('workspace.periods.decide', [$record->id, $entry->id]) }}">@csrf
                        <label for="decision-{{ $entry->id }}">Keputusan</label><select id="decision-{{ $entry->id }}" name="decision"><option value="approve">Setujui dan buka</option><option value="reject">Tolak</option></select>
                        <label for="note-{{ $entry->id }}">Catatan</label><textarea id="note-{{ $entry->id }}" name="note" required minlength="3" maxlength="1000"></textarea>
                        <button type="submit">Simpan keputusan</button>
                    </form>
                @else — @endif</td>
            </tr>
        @empty<tr><td colspan="4">Belum ada permintaan.</td></tr>@endforelse</tbody>
    </table></div>
    @if($requests instanceof \Illuminate\Contracts\Pagination\Paginator)<div class="pagination">{{ $requests->links() }}</div>@endif
</section>
@endif
@endsection
