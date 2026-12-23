<?php

use App\Models\University;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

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
