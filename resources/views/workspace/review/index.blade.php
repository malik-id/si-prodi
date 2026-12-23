@extends('workspace.layout')
@section('title','Review dan Notifikasi')
@section('content')
<h1>Review &amp; Notifikasi Usulan</h1><p class="sub">{{ $context->role->name }} · {{ $context->unit->name }}</p>
@if($configuration->isNotEmpty())
<section class="card"><h2>Konfigurasi alur pilot prodi</h2><p>Alur satu tahap: Kaprodi mengajukan, Dekan fakultas induk mereview; wajib aktor berbeda. Konfigurasi ini bukan pengesahan kebijakan institusi. Usulan fakultas belum dapat diajukan.</p>
    <div class="table-wrap"><table><thead><tr><th>Program studi</th><th>Semester</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
    @foreach($configuration as $entry)<tr><td>{{ $entry['unit']->unit->name }}</td><td>{{ $entry['unit']->academicPeriod->label() }}</td><td>{{ $entry['configured'] ? 'Pilot dikonfigurasi' : 'Belum' }}</td><td>
        @unless($entry['configured'])<form method="post" action="{{ route('workspace.review.configure', [$entry['root']->id,$entry['unit']->id]) }}">@csrf<label><input style="width:auto" type="checkbox" name="pilot" value="1" required> Aktifkan untuk simulasi lokal</label><button type="submit">Aktifkan alur</button></form>@endunless
    </td></tr>@endforeach
    </tbody></table></div>
</section>
@endif
<section class="card"><h2>Pengajuan dan riwayat keputusan dalam cakupan</h2><div class="table-wrap"><table><thead><tr><th>Unit</th><th>Semester</th><th>Versi</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@forelse($items as $entry)<tr><td>{{ $byUnit->get($entry->unit_period_id)->unit->name }}</td><td>{{ $byUnit->get($entry->unit_period_id)->academicPeriod->label() }}</td><td>{{ $entry->version_no }}</td><td>{{ $entry->status }}</td><td><a href="{{ route('workspace.review.show',[$entry->unit_period_id,$entry->id]) }}">Buka review</a></td></tr>
@empty<tr><td colspan="5">Belum ada pengajuan.</td></tr>@endforelse</tbody></table></div>{{ $items->links() }}</section>
<section class="card"><h2>Notifikasi internal</h2><p class="sub">Hanya notifikasi penerima dan cakupan penugasan aktif.</p><div class="table-wrap"><table><thead><tr><th>Kejadian</th><th>Unit</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@forelse($notifications as $item)<tr><td>{{ $item->type }}</td><td>{{ $byUnit->get($item->unit_period_id)->unit->name }}</td><td>{{ $item->read_at ? 'Dibaca' : 'Baru' }}</td><td><form method="post" action="{{ route('workspace.review.notification',$item->id) }}">@csrf<button type="submit">Buka</button></form></td></tr>
@empty<tr><td colspan="4">Belum ada notifikasi dalam cakupan.</td></tr>@endforelse</tbody></table></div>{{ $notifications->links() }}</section>
@endsection
