<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayrollMonthlyData extends Model
{
    protected $table = 'payroll_monthly_data';

    protected $fillable = [
        'employeeId',
        'month',
        'year',
        'allowance',
        'bonus',
        'penalty',
        'status',
        'paidAt',
    ];

    protected $casts = [
        'allowance' => 'double',
        'bonus' => 'double',
        'penalty' => 'double',
        'paidAt' => 'datetime',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employeeId', 'id');
    }
}
