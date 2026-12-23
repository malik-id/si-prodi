<?php

namespace App\Models;

use App\Enums\UnitType;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class OrganizationalUnit extends Model
{
    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'unit_type' => UnitType::class,
        ];
    }

    public function university(): BelongsTo
    {
        return $this->belongsTo(University::class);
    }

    public function hierarchyHistory(): HasMany
    {
        return $this->hasMany(UnitHierarchyHistory::class, 'unit_id');
    }

    public function profileVersions(): HasMany
    {
        return $this->hasMany(UnitProfileVersion::class, 'unit_id');
    }

    public function officials(): HasMany
    {
        return $this->hasMany(UnitOfficial::class, 'unit_id');
    }

    public function parentAt(CarbonInterface $at): ?self
    {
        $instant = Carbon::instance($at)->utc()->format('Y-m-d H:i:s.u');

        return $this->hierarchyHistory()
            ->where('valid_from', '<=', $instant)
            ->where(function ($query) use ($instant) {
                $query->whereNull('valid_to')->orWhere('valid_to', '>', $instant);
            })
            ->orderByDesc('valid_from')
            ->first()?->parentUnit;
    }
}
