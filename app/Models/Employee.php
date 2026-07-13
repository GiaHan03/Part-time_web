<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'id',
        'name',
        'phone',
        'role',
        'hourlyWage',
        'status',
    ];

    public function shifts(): HasMany
    {
        return $this->hasMany(Shift::class, 'employeeId', 'id');
    }

    public function timekeepings(): HasMany
    {
        return $this->hasMany(Timekeeping::class, 'employeeId', 'id');
    }
}
