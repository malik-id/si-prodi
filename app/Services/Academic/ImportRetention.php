<?php

namespace App\Services\Academic;

use App\Models\ImportBatch;
use App\Models\ImportRow;
use App\Models\UnitPeriod;
use App\Models\University;
use App\Models\User;
use App\Services\Access\AuditTrail;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ImportRetention
{
    public const HOURS = 24;

    public function __construct(private AcademicImport $imports, private AuditTrail $audit) {}

    public static function expired(ImportBatch $batch): bool
    {
        return $batch->created_at->copy()->addHours(self::HOURS)->lessThanOrEqualTo(now('UTC'));
    }

    public function discard(User $actor, int $context, UnitPeriod $unit, int $batchId): void
    {
        $this->ensureLocal();

        DB::transaction(function () use ($actor, $context, $unit, $batchId): void {
            University::query()->lockForUpdate()->findOrFail($unit->university_id);
            User::query()->lockForUpdate()->findOrFail($actor->id);
            $batch = $this->imports->readBatch($actor, $context, $unit, $batchId);
            $batch = ImportBatch::query()->lockForUpdate()->findOrFail($batch->id);

            if ($batch->status === 'COMMITTED') {
                throw ValidationException::withMessages(['import' => 'Batch yang sudah dikomit tidak dapat dibatalkan.']);
            }

            $this->clear($unit, $batch, 'DISCARDED', $actor->id, $context);
        }, 3);
    }

    /** Only a local operator command calls this, not an HTTP route. */
    public function purgeExpired(): int
    {
        $this->ensureLocal();
        $expected = app()->environment('testing') ? 'siprodi_test' : 'siprodi';

        if (DB::connection()->getDriverName() !== 'mysql'
            || DB::connection()->getDatabaseName() !== $expected
            || ! in_array(config('database.connections.mysql.host'), ['127.0.0.1', 'localhost'], true)) {
            throw new AuthorizationException('Pembersihan hanya pada database MySQL pengembangan yang ditentukan.');
        }

        $count = 0;

        ImportBatch::query()->whereIn('status', ['PREVIEW', 'VALIDATED'])
            ->where('created_at', '<=', now('UTC')->subHours(self::HOURS))
            ->chunkById(50, function ($batches) use (&$count): void {
                foreach ($batches as $candidate) {
                    $unit = UnitPeriod::query()->findOrFail($candidate->unit_period_id);

                    $count += DB::transaction(function () use ($candidate, $unit): int {
                        University::query()->lockForUpdate()->findOrFail($unit->university_id);
                        $batch = ImportBatch::query()->lockForUpdate()->findOrFail($candidate->id);

                        if (! in_array($batch->status, ['PREVIEW', 'VALIDATED'], true) || ! self::expired($batch)) {
                            return 0;
                        }

                        $this->clear($unit, $batch, 'EXPIRED', null, null);

                        return 1;
                    }, 3);
                }
            });

        return $count;
    }

    private function clear(UnitPeriod $unit, ImportBatch $batch, string $reason, ?int $actor, ?int $context): void
    {
        if ($batch->status === 'FAILED') {
            return;
        }

        $rows = ImportRow::query()->where('import_batch_id', $batch->id)->whereNotNull('normalized_payload')->update(['normalized_payload' => null]);
        $batch->forceFill(['status' => 'FAILED', 'summary' => [...($batch->summary ?? []), 'retention_reason' => $reason]])->save();
        $this->audit->academic('academic.import_'.strtolower($reason), 'import_batch', $batch->id, $actor, $context, $unit, ['purged' => $rows]);
    }

    private function ensureLocal(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new AuthorizationException;
        }
    }
}
