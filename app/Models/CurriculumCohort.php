<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CurriculumCohort extends Model
{
    protected $table = 'curriculum_cohorts';

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected function casts(): array
    {
        return [
            'cohort_year' => 'integer',
        ];
    }
}
