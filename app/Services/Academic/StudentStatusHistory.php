<?php

namespace App\Services\Academic;

use App\Models\StudentSemesterRecord;
use App\Models\StudentStatusCorrection;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

class StudentStatusHistory
{
    public function effective(StudentSemesterRecord $record, CarbonInterface $cutoff): string
    {
        return StudentStatusCorrection::query()
            ->where('student_semester_record_id', $record->id)
            ->where('recorded_at', '<=', $cutoff->copy()->utc()->format('Y-m-d H:i:s.u'))
            ->orderByDesc('recorded_at')->orderByDesc('id')->value('new_status') ?? $record->status;
    }

    /**
     * Use the same expression for grouped counts and detail rows. The
     * original semester fact is never updated.
     */
    public function withEffectiveStatus(Builder $query, CarbonInterface $cutoff): Builder
    {
        return $query->selectRaw(
            'COALESCE((SELECT c.new_status FROM student_status_corrections c WHERE c.student_semester_record_id = student_semester_records.id AND c.recorded_at <= ? ORDER BY c.recorded_at DESC, c.id DESC LIMIT 1), student_semester_records.status) AS effective_status',
            [$cutoff->copy()->utc()->format('Y-m-d H:i:s.u')],
        );
    }
}
