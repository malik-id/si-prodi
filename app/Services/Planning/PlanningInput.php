<?php

namespace App\Services\Planning;

use App\Models\UnitPeriod;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PlanningInput
{
    public static function narrative(array $input): array
    {
        $keys = ['background', 'objectives', 'academic_context', 'support', 'closing'];
        $data = Validator::make($input, array_fill_keys($keys, ['nullable', 'string', 'max:12000']))->validate();

        return array_map(fn ($key) => trim((string) ($data[$key] ?? '')), array_combine($keys, $keys));
    }

    public static function program(UnitPeriod $unit, array $input): array
    {
        // Ignore completely empty form rows, not partially completed rows.
        foreach (['schedules', 'targets', 'participants', 'pics'] as $key) {
            if (isset($input[$key]) && is_array($input[$key])) {
                $input[$key] = array_values(array_filter($input[$key], fn ($row) => ! is_array($row) || collect($row)->contains(fn ($value) => $value !== null && $value !== '')));
            }
        }

        $data = Validator::make($input, [
            'code' => ['required', 'string', 'max:60', 'regex:/\A[A-Za-z0-9][A-Za-z0-9._-]*\z/'],
            'category_id' => ['required', 'integer', 'min:1'],
            'title' => ['required', 'string', 'max:191'],
            'background' => ['nullable', 'string', 'max:12000'],
            'objective' => ['required', 'string', 'max:12000'],
            'priority' => ['required', Rule::in(['LOW', 'MEDIUM', 'HIGH'])],
            'planned_output' => ['required', 'string', 'max:12000'],
            'support_needed' => ['nullable', 'string', 'max:12000'],
            'schedules' => ['nullable', 'array', 'max:20'],
            'schedules.*' => ['array:start_date,end_date,description'],
            'schedules.*.start_date' => ['required', 'date_format:Y-m-d'],
            'schedules.*.end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:schedules.*.start_date'],
            'schedules.*.description' => ['nullable', 'string', 'max:191'],
            'targets' => ['nullable', 'array', 'max:20'],
            'targets.*' => ['array:label,target_value,unit,target_text'],
            'targets.*.label' => ['required', 'string', 'max:191'],
            'targets.*.target_value' => ['nullable', 'regex:/\A\d{1,14}(?:\.\d{1,4})?\z/'],
            'targets.*.unit' => ['nullable', 'string', 'max:191'],
            'targets.*.target_text' => ['nullable', 'string', 'max:4000'],
            'participants' => ['nullable', 'array', 'max:20'],
            'participants.*' => ['array:unit_period_id,planned_contribution'],
            'participants.*.unit_period_id' => ['required', 'integer', 'min:1', 'distinct'],
            'participants.*.planned_contribution' => ['required', 'string', 'max:4000'],
            'pics' => ['nullable', 'array', 'max:20'],
            'pics.*' => ['array:user_id,unit_period_id,responsibility'],
            'pics.*.user_id' => ['required', 'integer', 'min:1'],
            'pics.*.unit_period_id' => ['required', 'integer', 'min:1'],
            'pics.*.responsibility' => ['required', 'string', 'max:191'],
        ])->validate();

        $data['code'] = strtoupper($data['code']);

        foreach (['title', 'objective', 'planned_output'] as $field) {
            $data[$field] = trim($data[$field]);

            if ($data[$field] === '') {
                self::reject($field, 'Kolom wajib tidak boleh kosong.');
            }
        }

        foreach ($data['schedules'] ?? [] as $schedule) {
            if ($schedule['start_date'] < $unit->academicPeriod->start_date->format('Y-m-d')
                || $schedule['end_date'] > $unit->academicPeriod->end_date->format('Y-m-d')) {
                self::reject('schedules', 'Jadwal harus berada dalam rentang kalender akademik.');
            }
        }

        foreach ($data['targets'] ?? [] as $target) {
            $quantitative = isset($target['target_value']) && $target['target_value'] !== '';
            $qualitative = trim((string) ($target['target_text'] ?? '')) !== '';
            $hasUnit = trim((string) ($target['unit'] ?? '')) !== '';

            if ($quantitative === $qualitative || ($quantitative && ! $hasUnit) || (! $quantitative && $hasUnit)) {
                self::reject('targets', 'Isi target numerik beserta satuan, atau target naratif; jangan keduanya.');
            }
        }

        return $data;
    }

    private static function reject(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
