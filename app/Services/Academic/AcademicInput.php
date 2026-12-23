<?php

namespace App\Services\Academic;

use App\Enums\EntryPath;
use App\Enums\StudentStatus;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AcademicInput
{
    public static function code(mixed $value, string $field = 'code'): string
    {
        $data = Validator::make([$field => $value], [
            $field => ['required', 'string', 'max:191', 'regex:/\A[A-Za-z0-9][A-Za-z0-9._-]*\z/'],
        ])->validate();

        return strtoupper($data[$field]);
    }

    public static function student(array $input): array
    {
        $data = Validator::make($input, [
            'nim' => ['required', 'string', 'max:191', 'regex:/\A[A-Za-z0-9][A-Za-z0-9._-]*\z/'],
            'name' => ['required', 'string', 'max:191'],
            'cohort_year' => ['required', 'integer', 'between:1900,2199'],
            'entry_path' => ['required', Rule::enum(EntryPath::class)],
            'curriculum_code' => ['nullable', 'string', 'max:191', 'regex:/\A[A-Za-z0-9][A-Za-z0-9._-]*\z/'],
            'status' => ['required', Rule::enum(StudentStatus::class)],
        ])->validate();

        $data['nim'] = strtoupper($data['nim']);
        $data['name'] = trim($data['name']);
        $data['cohort_year'] = (int) $data['cohort_year'];
        $data['curriculum_code'] = empty($data['curriculum_code']) ? null : strtoupper($data['curriculum_code']);

        if ($data['name'] === '') {
            throw ValidationException::withMessages(['name' => 'Nama tidak boleh kosong.']);
        }

        return $data;
    }
}
