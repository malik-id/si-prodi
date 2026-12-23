<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UnitHierarchyHistory extends Model
{
    protected $table = 'unit_hierarchy_history';

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected function casts(): array
    {
        return [
            'valid_from' => 'immutable_datetime',
            'valid_to' => 'immutable_datetime',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(OrganizationalUnit::class);
    }

    public function parentUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationalUnit::class, 'parent_unit_id');
    }
}
