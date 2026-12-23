<div class="grid" style="margin-top:12px" data-repeat-row>
@if($kind === 'schedules')
    <div><label>Mulai<input type="date" name="schedules[{{ $i }}][start_date]" value="{{ $entry?->start_date ?? '' }}"></label></div>
    <div><label>Selesai<input type="date" name="schedules[{{ $i }}][end_date]" value="{{ $entry?->end_date ?? '' }}"></label></div>
    <div><label>Keterangan<input name="schedules[{{ $i }}][description]" maxlength="191" value="{{ $entry?->description ?? '' }}"></label></div>
@elseif($kind === 'targets')
    <div><label>Indikator / target<input name="targets[{{ $i }}][label]" maxlength="191" value="{{ $entry?->label ?? '' }}"></label></div>
    <div><label>Nilai numerik<input name="targets[{{ $i }}][target_value]" inputmode="decimal" value="{{ $entry?->target_value ?? '' }}"></label></div>
    <div><label>Satuan<input name="targets[{{ $i }}][unit]" maxlength="191" value="{{ $entry?->unit ?? '' }}"></label></div>
    <div><label>Target naratif<textarea name="targets[{{ $i }}][target_text]" rows="2" maxlength="4000">{{ $entry?->target_text ?? '' }}</textarea></label></div>
@elseif($kind === 'participants')
    <div><label>Prodi peserta<select name="participants[{{ $i }}][unit_period_id]"><option value="">Tidak dipilih</option>
        @if($entry && !$participants->contains('id', $entry->participant_unit_period_id))<option selected value="{{ $entry->participant_unit_period_id }}">{{ $entry->unit_name }} (tidak lagi eligible)</option>@endif
        @foreach($participants as $choice)<option value="{{ $choice->id }}" @selected($entry?->participant_unit_period_id === $choice->id)>{{ $choice->unit->name }}</option>@endforeach
    </select></label></div>
    <div><label>Kontribusi terencana<textarea name="participants[{{ $i }}][planned_contribution]" rows="2" maxlength="4000">{{ $entry?->planned_contribution ?? '' }}</textarea></label></div>
@elseif($kind === 'pics')
    @php($selectedKey = $entry ? $entry->user_id.':'.($entry->participant_unit_period_id ?? $unit->id) : '')
    <div><label>PIC dan unit<select name="pics[{{ $i }}][identity]"><option value="">Tidak dipilih</option>
        @if($entry && !$pics->contains(fn($choice) => $choice['user_id'].':'.$choice['unit_period_id'] === $selectedKey))<option selected value="{{ $selectedKey }}">{{ $entry->user_name }} (mandat tidak lagi eligible)</option>@endif
        @foreach($pics as $choice)<option value="{{ $choice['user_id'] }}:{{ $choice['unit_period_id'] }}" @selected($selectedKey === $choice['user_id'].':'.$choice['unit_period_id'])>{{ $choice['name'] }} · {{ $choice['unit_name'] }}</option>@endforeach
    </select></label></div>
    <div><label>Tanggung jawab<input name="pics[{{ $i }}][responsibility]" maxlength="191" value="{{ $entry?->responsibility ?? '' }}"></label></div>
@endif
    <div><button class="secondary" type="button" data-clear-row>Kosongkan baris</button></div>
</div>
