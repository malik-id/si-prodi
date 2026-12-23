@extends('workspace.layout')
@section('title', $record->name)
@section('content')
<a href="{{ route('workspace.index') }}">← Kembali ke ruang kerja</a>
<h1>{{ $record->name }}</h1>
<p class="sub">{{ $record->code }} · {{ $record->unit_type->value }} · {{ $record->active ? 'Aktif' : 'Nonaktif' }}</p>
<section class="card">
    <h2>Profil dan VMTS</h2>
    @foreach(['address'=>'Alamat', 'email'=>'Email unit', 'website'=>'Website', 'vision'=>'Visi'] as $key=>$label)
        <h3>{{ $label }}</h3><p>{{ $profile[$key] ?? 'Belum diisi' }}</p>
    @endforeach
    @foreach(['mission'=>'Misi', 'goals'=>'Tujuan', 'objectives'=>'Sasaran'] as $key=>$label)
        <h3>{{ $label }}</h3>@if(!empty($profile[$key]))<ol>@foreach($profile[$key] as $item)<li>{{ $item }}</li>@endforeach</ol>@else<p>Belum diisi</p>@endif
    @endforeach
    @if($canManage)
        <details class="card"><summary>Perbarui profil</summary>
            <form method="post" action="{{ route('workspace.units.profile', $record->id) }}">@csrf
                <label for="profile-address">Alamat</label><textarea id="profile-address" name="address">{{ $profile['address'] ?? '' }}</textarea>
                <label for="profile-email">Email unit</label><input type="email" id="profile-email" name="email" value="{{ $profile['email'] ?? '' }}">
                <label for="profile-website">Website</label><input type="url" id="profile-website" name="website" value="{{ $profile['website'] ?? '' }}">
                <label for="profile-vision">Visi</label><textarea id="profile-vision" name="vision" rows="4">{{ $profile['vision'] ?? '' }}</textarea>
                @foreach(['mission'=>'Misi','goals'=>'Tujuan','objectives'=>'Sasaran'] as $key=>$label)
                    <label for="profile-{{ $key }}">{{ $label }} (satu butir per baris)</label><textarea id="profile-{{ $key }}" name="{{ $key }}" rows="4">{{ implode("\n", $profile[$key] ?? []) }}</textarea>
                @endforeach
                <button type="submit">Simpan versi profil</button>
            </form>
        </details>
        <div class="grid">
            <form class="card" method="post" action="{{ route('workspace.units.update', $record->id) }}">@csrf
                <input type="hidden" name="operation" value="rename"><label for="rename-unit">Nama unit</label><input id="rename-unit" name="name" value="{{ $record->name }}" required><button type="submit">Ubah nama</button>
            </form>
            @if($record->unit_type !== \App\Enums\UnitType::University)
                <form class="card" method="post" action="{{ route('workspace.units.update', $record->id) }}" onsubmit="return confirm('Ubah status unit?')">@csrf
                    <input type="hidden" name="operation" value="{{ $record->active ? 'deactivate' : 'activate' }}"><p>Status saat ini: {{ $record->active ? 'Aktif' : 'Nonaktif' }}</p><button class="secondary" type="submit">{{ $record->active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                </form>
            @endif
            @if($record->unit_type === \App\Enums\UnitType::StudyProgram && $record->active)
                <form class="card" method="post" action="{{ route('workspace.units.update', $record->id) }}" onsubmit="return confirm('Pindahkan prodi ke fakultas yang dipilih?')">@csrf
                    <input type="hidden" name="operation" value="move"><label for="new-faculty">Fakultas induk</label><select id="new-faculty" name="parent_id" required>@foreach($faculties as $faculty)<option value="{{ $faculty->id }}">{{ $faculty->name }}</option>@endforeach</select><button type="submit">Pindahkan prodi</button>
                </form>
            @endif
        </div>
    @endif
</section>
<section class="card"><h2>Riwayat induk</h2>
    <div class="table-wrap"><table><thead><tr><th>Induk</th><th>Mulai (WITA)</th><th>Akhir eksklusif (WITA)</th></tr></thead><tbody>
        @forelse($history as $item)<tr><td>{{ $item->parentUnit->name }}</td><td>{{ $item->valid_from->timezone(config('siprodi.display_timezone'))->format('d/m/Y H:i:s') }}</td><td>{{ $item->valid_to?->timezone(config('siprodi.display_timezone'))->format('d/m/Y H:i:s') ?? 'Aktif' }}</td></tr>@empty<tr><td colspan="3">Tidak ada induk.</td></tr>@endforelse
    </tbody></table></div>{{ $history->links() }}
</section>
<section class="card"><h2>Riwayat profil</h2>
    <div class="table-wrap"><table><thead><tr><th>Versi</th><th>Nama pada versi</th><th>Mulai (WITA)</th><th>Akhir (WITA)</th></tr></thead><tbody>
        @forelse($profiles as $item)<tr><td>{{ $item->version_no }}</td><td>{{ $item->profile_json['name'] ?? '-' }}</td><td>{{ $item->valid_from->timezone(config('siprodi.display_timezone'))->format('d/m/Y H:i:s') }}</td><td>{{ $item->valid_to?->timezone(config('siprodi.display_timezone'))->format('d/m/Y H:i:s') ?? 'Aktif' }}</td></tr>@empty<tr><td colspan="4">Belum ada versi profil.</td></tr>@endforelse
    </tbody></table></div>{{ $profiles->links() }}
</section>
<section class="card"><h2>Riwayat pejabat</h2>
    <div class="table-wrap"><table><thead><tr><th>Jabatan</th><th>Nama</th><th>Mulai (WITA)</th><th>Akhir (WITA)</th></tr></thead><tbody>
        @forelse($officials as $item)<tr><td>{{ $item->position_code }}</td><td>{{ $item->display_name }}</td><td>{{ $item->valid_from->timezone(config('siprodi.display_timezone'))->format('d/m/Y H:i:s') }}</td><td>{{ $item->valid_to?->timezone(config('siprodi.display_timezone'))->format('d/m/Y H:i:s') ?? 'Aktif' }}</td></tr>@empty<tr><td colspan="4">Belum ada pejabat.</td></tr>@endforelse
    </tbody></table></div>{{ $officials->links() }}
    @if($canManage)<details class="card"><summary>Kelola pejabat deskriptif</summary>
        <form method="post" action="{{ route('workspace.units.official', $record->id) }}">@csrf
            <label for="official-operation">Tindakan</label><select id="official-operation" name="operation"><option value="appoint">Tetapkan pejabat</option><option value="end">Akhiri jabatan</option></select>
            <label for="official-position">Kode jabatan</label><input id="official-position" name="position" required maxlength="191">
            <label for="official-name">Nama pejabat (wajib untuk penetapan)</label><input id="official-name" name="name" maxlength="191">
            <p class="sub">Jabatan ini tidak memberikan hak akses atau persetujuan secara otomatis.</p><button type="submit">Simpan perubahan</button>
        </form>
    </details>@endif
</section>
@endsection
