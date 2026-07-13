<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Timekeeping extends Model
{
    protected $table = 'timekeepings';

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'id',
        'employeeId',
        'checkInTime',
        'checkOutTime',
        'actualHours',
        'notes',
    ];

    protected $casts = [
        'checkInTime' => 'datetime',
        'checkOutTime' => 'datetime',
        'actualHours' => 'double',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employeeId', 'id');
    }
}
