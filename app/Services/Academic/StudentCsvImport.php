<?php

namespace App\Services\Academic;

use App\Enums\UnitType;
use App\Models\ImportBatch;
use App\Models\ImportRow;
use App\Models\UnitPeriod;
use App\Models\User;
use App\Services\Access\AuditTrail;
use App\Services\Periods\PeriodAccess;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use SplFileObject;

class StudentCsvImport
{
    private const HEADERS = ['nim', 'name', 'cohort_year', 'entry_path', 'curriculum_code', 'status'];

    private const MAX_BYTES = 524288;

    private const MAX_ROWS = 250;

    public function __construct(
        private AcademicWriteGuard $guard,
        private StudentRecordWriter $writer,
        private PeriodAccess $access,
        private AuditTrail $audit,
    ) {}

    public function preview(User $actor, int $context, int $unitPeriodId, string $path): ImportBatch
    {
        return $this->guard->run($actor, $context, $unitPeriodId, 'academic.import', function (UnitPeriod $unit) use ($actor, $context, $path): ImportBatch {
            $this->requireManage($actor, $context, $unit);
            $rows = $this->parse($path);
            $hash = hash_file('sha256', $path);
            $batch = ImportBatch::query()->forceCreate([
                'unit_period_id' => $unit->id,
                'requested_by' => $actor->id,
                'dataset' => 'STUDENT_SEMESTER_CSV',
                'source_key' => 'csv:'.$hash,
                'source_hash' => $hash,
                'status' => 'PREVIEW',
            ]);

            $seen = [];
            $summary = ['valid' => 0, 'invalid' => 0, 'duplicate' => 0, 'imported' => 0];

            foreach ($rows as $row) {
                $payload = null;
                $errors = [];
                $status = 'INVALID';

                try {
                    if ($row['data'] === null) {
                        $this->reject('csv', 'Jumlah kolom tidak sesuai header.');
                    }

                    $inspection = $this->writer->inspect($unit, $row['data']);
                    $payload = $inspection['data'];

                    if (isset($seen[$payload['nim']])) {
                        $this->reject('nim', 'NIM berulang di dalam file yang sama.');
                    }

                    $seen[$payload['nim']] = true;
                    $status = $inspection['existing'] ? 'DUPLICATE' : 'VALID';
                    $summary[strtolower($status)]++;
                } catch (ValidationException $exception) {
                    $errors = $exception->errors();
                    $payload = null;
                    $summary['invalid']++;
                }

                ImportRow::query()->forceCreate([
                    'import_batch_id' => $batch->id,
                    'row_no' => $row['number'],
                    'status' => $status,
                    'errors' => $errors ?: null,
                    'normalized_payload' => $payload,
                ]);
            }

            $batch->forceFill([
                'summary' => $summary,
                'status' => $summary['invalid'] === 0 ? 'VALIDATED' : 'PREVIEW',
            ])->save();
            $this->audit->academic('academic.import_previewed', 'import_batch', $batch->id, $actor->id, $context, $unit, $summary);

            return $batch;
        });
    }

    public function readBatch(User $actor, int $context, UnitPeriod $unit, int $batchId): ImportBatch
    {
        $this->requireManage($actor, $context, $unit);
        $this->access->requireUnit($actor, $context, $unit->academicPeriod, $unit->id, 'academic.import');

        return ImportBatch::query()->where('unit_period_id', $unit->id)->where('requested_by', $actor->id)
            ->where('dataset', 'STUDENT_SEMESTER_CSV')->findOrFail($batchId);
    }

    public function commit(User $actor, int $context, int $unitPeriodId, int $batchId): ImportBatch
    {
        return $this->guard->run($actor, $context, $unitPeriodId, 'academic.import', function (UnitPeriod $unit) use ($actor, $context, $batchId): ImportBatch {
            $this->requireManage($actor, $context, $unit);
            $batch = ImportBatch::query()->where('unit_period_id', $unit->id)->where('requested_by', $actor->id)
                ->where('dataset', 'STUDENT_SEMESTER_CSV')->lockForUpdate()->findOrFail($batchId);

            if ($batch->status === 'COMMITTED') {
                return $batch;
            }

            if ($batch->status !== 'VALIDATED') {
                $this->reject('import', 'Perbaiki seluruh baris invalid dan buat preview baru.');
            }

            $rows = ImportRow::query()->where('import_batch_id', $batch->id)->orderBy('row_no')->lockForUpdate()->get();

            if ($rows->isEmpty() || $rows->count() > self::MAX_ROWS) {
                $this->reject('import', 'Jumlah baris batch tidak valid.');
            }

            $summary = ['valid' => 0, 'invalid' => 0, 'duplicate' => 0, 'imported' => 0];

            foreach ($rows as $row) {
                if (! in_array($row->status, ['VALID', 'DUPLICATE'], true) || ! $row->normalized_payload) {
                    $this->reject('import', 'Isi batch tidak lagi valid.');
                }

                // Revalidate against current database, not browser-supplied data.
                $inspection = $this->writer->inspect($unit, $row->normalized_payload);
                $result = $this->writer->persist($unit, $inspection, $batch->source_key);

                if ($result['created']) {
                    $summary['imported']++;
                    $this->audit->academic('academic.student_recorded', 'student_semester_record', $result['record']->id, $actor->id, $context, $unit);
                } else {
                    $summary['duplicate']++;
                }

                // Remove staged PII after successful commit.
                $row->forceFill([
                    'status' => $result['created'] ? 'IMPORTED' : 'DUPLICATE',
                    'normalized_payload' => null,
                ])->save();
            }

            $batch->forceFill(['summary' => $summary, 'status' => 'COMMITTED'])->save();
            $this->audit->academic('academic.import_committed', 'import_batch', $batch->id, $actor->id, $context, $unit, $summary);

            return $batch;
        });
    }

    private function parse(string $path): Collection
    {
        if (! is_file($path) || filesize($path) === false || filesize($path) > self::MAX_BYTES) {
            $this->reject('csv', 'File CSV maksimum 512 KiB.');
        }

        $bytes = file_get_contents($path);

        if ($bytes === false || str_contains($bytes, "\0") || ! mb_check_encoding($bytes, 'UTF-8')) {
            $this->reject('csv', 'Gunakan CSV UTF-8 yang valid.');
        }

        $file = new SplFileObject($path, 'r');
        $file->setCsvControl(',', '"', '');
        $header = $file->fgetcsv();

        if (is_string($header[0] ?? null)) {
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
        }

        if ($header !== self::HEADERS) {
            $this->reject('csv', 'Header harus tepat: '.implode(',', self::HEADERS));
        }

        $rows = collect();
        $number = 1;

        while (! $file->eof()) {
            $values = $file->fgetcsv();
            $number++;

            if ($values === [null] || $values === false) {
                continue;
            }

            if ($rows->count() >= self::MAX_ROWS) {
                $this->reject('csv', 'Maksimum 250 baris data per batch.');
            }

            $rows->push([
                'number' => $number,
                'data' => count($values) === count(self::HEADERS)
                    ? array_combine(self::HEADERS, array_map(fn ($value) => trim((string) $value), $values))
                    : null,
            ]);
        }

        if ($rows->isEmpty()) {
            $this->reject('csv', 'File tidak berisi baris data.');
        }

        return $rows;
    }

    private function requireManage(User $actor, int $context, UnitPeriod $unit): void
    {
        if ($unit->unit->unit_type !== UnitType::StudyProgram) {
            throw new AuthorizationException;
        }

        $this->access->requireUnit($actor, $context, $unit->academicPeriod, $unit->id, 'academic.manage');
    }

    private function reject(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
