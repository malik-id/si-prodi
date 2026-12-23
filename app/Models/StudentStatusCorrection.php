<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentStatusCorrection extends Model
{
    public $timestamps = false;

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected function casts(): array
    {
        return ['recorded_at' => 'immutable_datetime'];
    }
}
