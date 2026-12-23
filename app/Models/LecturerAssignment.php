<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LecturerAssignment extends Model
{
    protected $table = 'lecturer_assignments';

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected function casts(): array
    {
        return [
            'qualification_snapshot' => 'array',
        ];
    }
}
