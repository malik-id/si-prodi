<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class University extends Model
{
    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function units(): HasMany
    {
        return $this->hasMany(OrganizationalUnit::class);
    }
}
