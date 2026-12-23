@if($addendum)
<section class="card">
    <h2>Ringkasan perubahan addendum</h2>
    <p>Otorisasi #{{ $addendum['request_id'] }} · Sumber versi {{ $addendum['source_version_no'] }} · Baseline versi {{ $addendum['baseline_version_no'] }}</p>
    <p style="white-space:pre-wrap"><strong>Alasan permohonan:</strong> {{ $addendum['reason'] }}</p>
    <p style="white-space:pre-wrap"><strong>Catatan otorisasi:</strong> {{ $addendum['decision_note'] }}</p>
    <div class="grid"><div><h3>Baseline awal</h3>{{ $addendum['baseline_count'] }}</div><div><h3>Rencana sumber</h3>{{ $addendum['source_count'] }}</div><div><h3>Usulan pengganti</h3>{{ $addendum['proposed_count'] }}</div></div>
    <p>Narasi: {{ $addendum['narrative_changed'] ? 'Berubah' : 'Tetap' }}. Perbandingan kegiatan berdasarkan ID stabil; jumlah bukan capaian realisasi.</p>
    <div class="table-wrap"><table><thead><tr><th>Kode / program</th><th>Perubahan</th><th>Termasuk baseline</th><th>Alasan pengeluaran</th></tr></thead><tbody>
    @forelse($addendum['changes'] as $change)<tr><td>{{ $change['code'] }} — {{ $change['title'] }}</td><td>{{ ['ADDED'=>'Tambahan','MODIFIED'=>'Diubah','REMOVED'=>'Dikeluarkan','RESTORED'=>'Dipulihkan'][$change['type']] }}</td><td>{{ $change['in_baseline'] ? 'Ya' : 'Tidak' }}</td><td style="white-space:pre-wrap">{{ $change['removal_reason'] ?? '—' }}</td></tr>
    @empty<tr><td colspan="4">Tidak ada perubahan kegiatan.</td></tr>@endforelse
    </tbody></table></div>
    <p class="sub">Kegiatan yang dikeluarkan dari rencana aktif tidak mengurangi denominator baseline awal; pembatalan realisasi adalah proses terpisah pada M3.</p>
</section>
@endif
