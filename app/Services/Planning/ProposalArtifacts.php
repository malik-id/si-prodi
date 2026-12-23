<?php

namespace App\Services\Planning;

use App\Models\UnitPeriod;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use stdClass;
use Symfony\Component\Process\Process;
use Throwable;

/** Internal service. Business callers must hold the authorized workflow guard. */
class ProposalArtifacts
{
    private const FORMATS = ['DOCX', 'PDF'];

    private const MAX_BYTES = 10485760;

    public function __construct(private ProposalSnapshot $snapshots) {}

    public function start(stdClass $version, UnitPeriod $unit): ?array
    {
        $snapshot = $this->snapshot($version, $unit);
        $rows = $this->rows($snapshot->id)->lockForUpdate()->get()->keyBy('format');

        if ($rows->contains('status', 'READY')) {
            $this->verifiedPair($version, $unit);

            return null;
        }

        if ($rows->contains(fn ($row) => $row->status === 'RUNNING' && $row->updated_at > now('UTC')->subMinutes(5)->format('Y-m-d H:i:s.u'))) {
            $this->reject('Pembuatan berkas masih berlangsung; muat ulang status.');
        }

        $attempts = [];

        foreach (self::FORMATS as $format) {
            $previous = $rows->get($format);
            $attempts[$format] = (int) ($previous?->attempts ?? 0) + 1;
            DB::table('report_artifacts')->updateOrInsert([
                'snapshot_id' => $snapshot->id, 'format' => $format, 'purpose' => 'FINAL',
            ], [
                'status' => 'RUNNING', 'attempts' => $attempts[$format],
                'storage_key' => null, 'sha256' => null, 'size_bytes' => null, 'last_error' => null, 'ready_at' => null,
                'updated_at' => now('UTC')->format('Y-m-d H:i:s.u'),
            ]);
        }

        return ['snapshot_id' => $snapshot->id, 'snapshot_sha' => $snapshot->sha256, 'attempts' => $attempts, 'payload' => $snapshot->payload];
    }

    /** Render outside the university/period transaction. Input is frozen JSON. */
    public function render(array $job): array
    {
        $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'siprodi-proposal-'.Str::uuid();

        if (! mkdir($directory, 0700)) {
            $this->reject('Ruang kerja renderer tidak tersedia.');
        }

        try {
            $input = $directory.DIRECTORY_SEPARATOR.'snapshot.json';
            if (file_put_contents($input, $job['payload'], LOCK_EX) === false || ! chmod($input, 0600)) {
                $this->reject('Snapshot tidak dapat disiapkan.');
            }

            $process = new Process([
                config('siprodi.renderer_python'), base_path('scripts/render_proposal.py'), $input, $directory,
            ], $directory, ['HOME' => $directory, 'TMPDIR' => $directory]);
            $process->setTimeout(160);
            $process->mustRun();
            $outputs = [];

            foreach (self::FORMATS as $format) {
                $path = $directory.DIRECTORY_SEPARATOR.'proposal.'.strtolower($format);
                $size = is_file($path) ? filesize($path) : false;

                if (! $size || $size > self::MAX_BYTES) {
                    $this->reject('Berkas hasil render tidak tersedia atau melebihi batas.');
                }

                $bytes = file_get_contents($path);

                if ($bytes === false || ! $this->magic($format, $bytes)) {
                    $this->reject('Format hasil render tidak valid.');
                }

                $outputs[$format] = $bytes;
            }

            return $outputs;
        } catch (Throwable) {
            // Do not expose subprocess output, filesystem paths or snapshot contents.
            $this->reject('Render atau validasi otomatis gagal. Periksa instalasi renderer dan isi snapshot.');
        } finally {
            File::deleteDirectory($directory);
        }
    }

    /** Recheck the attempt and snapshot in a second authorized transaction. */
    public function complete(stdClass $version, UnitPeriod $unit, array $job, array $outputs): void
    {
        $snapshot = $this->snapshot($version, $unit);
        $rows = $this->attempt($snapshot, $job);
        $disk = Storage::disk('private');

        foreach (self::FORMATS as $format) {
            $bytes = $outputs[$format] ?? '';

            if (! $this->magic($format, $bytes) || strlen($bytes) > self::MAX_BYTES) {
                $this->reject('Pasangan berkas tidak lengkap atau tidak valid.');
            }

            $sha = hash('sha256', $bytes);
            $key = $this->key($snapshot->id, $format, $sha);

            // Content-addressed paths are immutable; never overwrite existing bytes.
            if (! $disk->exists($key) && ! $disk->put($key, $bytes)) {
                $this->reject('Penyimpanan privat gagal.');
            }

            if ($disk->size($key) !== strlen($bytes) || ! hash_equals($sha, hash('sha256', $disk->get($key)))) {
                $this->reject('Hash berkas tersimpan berbeda.');
            }

            DB::table('report_artifacts')->where('id', $rows[$format]->id)->update([
                'status' => 'READY', 'storage_key' => $key, 'sha256' => $sha, 'size_bytes' => strlen($bytes),
                'ready_at' => now('UTC')->format('Y-m-d H:i:s.u'), 'last_error' => null,
            ]);
        }
    }

    public function fail(stdClass $version, UnitPeriod $unit, array $job): void
    {
        $snapshot = $this->snapshot($version, $unit);
        $rows = $this->attempt($snapshot, $job);

        DB::table('report_artifacts')->whereIn('id', $rows->pluck('id'))->update([
            'status' => 'FAILED', 'last_error' => 'Render atau penyimpanan gagal; percobaan ulang diperlukan.',
        ]);
    }

    public function status(stdClass $version, UnitPeriod $unit): array
    {
        $snapshot = $this->snapshot($version, $unit);
        $rows = $this->rows($snapshot->id)->orderBy('format')->get();
        $token = null;
        $error = null;

        if ($rows->contains('status', 'READY')) {
            try {
                $token = $this->verifiedPair($version, $unit)['token'];
            } catch (ValidationException) {
                $error = 'Berkas READY tidak lolos verifikasi; persetujuan diblokir.';
            }
        }

        return ['rows' => $rows, 'token' => $token, 'error' => $error];
    }

    /** Called again at final commit and before every artifact download. */
    public function verifiedPair(stdClass $version, UnitPeriod $unit): array
    {
        $snapshot = $this->snapshot($version, $unit);
        $rows = $this->rows($snapshot->id)->get()->keyBy('format');
        $disk = Storage::disk('private');
        $files = [];
        $hashes = [$snapshot->sha256];

        foreach (self::FORMATS as $format) {
            $row = $rows->get($format);
            if (! $row || $row->status !== 'READY' || ! $row->ready_at
                || ! is_string($row->sha256) || ! preg_match('/\A[a-f0-9]{64}\z/', $row->sha256)
                || $row->storage_key !== $this->key($snapshot->id, $format, $row->sha256)
                || $row->size_bytes < 1 || $row->size_bytes > self::MAX_BYTES) {
                $this->reject('DOCX dan PDF READY yang sah wajib tersedia.');
            }

            try {
                if (! $disk->exists($row->storage_key) || $disk->size($row->storage_key) !== $row->size_bytes) {
                    $this->reject('Berkas tidak tersedia atau ukurannya berubah.');
                }

                $bytes = $disk->get($row->storage_key);

                if (! is_string($bytes) || ! $this->magic($format, $bytes) || ! hash_equals($row->sha256, hash('sha256', $bytes))) {
                    $this->reject('Hash artefak tidak sesuai.');
                }
            } catch (Throwable) {
                $this->reject('Berkas privat tidak lolos verifikasi.');
            }

            $hashes[] = $row->sha256;
            $files[$format] = $bytes;
        }

        return ['token' => hash('sha256', implode(':', $hashes)), 'files' => $files];
    }

    private function snapshot(stdClass $version, UnitPeriod $unit): stdClass
    {
        $this->snapshots->read($version, $unit);

        return DB::table('document_snapshots')->where('document_version_id', $version->id)->sole();
    }

    private function rows(int $snapshotId): Builder
    {
        return DB::table('report_artifacts')->where('snapshot_id', $snapshotId)->where('purpose', 'FINAL');
    }

    private function attempt(stdClass $snapshot, array $job): Collection
    {
        $rows = $this->rows($snapshot->id)->lockForUpdate()->get()->keyBy('format');

        if ($snapshot->id !== $job['snapshot_id'] || ! hash_equals($snapshot->sha256, $job['snapshot_sha'])) {
            $this->reject('Snapshot atau percobaan render sudah berubah.');
        }

        foreach (self::FORMATS as $format) {
            $row = $rows->get($format);

            if (! $row || $row->status !== 'RUNNING' || $row->attempts !== $job['attempts'][$format]) {
                $this->reject('Percobaan render sudah tidak berlaku.');
            }
        }

        return $rows;
    }

    private function key(int $snapshotId, string $format, string $sha): string
    {
        return 'proposals/snapshot-'.$snapshotId.'/'.$sha.'.'.strtolower($format);
    }

    private function magic(string $format, string $bytes): bool
    {
        return match ($format) {
            'DOCX' => str_starts_with($bytes, "PK\x03\x04"),
            'PDF' => str_starts_with($bytes, '%PDF-'),
            default => false,
        };
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['artifacts' => $message]);
    }
}
