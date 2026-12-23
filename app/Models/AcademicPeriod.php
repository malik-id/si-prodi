<?php

namespace App\Models;

use App\Enums\AcademicSemester;
use App\Enums\PeriodStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicPeriod extends Model
{
    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected function casts(): array
    {
        return [
            'start_year' => 'integer',
            'semester' => AcademicSemester::class,
            'status' => PeriodStatus::class,
            'start_date' => 'immutable_date',
            'end_date' => 'immutable_date',
            'proposal_due_at' => 'immutable_datetime',
            'report_due_at' => 'immutable_datetime',
        ];
    }

    public function university(): BelongsTo
    {
        return $this->belongsTo(University::class);
    }

    public function unitPeriods(): HasMany
    {
        return $this->hasMany(UnitPeriod::class);
    }

    public function label(): string
    {
        return $this->start_year.'/'.($this->start_year + 1).' — '.$this->semester->label();
    }

    public function deadlinePassed(string $kind, CarbonInterface $at): bool
    {
        $deadline = match ($kind) {
            'PROPOSAL' => $this->proposal_due_at,
            'LPJ' => $this->report_due_at,
            default => throw new \InvalidArgumentException('Unknown document type.'),
        };

        return $deadline !== null && $at->greaterThan($deadline);
    }
}
