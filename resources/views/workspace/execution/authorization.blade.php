@if($actions || $requests->isNotEmpty())
<section class="card"><h2>Otorisasi perubahan realisasi</h2>
<p>Permohonan Kaprodi tidak langsung mengubah aktual. Dekan memeriksa dan memutuskan; persetujuan menambahkan satu catatan baru. Selama PENDING, kegiatan ini tidak menerima catatan aktual baru.</p>
@foreach($actions as $action)
<details style="margin:12px 0"><summary>{{ ['CANCEL'=>'Ajukan pembatalan','REACTIVATE'=>'Ajukan pengaktifan kembali','CORRECT'=>'Ajukan koreksi catatan terkini'][$action] }}</summary>
<form method="post" action="{{ route('workspace.execution.change.request',[$unit->id,$row['program_id']]) }}">@csrf
<input type="hidden" name="program_version_id" value="{{ $row['program_version_id'] }}"><input type="hidden" name="sequence_no" value="{{ $row['sequence_no'] }}"><input type="hidden" name="change_action" value="{{ $action }}">
<label>Alasan perubahan<textarea name="change_reason" rows="3" required minlength="3" maxlength="4000">{{ old('change_reason') }}</textarea></label>
@if($action === 'CORRECT')
<p class="sub">Tanggal dan status terakhir tetap. Isi nilai aktual terkoreksi; progres dapat diturunkan dengan otorisasi ini.</p>
<label>Progres koreksi (%)<input type="number" name="progress" required min="0" max="100" step="0.01" value="{{ $row['progress'] }}"></label>
@foreach(['result'=>'Hasil','output'=>'Luaran','obstacle'=>'Kendala','follow_up'=>'Tindak lanjut'] as $key=>$label)
<label>{{ $label }}<textarea name="{{ $key }}" rows="3" maxlength="12000">{{ $history->first()?->$key ?? '' }}</textarea></label>
@endforeach
@else
<p class="sub">{{ $action === 'CANCEL' ? 'Progres dan hasil terakhir dipertahankan. Kegiatan tetap dihitung pada baseline awal.' : 'Status kembali NOT_STARTED, progres siklus baru menjadi 0%; seluruh riwayat lama dipertahankan.' }}</p>
<label>Tanggal perubahan (WITA)<input type="date" name="actual_date" required min="{{ $row['actual_date'] ?? $unit->academicPeriod->start_date->format('Y-m-d') }}" max="{{ $unit->academicPeriod->end_date->format('Y-m-d') }}" value="{{ old('actual_date',now(config('siprodi.display_timezone'))->format('Y-m-d')) }}"></label>
@endif
<button type="submit">Kirim permohonan</button>
</form></details>
@endforeach
@forelse($requests as $item)
@php($payload = json_decode($item->realization_payload,true,512,JSON_THROW_ON_ERROR))
<div style="border-top:1px solid #dbe3ef;padding-top:12px;margin-top:12px">
<h3>#{{ $item->id }} — {{ $item->realization_action }} · {{ $item->status }}</h3>
<p class="sub">Sumber catatan #{{ $item->realization_source_sequence }} · Versi kegiatan #{{ $item->realization_program_version_id }} · Pemohon #{{ $item->requested_by }}</p>
<p style="white-space:pre-wrap"><strong>Alasan:</strong> {{ $item->reason }}</p>
<p>Usulan: {{ $payload['status'] }} · {{ $payload['progress'] }}% · Tanggal {{ $payload['actual_date'] }}</p>
@if($item->realization_action === 'CORRECT')
@foreach(['result'=>'Hasil','output'=>'Luaran','obstacle'=>'Kendala','follow_up'=>'Tindak lanjut'] as $key=>$label)
<p style="white-space:pre-wrap"><strong>{{ $label }}:</strong> {{ $payload[$key] ?? '—' }}</p>
@endforeach
@endif
@if($item->decided_at)<p style="white-space:pre-wrap"><strong>Keputusan:</strong> {{ $item->decision_note }} · Mandat #{{ $item->decided_assignment_id }} · {{ $item->decided_at }} UTC</p>@endif
@if($item->status === 'PENDING' && $canDecide)
<form method="post" action="{{ route('workspace.execution.change.decide',[$unit->id,$row['program_id'],$item->id]) }}">@csrf
<label>Keputusan<select name="decision" required>@if($canAuthorize)<option value="authorize">Otorisasi dan catat perubahan aktual</option>@endif<option value="reject">Tolak permohonan</option></select></label>
<label>Catatan keputusan<textarea name="note" required minlength="3" maxlength="4000" rows="3"></textarea></label>
<button type="submit">Simpan keputusan</button>
</form>
@endif
</div>
@empty<p>Belum ada permohonan perubahan aktual.</p>@endforelse
</section>
@endif
