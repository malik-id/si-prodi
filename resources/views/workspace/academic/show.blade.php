@extends('workspace.layout')
@section('title', 'Detail Akademik')
@section('content')
<a href="{{ route('workspace.academic.index') }}">← Daftar unit periode</a>
<h1>{{ $unit->unit->name }}</h1><p class="sub">{{ $unit->academicPeriod->label() }} · {{ $unit->status->label() }}</p>
<section class="card"><h2>Rekap data tercatat</h2>
    <div class="grid"><div><h3>Mahasiswa dengan catatan semester</h3><strong>{{ $summary['students'] }}</strong></div><div><h3>Dosen unik yang ditugaskan</h3><strong>{{ $summary['lecturers'] }}</strong></div><div><h3>Catatan penugasan</h3><strong>{{ $summary['assignments'] }}</strong></div></div>
    <p class="sub">Cut-off pencatatan: {{ $cutoff->timezone(config('siprodi.display_timezone'))->format('d/m/Y H:i:s') }} WITA. Jumlah adalah data yang tercatat, bukan klaim kelengkapan populasi. Nol catatan tidak membuktikan tidak ada mahasiswa atau dosen.</p>
    <div class="table-wrap"><table><thead><tr><th>Angkatan</th><th>Jalur masuk</th><th>Status</th><th>Jumlah</th></tr></thead><tbody>@forelse($summary['groups'] as $group)<tr><td>{{ $group->cohort_year }}</td><td>{{ $group->entry_path }}</td><td>{{ $group->status }}</td><td>{{ $group->total }}</td></tr>@empty<tr><td colspan="4">Belum ada data tercatat.</td></tr>@endforelse</tbody></table></div>
</section>
@if(!$isOpen)<div class="alert">Periode atau unit induk tertutup; perubahan data tidak tersedia.</div>@endif
@if($detailed)
    <p class="sub">Data identitas hanya dapat dibaca dalam konteks prodi sendiri. Slice awal menggunakan penambahan data dan pengulangan identik; koreksi historis memerlukan prosedur tersendiri.</p>
    @if($canManage && $isOpen)
        <details class="card"><summary>Tambah kurikulum</summary>
    <form method="post" action="{{ route('workspace.academic.store', [$unit->id, 'curriculum']) }}">@csrf
        <div class="grid"><div><label for="code-text-kodekurikulum">Kode kurikulum</label><input id="code-text-kodekurikulum" name="code" type="text" required ></div><div><label for="name-text-namakurikulum">Nama kurikulum</label><input id="name-text-namakurikulum" name="name" type="text" required ></div><div><label for="effective_year-number-tahunberlaku">Tahun berlaku</label><input id="effective_year-number-tahunberlaku" name="effective_year" type="number" required min="1900" max="2199"></div></div><button type="submit">Simpan</button>
    </form>
</details>
        <details class="card"><summary>Pemetaan kurikulum reguler</summary>
    <form method="post" action="{{ route('workspace.academic.store', [$unit->id, 'mapping']) }}">@csrf
        <div class="grid"><div><label>Kurikulum<select name="curriculum_code" required>@foreach($curricula as $item) @if($item->active)<option value="{{ $item->code }}">{{ $item->code }} — {{ $item->name }}</option>@endif @endforeach</select></label></div><div><label for="cohort_year-number-angkatanpemetaan">Angkatan pemetaan</label><input id="cohort_year-number-angkatanpemetaan" name="cohort_year" type="number" required min="1900" max="2199"></div><input type="hidden" name="entry_path" value="REGULAR"></div><button type="submit">Simpan</button>
    </form>
</details>
        <details class="card"><summary>Tambah mata kuliah pada kurikulum</summary>
    <form method="post" action="{{ route('workspace.academic.store', [$unit->id, 'course']) }}">@csrf
        <div class="grid"><div><label>Kurikulum<select name="curriculum_code" required>@foreach($curricula as $item) @if($item->active)<option value="{{ $item->code }}">{{ $item->code }} — {{ $item->name }}</option>@endif @endforeach</select></label></div><div><label for="code-text-kodematakuliah">Kode mata kuliah</label><input id="code-text-kodematakuliah" name="code" type="text" required ></div><div><label for="name-text-namamatakuliah">Nama mata kuliah</label><input id="name-text-namamatakuliah" name="name" type="text" required ></div><div><label for="semester_no-number-semestermatakuliah">Semester mata kuliah</label><input id="semester_no-number-semestermatakuliah" name="semester_no" type="number" required min="1" max="16"></div><div><label for="credits-number-sks">SKS</label><input id="credits-number-sks" name="credits" type="number" required min="0.01" max="24" step="0.01"></div><div><label>Jenis mata kuliah<select name="course_type" required><option value="REQUIRED">Wajib</option><option value="ELECTIVE">Pilihan</option></select></label></div></div><button type="submit">Simpan</button>
    </form>
</details>
        <details class="card"><summary>Catat mahasiswa dan status semester</summary>
    <form method="post" action="{{ route('workspace.academic.store', [$unit->id, 'student']) }}">@csrf
        <div class="grid"><div><label for="nim-text-nimmahasiswa">NIM mahasiswa</label><input id="nim-text-nimmahasiswa" name="nim" type="text" required ></div><div><label for="name-text-namamahasiswa">Nama mahasiswa</label><input id="name-text-namamahasiswa" name="name" type="text" required ></div><div><label for="cohort_year-number-angkatanmahasiswa">Angkatan mahasiswa</label><input id="cohort_year-number-angkatanmahasiswa" name="cohort_year" type="number" required min="1900" max="2199"></div><div><label>Jalur masuk<select name="entry_path" required>@foreach($paths as $path)<option value="{{ $path->value }}">{{ $path->value }}</option>@endforeach</select></label></div><div><label>Kurikulum<select name="curriculum_code" ><option value="">Otomatis sesuai pemetaan reguler</option>@foreach($curricula as $item) @if($item->active)<option value="{{ $item->code }}">{{ $item->code }} — {{ $item->name }}</option>@endif @endforeach</select></label></div><div><label>Status semester<select name="status" required>@foreach($statuses as $status)<option value="{{ $status->value }}">{{ $status->value }}</option>@endforeach</select></label></div></div><button type="submit">Simpan</button>
    </form>
</details>
        <details class="card"><summary>Tambah master dosen</summary>
    <form method="post" action="{{ route('workspace.academic.store', [$unit->id, 'lecturer']) }}">@csrf
        <div class="grid"><div><label for="personnel_code-text-kodepersoneldosen">Kode personel dosen</label><input id="personnel_code-text-kodepersoneldosen" name="personnel_code" type="text" required ></div><div><label for="name-text-namadosen">Nama dosen</label><input id="name-text-namadosen" name="name" type="text" required ></div><div><label for="nidn-text-nidndosen">NIDN dosen</label><input id="nidn-text-nidndosen" name="nidn" type="text"  ></div><div><label for="education-text-pendidikandosen">Pendidikan dosen</label><input id="education-text-pendidikandosen" name="education" type="text"  ></div><div><label for="academic_rank-text-jabatanakademik">Jabatan akademik</label><input id="academic_rank-text-jabatanakademik" name="academic_rank" type="text"  ></div></div><button type="submit">Simpan</button>
    </form>
</details>
    @endif
    @if($canImport && $isOpen)
        <section class="card"><h2>Impor CSV mahasiswa</h2><p>UTF-8, pemisah koma; maksimum 512 KiB dan 250 baris. Format header: <code>nim,name,cohort_year,entry_path,curriculum_code,status</code>. NIM disimpan sebagai teks; jangan hilangkan nol di depan. Unggah data simulasi saja.</p>
        <form method="post" enctype="multipart/form-data" action="{{ route('workspace.academic.preview', $unit->id) }}">@csrf
            <label>File CSV<input type="file" name="csv" accept=".csv,text/csv" required></label><button type="submit">Preview dan validasi</button>
        </form></section>
    @endif
    <section class="card"><h2>Kurikulum (master saat ini)</h2><div class="table-wrap"><table><thead><tr><th>Kode</th><th>Nama</th><th>Tahun</th></tr></thead><tbody>@forelse($curricula as $item)<tr><td>{{ $item->code }}</td><td>{{ $item->name }}</td><td>{{ $item->effective_year }}</td></tr>@empty<tr><td colspan="3">Belum ada data tercatat.</td></tr>@endforelse</tbody></table></div></section>
    <section class="card"><h2>Pemetaan angkatan (master saat ini)</h2><div class="table-wrap"><table><thead><tr><th>Angkatan</th><th>Jalur</th><th>Kurikulum</th></tr></thead><tbody>@forelse($mappings as $item)<tr><td>{{ $item->cohort_year }}</td><td>{{ $item->entry_path }}</td><td>{{ $item->curriculum_code }}</td></tr>@empty<tr><td colspan="3">Belum ada data tercatat.</td></tr>@endforelse</tbody></table></div></section>
    <section class="card"><h2>Mata kuliah (master saat ini)</h2><div class="table-wrap"><table><thead><tr><th>Kurikulum</th><th>Kode</th><th>Nama</th><th>Semester</th><th>SKS</th><th>Jenis</th></tr></thead><tbody>@forelse($courses as $item)<tr><td>{{ $item->curriculum_code }}</td><td>{{ $item->course_code }}</td><td>{{ $item->course_name }}</td><td>{{ $item->semester_no }}</td><td>{{ $item->credits }}</td><td>{{ $item->course_type }}</td></tr>@empty<tr><td colspan="6">Belum ada data tercatat.</td></tr>@endforelse</tbody></table></div><div class="pagination">{{ $courses->links() }}</div></section>
    <section class="card"><h2>Mahasiswa tercatat pada semester</h2><div class="table-wrap"><table><thead><tr><th>NIM</th><th>Nama</th><th>Angkatan</th><th>Jalur</th><th>Kurikulum</th><th>Status</th></tr></thead><tbody>@forelse($students as $item)<tr><td>{{ $item->nim }}</td><td>{{ $item->name }}</td><td>{{ $item->cohort_year }}</td><td>{{ $item->entry_path }}</td><td>{{ $item->curriculum_code ?? 'Belum ditetapkan' }}</td><td>{{ $item->status }}</td></tr>@empty<tr><td colspan="6">Belum ada data tercatat.</td></tr>@endforelse</tbody></table></div><div class="pagination">{{ $students->links() }}</div></section>
    <section class="card"><h2>Dosen homebase (master saat ini)</h2><div class="table-wrap"><table><thead><tr><th>Kode personel</th><th>Nama</th><th>NIDN</th><th>Pendidikan</th><th>Jabatan</th></tr></thead><tbody>@forelse($lecturers as $item)<tr><td>{{ $item->personnel_code }}</td><td>{{ $item->name }}</td><td>{{ $item->nidn ?? '—' }}</td><td>{{ $item->education ?? '—' }}</td><td>{{ $item->academic_rank ?? '—' }}</td></tr>@empty<tr><td colspan="5">Belum ada data tercatat.</td></tr>@endforelse</tbody></table></div><div class="pagination">{{ $lecturers->links() }}</div></section>
    <section class="card"><h2>Penugasan dosen pada semester</h2><div class="table-wrap"><table><thead><tr><th>Kode personel</th><th>Nama</th><th>Jenis penugasan</th></tr></thead><tbody>@forelse($assignments as $item)<tr><td>{{ $item->personnel_code }}</td><td>{{ $item->name }}</td><td>{{ $item->assignment_type }}</td></tr>@empty<tr><td colspan="3">Belum ada data tercatat.</td></tr>@endforelse</tbody></table></div><div class="pagination">{{ $assignments->links() }}</div></section>
@else
    <p class="sub">Konteks ini hanya menampilkan rekap, bukan identitas mahasiswa dan dosen.</p>
@endif
@if($canAssign && $isOpen)
    <details class="card"><summary>Catat penugasan dosen</summary>
    <form method="post" action="{{ route('workspace.academic.store', [$unit->id, 'assignment']) }}">@csrf
        <div class="grid"><div><label for="personnel_code-text-kodepersonelpenugasan">Kode personel penugasan</label><input id="personnel_code-text-kodepersonelpenugasan" name="personnel_code" type="text" required ></div><div><label>Jenis penugasan<select name="assignment_type" required><option value="HOMEBASE">Homebase</option><option value="TEACHING">Pengajaran</option><option value="OTHER">Lainnya</option></select></label></div></div><button type="submit">Simpan</button>
    </form>
</details>
    <p class="sub">Penugasan lintas prodi membutuhkan kewenangan pada unit tujuan dan homebase. Gunakan kode personel yang diberikan melalui prosedur resmi.</p>
@endif
@endsection
