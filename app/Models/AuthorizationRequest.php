<?php

namespace App\Models;

use App\Enums\AuthorizationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuthorizationRequest extends Model
{
    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected function casts(): array
    {
        return [
            'status' => AuthorizationStatus::class,
            'decided_at' => 'immutable_datetime',
        ];
    }

    public function unitPeriod(): BelongsTo
    {
        return $this->belongsTo(UnitPeriod::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decisionAssignment(): BelongsTo
    {
        return $this->belongsTo(UserRoleAssignment::class, 'decided_assignment_id');
    }
}
