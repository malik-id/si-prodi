<?php

use App\Models\University;
use App\Services\Academic\ImportRetention;
use App\Services\Access\AccessAdministration;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('organization:tree {code : Kode universitas}', function () {
    if (! app()->environment(['local', 'testing'])) {
        $this->error('Perintah ini hanya tersedia di lingkungan pengembangan.');

        return 1;
    }

    $university = University::query()->where('code', strtoupper(trim((string) $this->argument('code'))))->first();

    if (! $university) {
        $this->error('Universitas tidak ditemukan.');

        return 1;
    }

    $units = $university->units()
        ->with(['hierarchyHistory' => fn ($query) => $query->whereNull('valid_to')->with('parentUnit')])
        ->orderBy('unit_type')
        ->orderBy('code')
        ->get();

    $this->info($university->name);
    $this->table(['Kode', 'Unit', 'Jenis', 'Induk', 'Status'], $units->map(fn ($unit) => [
        $unit->code,
        $unit->name,
        $unit->unit_type->value,
        $unit->hierarchyHistory->first()?->parentUnit?->code ?? '-',
        $unit->active ? 'Aktif' : 'Nonaktif',
    ])->all());

    return 0;
})->purpose('Menampilkan struktur organisasi pada lingkungan pengembangan');

Artisan::command('siprodi:bootstrap-admin {university : Kode universitas}', function (AccessAdministration $administration) {
    $expected = app()->environment('testing') ? 'siprodi_test' : 'siprodi';

    if (! app()->environment(['local', 'testing'])
        || DB::connection()->getDriverName() !== 'mysql'
        || DB::connection()->getDatabaseName() !== $expected
        || ! in_array(config('database.connections.mysql.host'), ['127.0.0.1', 'localhost'], true)) {
        $this->error('Bootstrap hanya untuk database lokal pengembangan yang ditentukan.');

        return 1;
    }

    $name = (string) $this->ask('Nama administrator');
    $email = (string) $this->ask('Email administrator');
    $password = (string) $this->secret('Password baru (minimal 12 karakter, huruf dan angka)');
    $confirmation = (string) $this->secret('Konfirmasi password');

    if (! hash_equals($password, $confirmation)) {
        $this->error('Konfirmasi password tidak cocok.');

        return 1;
    }

    $administration->bootstrapAdmin((string) $this->argument('university'), $name, $email, $password);
    $this->info('Administrator lokal berhasil dibuat. Tidak ada password yang disimpan di log.');

    return 0;
})->purpose('Membuat administrator akar pertama secara interaktif di lingkungan lokal');


Artisan::command('academic:purge-expired-imports', function (ImportRetention $retention) {
    $count = $retention->purgeExpired();
    $this->info($count.' batch kedaluwarsa dibersihkan.');

    return 0;
})->purpose('Bersihkan payload preview kedaluwarsa pada MySQL lokal pengembangan');
