<?php

namespace App\Services\Academic;

use App\Enums\AcademicImportDataset;
use App\Enums\UnitType;
use App\Models\ImportBatch;
use App\Models\ImportRow;
use App\Models\UnitPeriod;
use App\Models\User;
use App\Services\Access\AuditTrail;
use App\Services\Periods\PeriodAccess;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

class AcademicImport
{
    public function __construct(
        private AcademicWriteGuard $guard,
        private StudentRecordWriter $writer,
        private MasterRecordWriter $masters,
        private TabularImportReader $reader,
        private PeriodAccess $access,
        private AuditTrail $audit,
    ) {}

    public function preview(User $actor, int $context, int $unitPeriodId, string $path, AcademicImportDataset $dataset = AcademicImportDataset::Student, string $format = 'csv'): ImportBatch
    {
        return $this->guard->run($actor, $context, $unitPeriodId, 'academic.import', function (UnitPeriod $unit) use ($actor, $context, $path, $dataset, $format): ImportBatch {
            $this->requireManage($actor, $context, $unit);
            $rows = $this->reader->read($path, $dataset, $format);
            $hash = hash_file('sha256', $path);
            $batch = ImportBatch::query()->forceCreate([
                'unit_period_id' => $unit->id,
                'requested_by' => $actor->id,
                'dataset' => $dataset->value.'_'.strtoupper($format),
                'source_key' => $format.':'.$hash,
                'source_hash' => $hash,
                'status' => 'PREVIEW',
            ]);

            $seen = [];
            $seenNidn = [];
            $summary = ['valid' => 0, 'invalid' => 0, 'duplicate' => 0, 'imported' => 0];

            foreach ($rows as $row) {
                $payload = null;
                $errors = [];
                $status = 'INVALID';

                try {
                    if ($row['data'] === null) {
                        $this->reject('file', $row['error'] ?? 'Baris tidak valid.');
                    }

                    $inspection = $this->inspect($unit, $dataset, $row['data']);
                    $payload = $inspection['data'];

                    $identity = $dataset->identity();

                    if (isset($seen[$payload[$identity]])) {
                        $this->reject($identity, 'Identitas berulang di dalam file yang sama.');
                    }

                    $seen[$payload[$identity]] = true;

                    if ($dataset === AcademicImportDataset::Lecturer && ($payload['nidn'] ?? null) !== null) {
                        if (isset($seenNidn[$payload['nidn']])) {
                            $this->reject('nidn', 'NIDN berulang di dalam file yang sama.');
                        }

                        $seenNidn[$payload['nidn']] = true;
                    }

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

            if ($summary['invalid'] > 0) {
                // Invalid previews cannot be committed; keep validation metadata only.
                ImportRow::query()->where('import_batch_id', $batch->id)->update(['normalized_payload' => null]);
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
            ->whereIn('dataset', $this->datasets())->findOrFail($batchId);
    }

    public function commit(User $actor, int $context, int $unitPeriodId, int $batchId): ImportBatch
    {
        return $this->guard->run($actor, $context, $unitPeriodId, 'academic.import', function (UnitPeriod $unit) use ($actor, $context, $batchId): ImportBatch {
            $this->requireManage($actor, $context, $unit);
            $batch = ImportBatch::query()->where('unit_period_id', $unit->id)->where('requested_by', $actor->id)
                ->whereIn('dataset', $this->datasets())->lockForUpdate()->findOrFail($batchId);

            if ($batch->status === 'COMMITTED') {
                return $batch;
            }

            if (ImportRetention::expired($batch)) {
                $this->reject('import', 'Preview kedaluwarsa. Buat preview baru.');
            }

            if ($batch->status !== 'VALIDATED') {
                $this->reject('import', 'Perbaiki seluruh baris invalid dan buat preview baru.');
            }

            $dataset = AcademicImportDataset::fromStored($batch->dataset);

            if (! $dataset) {
                $this->reject('import', 'Dataset tidak didukung.');
            }

            $rows = ImportRow::query()->where('import_batch_id', $batch->id)->orderBy('row_no')->lockForUpdate()->get();

            if ($rows->isEmpty() || $rows->count() > TabularImportReader::MAX_ROWS) {
                $this->reject('import', 'Jumlah baris batch tidak valid.');
            }

            $summary = ['valid' => 0, 'invalid' => 0, 'duplicate' => 0, 'imported' => 0];

            foreach ($rows as $row) {
                if (! in_array($row->status, ['VALID', 'DUPLICATE'], true) || ! $row->normalized_payload) {
                    $this->reject('import', 'Isi batch tidak lagi valid.');
                }

                // Revalidate against current database, not browser-supplied data.
                $inspection = $this->inspect($unit, $dataset, $row->normalized_payload);
                $result = $dataset === AcademicImportDataset::Student
                    ? $this->writer->persist($unit, $inspection, $batch->source_key)
                    : $this->masters->persist($unit, $dataset, $inspection);

                if ($result['created']) {
                    $summary['imported']++;
                    $type = $dataset === AcademicImportDataset::Student ? 'student_semester_record' : $this->masters->auditType($dataset);
                    $action = $dataset === AcademicImportDataset::Student ? 'academic.student_recorded' : 'academic.'.$type.'_created';
                    $this->audit->academic($action, $type, $result['record']->id, $actor->id, $context, $unit);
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

    private function inspect(UnitPeriod $unit, AcademicImportDataset $dataset, array $data): array
    {
        return $dataset === AcademicImportDataset::Student
            ? $this->writer->inspect($unit, $data)
            : $this->masters->inspect($unit, $dataset, $data);
    }

    private function datasets(): array
    {
        $codes = [];

        foreach (AcademicImportDataset::cases() as $dataset) {
            $codes[] = $dataset->value.'_CSV';
            $codes[] = $dataset->value.'_XLSX';
        }

        return $codes;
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
