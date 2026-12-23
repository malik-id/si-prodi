@extends('workspace.layout')
@section('title', 'Ruang Kerja')
@section('content')
<h1>Ruang Kerja</h1>
<p class="sub">Pilih satu penugasan yang sah. Izin dari peran lain tidak digabung secara otomatis.</p>
<section class="card">
    <h2>Konteks pengguna</h2>
    <form method="post" action="{{ route('workspace.context') }}">
        @csrf
        <label for="context">Peran dan unit</label>
        <select id="context" name="assignment_id" required>
            <option value="">Pilih penugasan</option>
            @foreach($contexts as $context)
                <option value="{{ $context->id }}" @selected($selected?->id === $context->id)>{{ $context->role->name }} — {{ $context->unit->name }} ({{ $context->unit->university->code }})</option>
            @endforeach
        </select>
        <button type="submit">Gunakan konteks ini</button>
    </form>
    @if($selected)<p><strong>Konteks aktif:</strong> {{ $selected->role->name }} · {{ $selected->unit->name }}</p>@endif
</section>
@if($selected)
    <section class="card"><h2>Periode akademik</h2><p>Pilih periode dan unit kerja semester. Periode tertutup hanya dapat dibuka melalui otorisasi.</p><a class="button" href="{{ route('workspace.periods.index') }}">Kelola / lihat periode</a></section>
    <section class="card">
        <h2>Master organisasi</h2>
        <div class="table-wrap">
            <table><thead><tr><th>Kode</th><th>Unit organisasi</th><th>Jenis</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>@forelse($units as $unit)
                    <tr><td>{{ $unit->code }}</td><td>{{ $unit->name }}</td><td>{{ $unit->unit_type->value }}</td><td>{{ $unit->active ? 'Aktif' : 'Nonaktif' }}</td><td><a href="{{ route('workspace.units.show', $unit->id) }}">Detail</a></td></tr>
                @empty<tr><td colspan="5">Tidak ada unit dalam cakupan penugasan.</td></tr>@endforelse</tbody>
            </table>
        </div>
        @if($units instanceof \Illuminate\Contracts\Pagination\Paginator)<div class="pagination">{{ $units->links() }}</div>@endif
        @if($managed->isNotEmpty())
            <details class="card"><summary>Tambah fakultas / program studi</summary>
                <form method="post" action="{{ route('workspace.units.create') }}">@csrf
                    <div class="grid">
                        <div><label for="new-parent">Unit induk</label><select id="new-parent" name="parent_id" required>@foreach($managed as $unit) @if($unit->unit_type !== \App\Enums\UnitType::StudyProgram)<option value="{{ $unit->id }}">{{ $unit->code }} — {{ $unit->name }}</option>@endif @endforeach</select></div>
                        <div><label for="new-type">Jenis unit</label><select id="new-type" name="type"><option value="FACULTY">Fakultas</option><option value="STUDY_PROGRAM">Program studi</option></select></div>
                        <div><label for="new-code">Kode</label><input id="new-code" name="code" required maxlength="191"></div>
                        <div><label for="new-name">Nama</label><input id="new-name" name="name" required maxlength="191"></div>
                    </div><button type="submit">Simpan unit</button>
                </form>
            </details>
        @endif
    </section>
    @if($assignable->isNotEmpty())
        <section class="card">
            <h2>Pengguna dan penugasan</h2>
            <p class="sub">Hanya administrator dengan izin penugasan pada institusi terpilih. Administrator akar tidak dapat dicabut melalui formulir ini.</p>
            <div class="grid">
                <details class="card"><summary>Buat akun dan peran pertama</summary>
                    <form method="post" action="{{ route('workspace.accounts.create') }}">@csrf
                        <label for="account-name">Nama</label><input id="account-name" name="name" maxlength="191" required>
                        <label for="account-email">Email</label><input type="email" id="account-email" name="email" maxlength="191" required autocomplete="off">
                        <label for="account-password">Password baru</label><input id="account-password" type="password" name="password" minlength="12" maxlength="72" autocomplete="new-password" required>
                        <label for="account-confirmation">Konfirmasi password</label><input id="account-confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
                        <label for="account-unit">Unit</label><select id="account-unit" name="unit_id" required>@foreach($assignable as $unit)@if($unit->active)<option value="{{ $unit->id }}">{{ $unit->code }} — {{ $unit->name }}</option>@endif @endforeach</select>
                        <label for="account-role">Peran</label><select id="account-role" name="role" required>@foreach($roles as $role)<option value="{{ $role->value }}">{{ $role->label() }}</option>@endforeach</select>
                        <label for="account-expiry">Akhir penugasan (opsional, WITA)</label><input type="datetime-local" id="account-expiry" name="valid_to">
                        <button type="submit">Buat akun</button>
                    </form>
                </details>
                <details class="card"><summary>Tambah penugasan / delegasi</summary>
                    <form method="post" action="{{ route('workspace.assignments.grant') }}">@csrf
                        <label for="grant-user">ID pengguna (lihat tabel)</label><input id="grant-user" type="number" min="1" name="user_id" required>
                        <label for="grant-unit">Unit</label><select id="grant-unit" name="unit_id" required>@foreach($assignable as $unit)@if($unit->active)<option value="{{ $unit->id }}">{{ $unit->code }} — {{ $unit->name }}</option>@endif @endforeach</select>
                        <label for="grant-role">Peran</label><select id="grant-role" name="role" required>@foreach($roles as $role)<option value="{{ $role->value }}">{{ $role->label() }}</option>@endforeach</select>
                        <label for="grant-expiry">Akhir penugasan (WITA)</label><input type="datetime-local" id="grant-expiry" name="valid_to">
                        <label for="grant-source">ID penugasan sumber (jika delegasi)</label><input id="grant-source" type="number" min="1" name="delegated_from_id">
                        <p class="sub">Delegasi wajib memiliki batas waktu dan peran/unit yang sama dengan mandat sumber.</p>
                        <button type="submit">Tambahkan penugasan</button>
                    </form>
                </details>
            </div>
            <div class="table-wrap"><table>
                <thead><tr><th>ID penugasan / pengguna</th><th>Akun</th><th>Unit dan peran</th><th>Masa berlaku (WITA)</th><th>Aksi</th></tr></thead>
                <tbody>@forelse($assignments as $assignment)
                    <tr>
                        <td>#{{ $assignment->id }} / #{{ $assignment->user_id }}</td>
                        <td>{{ $assignment->user->name }}<br><span class="sub">{{ $assignment->user->email }}</span><br>{{ $assignment->user->active ? 'Aktif' : 'Nonaktif' }}</td>
                        <td>{{ $assignment->unit->code }} · {{ $assignment->role->name }}@if($assignment->delegated_from_id)<br><span class="sub">Delegasi #{{ $assignment->delegated_from_id }}</span>@endif</td>
                        <td>{{ $assignment->valid_from->timezone(config('siprodi.display_timezone'))->format('d/m/Y H:i') }}<br>{{ $assignment->valid_to?->timezone(config('siprodi.display_timezone'))->format('d/m/Y H:i') ?? 'Tanpa batas' }}<br>{{ $assignment->revoked_at ? 'Dicabut' : ($assignment->valid_to?->isPast() ? 'Berakhir' : 'Belum dicabut') }}</td>
                        <td>
                            @if($assignment->role->code !== \App\Enums\RoleCode::SuperAdmin)
                                @if(!$assignment->revoked_at)
                                    <form method="post" action="{{ route('workspace.assignments.revoke', $assignment->id) }}" onsubmit="return confirm('Cabut penugasan ini?')">@csrf<button type="submit" class="danger">Cabut</button></form>
                                @endif
                                @if($assignment->user_id !== auth()->id())
                                    <form method="post" action="{{ route('workspace.accounts.status', $assignment->user_id) }}" onsubmit="return confirm('Ubah status akun ini?')">@csrf
                                        <input type="hidden" name="unit_id" value="{{ $assignment->unit_id }}"><input type="hidden" name="active" value="{{ $assignment->user->active ? 0 : 1 }}"><button class="secondary" type="submit">{{ $assignment->user->active ? 'Nonaktifkan akun' : 'Aktifkan akun' }}</button>
                                    </form>
                                @endif
                            @endif
                        </td>
                    </tr>
                @empty<tr><td colspan="5">Belum ada penugasan.</td></tr>@endforelse</tbody>
            </table></div>
            @if($assignments instanceof \Illuminate\Contracts\Pagination\Paginator)<div class="pagination">{{ $assignments->links() }}</div>@endif
        </section>
    @endif
    @if($audits instanceof \Illuminate\Contracts\Pagination\Paginator)
        <section class="card"><h2>Audit keamanan unit</h2>
            <p class="sub">Riwayat metadata tindakan dalam cakupan unit. Log autentikasi global tidak ditampilkan di sini.</p>
            <div class="table-wrap"><table><thead><tr><th>Waktu (WITA)</th><th>Aksi</th><th>Aktor ID</th><th>Unit ID</th><th>Objek</th></tr></thead>
                <tbody>@forelse($audits as $entry)<tr><td>{{ $entry->occurred_at->timezone(config('siprodi.display_timezone'))->format('d/m/Y H:i:s') }}</td><td>{{ $entry->action }}</td><td>{{ $entry->actor_user_id ?? 'Sistem' }}</td><td>{{ $entry->unit_id }}</td><td>{{ $entry->object_type }} #{{ $entry->object_id }}</td></tr>
                @empty<tr><td colspan="5">Belum ada audit dalam cakupan ini.</td></tr>@endforelse</tbody>
            </table></div><div class="pagination">{{ $audits->links() }}</div>
        </section>
    @endif
@endif
@endsection
