<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Shift extends Model
{
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'id',
        'employeeId',
        'date',
        'startTime',
        'endTime',
        'status',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employeeId', 'id');
    }

    public function registrations()
    {
        return $this->hasMany(ShiftRegistration::class, 'shift_id', 'id');
    }
}
