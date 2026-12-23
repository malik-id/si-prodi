<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentSemesterRecord extends Model
{
    protected $table = 'student_semester_records';

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected function casts(): array
    {
        return [
            'observed_at' => 'immutable_datetime',
        ];
    }
}
