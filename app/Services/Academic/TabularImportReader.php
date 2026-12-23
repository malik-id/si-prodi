<?php

namespace App\Services\Academic;

use App\Enums\AcademicImportDataset;
use Illuminate\Validation\ValidationException;
use OpenSpout\Common\Entity\Cell\ErrorCell;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Reader\XLSX\Reader;
use SplFileObject;
use Throwable;
use ZipArchive;

/**
 * Data-only, bounded reader. No evaluation of formulas or external references.
 */
class TabularImportReader
{
    public const MAX_ROWS = 250;

    private const MAX_BYTES = 524288;

    public function read(string $path, AcademicImportDataset $dataset, string $format): array
    {
        $size = is_file($path) ? filesize($path) : false;

        if ($size === false || $size === 0 || $size > self::MAX_BYTES) {
            $this->reject('File wajib berisi data dan maksimum 512 KiB.');
        }

        $rows = match ($format) {
            'csv' => $this->csv($path, $dataset->headers()),
            'xlsx' => $this->xlsx($path, $dataset->headers()),
            default => $this->reject('Format hanya CSV atau XLSX.'),
        };

        if ($rows === []) {
            $this->reject('File tidak berisi baris data.');
        }

        return $rows;
    }

    private function csv(string $path, array $headers): array
    {
        $bytes = file_get_contents($path);

        if ($bytes === false || str_contains($bytes, "\0") || ! mb_check_encoding($bytes, 'UTF-8')) {
            $this->reject('Gunakan CSV UTF-8 yang valid.');
        }

        $file = new SplFileObject($path, 'r');
        $file->setCsvControl(',', '"', '');
        $header = $file->fgetcsv();

        if (is_string($header[0] ?? null)) {
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
        }

        $this->header($header, $headers);
        $rows = [];
        $number = 1;

        while (! $file->eof()) {
            $values = $file->fgetcsv();
            $number++;

            if ($values === [null] || $values === false) {
                continue;
            }

            $this->append($rows, $number, $values, $headers);
        }

        return $rows;
    }

    private function xlsx(string $path, array $headers): array
    {
        if (! class_exists(Reader::class)) {
            $this->reject('Pembaca XLSX belum terpasang pada instalasi ini.');
        }

        $this->inspectArchive($path);
        $reader = new Reader;
        $opened = false;

        try {
            $reader->open($path);
            $opened = true;
            $rows = [];
            $sheets = 0;
            $hasHeader = false;

            foreach ($reader->getSheetIterator() as $sheet) {
                if (++$sheets !== 1) {
                    $this->reject('Gunakan satu worksheet data per file.');
                }

                $number = 0;

                foreach ($sheet->getRowIterator() as $row) {
                    $number++;
                    $values = [];

                    // OpenSpout 5 exposes a readonly sparse cell array. Bound
                    // the dense projection to expected columns before reading.
                    $width = $row->getNumCells();

                    if ($width > count($headers)) {
                        if (! $hasHeader) {
                            $this->header([], $headers);
                        }

                        $this->append($rows, $number, [], $headers);

                        continue;
                    }

                    for ($column = 0; $column < $width; $column++) {
                        $values[] = ($row->cells[$column] ?? null)?->getValue();
                    }

                    $unsafe = false;

                    foreach ($row->cells as $cell) {
                        if ($cell instanceof FormulaCell || $cell instanceof ErrorCell) {
                            $unsafe = true;
                        }
                    }

                    if (! $hasHeader) {
                        if ($unsafe) {
                            $this->reject('Header tidak boleh berisi formula atau error.');
                        }

                        $this->header($values, $headers);
                        $hasHeader = true;

                        continue;
                    }

                    if ($row->isEmpty()) {
                        continue;
                    }

                    // Blank trailing cells can be omitted in XLSX.
                    $values = array_pad($values, count($headers), null);
                    $this->append($rows, $number, $values, $headers, $unsafe);
                }
            }

            if (! $hasHeader) {
                $this->reject('Header worksheet tidak ditemukan.');
            }

            return $rows;
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable) {
            // Parser exceptions can contain raw cell values or file paths.
            $this->reject('Workbook tidak dapat dibaca sebagai XLSX yang didukung.');
        } finally {
            if ($opened) {
                $reader->close();
            }
        }
    }

    private function inspectArchive(string $path): void
    {
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            $this->reject('Arsip XLSX tidak valid.');
        }

        try {
            if ($zip->numFiles > 128 || $zip->locateName('xl/workbook.xml') === false || $zip->locateName('[Content_Types].xml') === false) {
                $this->reject('Struktur workbook tidak didukung.');
            }

            $total = 0;
            $seen = [];

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                $name = $stat['name'] ?? '';
                $size = $stat['size'] ?? -1;

                if ($name === '' || isset($seen[$name]) || str_contains($name, '\\') || str_contains($name, ':')
                    || str_starts_with($name, '/') || in_array('..', explode('/', $name), true)
                    || $size < 0 || $size > 2097152 || ($total += $size) > 8388608
                    || preg_match('/(?:vbaProject|externalLinks|embeddings|activeX|oleObject)/i', $name)) {
                    $this->reject('Workbook melebihi batas struktur aman atau memiliki konten aktif.');
                }

                $seen[$name] = true;

                if (preg_match('/\.(xml|rels)$/i', $name)) {
                    $xml = $zip->getFromIndex($i, 2097153);

                    if ($xml === false || strlen($xml) !== $size || ! mb_check_encoding($xml, 'UTF-8')
                        || str_contains($xml, "\0") || preg_match('/<!\s*(DOCTYPE|ENTITY)|TargetMode\s*=\s*["\x27]External["\x27]/i', $xml)) {
                        $this->reject('Workbook mengandung XML atau referensi eksternal yang tidak didukung.');
                    }
                }
            }
        } finally {
            $zip->close();
        }
    }

    private function header(array|false $values, array $headers): void
    {
        if ($values !== $headers) {
            $this->reject('Header harus tepat: '.implode(',', $headers));
        }
    }

    private function append(array &$rows, int $number, array $values, array $headers, bool $unsafe = false): void
    {
        if (count($rows) >= self::MAX_ROWS) {
            $this->reject('Maksimum 250 baris data per batch.');
        }

        $error = $unsafe ? 'Formula atau error cell tidak diizinkan.' : null;

        if (count($values) !== count($headers)) {
            $error = 'Jumlah kolom tidak sesuai header.';
        }

        $data = [];

        if ($error === null) {
            foreach ($headers as $index => $field) {
                $value = $values[$index];

                if ($value === null || is_string($value)) {
                    $data[$field] = trim((string) $value);
                } elseif (is_int($value) && in_array($field, ['cohort_year', 'effective_year'], true)) {
                    $data[$field] = (string) $value;
                } else {
                    $error = 'Tipe sel tidak sesuai; kode, NIM dan NIDN harus berupa teks.';

                    break;
                }
            }
        }

        $rows[] = ['number' => $number, 'data' => $error === null ? $data : null, 'error' => $error];
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
