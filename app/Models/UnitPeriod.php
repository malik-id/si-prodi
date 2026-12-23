<?php

namespace App\Models;

use App\Enums\PeriodStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UnitPeriod extends Model
{
    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected function casts(): array
    {
        return [
            'requires_proposal' => 'boolean',
            'requires_report' => 'boolean',
            'status' => PeriodStatus::class,
        ];
    }

    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(OrganizationalUnit::class, 'unit_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_unit_period_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_unit_period_id');
    }

    public function authorizationRequests(): HasMany
    {
        return $this->hasMany(AuthorizationRequest::class);
    }
}
