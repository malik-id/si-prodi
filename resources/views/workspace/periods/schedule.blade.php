@php($item = $record ?? null)
<div class="grid">
    <div><label for="start-year">Tahun awal akademik</label><input id="start-year" name="start_year" type="number" min="1900" max="2199" value="{{ old('start_year', $item?->start_year ?? '') }}" placeholder="2026" required></div>
    <div><label for="semester">Semester</label><select id="semester" name="semester" required>
        <option value="ODD" @selected(old('semester', $item?->semester->value) === 'ODD')>Ganjil</option>
        <option value="EVEN" @selected(old('semester', $item?->semester->value) === 'EVEN')>Genap</option>
    </select></div>
    <div><label for="start-date">Tanggal mulai</label><input id="start-date" name="start_date" type="date" value="{{ old('start_date', $item?->start_date->format('Y-m-d')) }}" required></div>
    <div><label for="end-date">Tanggal berakhir</label><input id="end-date" name="end_date" type="date" value="{{ old('end_date', $item?->end_date->format('Y-m-d')) }}" required></div>
    <div><label for="proposal-due">Tenggat usulan (WITA)</label><input id="proposal-due" name="proposal_due_at" type="datetime-local" value="{{ old('proposal_due_at', $item?->proposal_due_at?->timezone(config('siprodi.display_timezone'))->format('Y-m-d\TH:i')) }}"></div>
    <div><label for="report-due">Tenggat LPJ (WITA)</label><input id="report-due" name="report_due_at" type="datetime-local" value="{{ old('report_due_at', $item?->report_due_at?->timezone(config('siprodi.display_timezone'))->format('Y-m-d\TH:i')) }}"></div>
</div>
<p class="sub">Kedua tenggat wajib dilengkapi sebelum pembukaan awal. Tanggal mengikuti kalender akademik yang ditetapkan institusi.</p>
