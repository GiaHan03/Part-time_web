<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Shift;
use App\Models\Timekeeping;
use App\Models\Setting;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function stats()
    {
        $todayStr = now()->format('Y-m-d');
        $currentMonthPrefix = now()->format('Y-m');

        $totalEmployees = Employee::where('status', 'active')->count();
        $todayShifts = Shift::where('date', $todayStr)->count();
        $activeCheckins = Timekeeping::whereNull('checkOutTime')->count();

        $monthlyRecords = Timekeeping::with('employee')
            ->where('checkInTime', 'like', $currentMonthPrefix . '%')
            ->get();

        $defaultSalary = Setting::getValue('default_salary') ?: 25000;
        $now = now();

        $totalHoursWorked = 0;
        $estimatedPayroll = 0;
        $employeeHours = [];

        foreach ($monthlyRecords as $r) {
            $emp = $r->employee;
            if ($emp) {
                $hours = $r->actualHours;
                if ($r->checkOutTime === null && $r->checkInTime) {
                    $hours = round(abs($now->diffInSeconds($r->checkInTime)) / 3600, 2);
                }
                
                $totalHoursWorked += $hours;
                
                $wage = $emp->hourlyWage > 0 ? $emp->hourlyWage : $defaultSalary;
                $estimatedPayroll += ($hours * $wage);
                
                if (!isset($employeeHours[$emp->id])) {
                    $employeeHours[$emp->id] = [
                        'name' => $emp->name,
                        'role' => $emp->role,
                        'hours' => 0
                    ];
                }
                $employeeHours[$emp->id]['hours'] += $hours;
            }
        }

        usort($employeeHours, function($a, $b) {
            return $b['hours'] <=> $a['hours'];
        });
        $topEmployees = array_slice($employeeHours, 0, 3);

        $todaySchedule = Shift::with('employee')
            ->where('date', $todayStr)
            ->orderBy('startTime')
            ->get();

        $recentCheckins = Timekeeping::with('employee')
            ->orderBy('id', 'desc')
            ->limit(5)
            ->get();

        $daysInVietnamese = [
            'Monday' => 'T2', 'Tuesday' => 'T3', 'Wednesday' => 'T4',
            'Thursday' => 'T5', 'Friday' => 'T6', 'Saturday' => 'T7', 'Sunday' => 'CN',
        ];
        
        $weeklyHoursChart = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = now()->subDays($i)->format('Y-m-d');
            $enLabel = now()->subDays($i)->format('l');
            $label = $daysInVietnamese[$enLabel] ?? $enLabel;
            
            $dayRecords = Timekeeping::where('checkInTime', 'like', $d . '%')->get();
            
            $dayHours = 0;
            foreach ($dayRecords as $dr) {
                $h = $dr->actualHours;
                if ($dr->checkOutTime === null && $dr->checkInTime) {
                    $h = round(abs($now->diffInSeconds($dr->checkInTime)) / 3600, 2);
                }
                $dayHours += $h;
            }
                
            $weeklyHoursChart[] = [
                'date' => $d,
                'label' => $label,
                'hours' => round($dayHours, 1)
            ];
        }

        $payrollChart = [];
        for ($i = 3; $i >= 0; $i--) {
            $mPrefix = now()->subMonths($i)->format('Y-m');
            $mLabel = 'Th' . now()->subMonths($i)->format('n');
            
            $mRecords = Timekeeping::with('employee')
                ->where('checkInTime', 'like', $mPrefix . '%')
                ->get();
                
            $mPayroll = 0;
            foreach ($mRecords as $r) {
                $emp = $r->employee;
                if ($emp) {
                    $h = $r->actualHours;
                    if ($r->checkOutTime === null && $r->checkInTime) {
                        $h = round(abs($now->diffInSeconds($r->checkInTime)) / 3600, 2);
                    }
                    $wage = $emp->hourlyWage > 0 ? $emp->hourlyWage : $defaultSalary;
                    $mPayroll += ($h * $wage);
                }
            }
            
            $payrollChart[] = [
                'label' => $mLabel,
                'value' => round($mPayroll)
            ];
        }

        return response()->json([
            'totalEmployees' => $totalEmployees,
            'todayShifts' => $todayShifts,
            'activeCheckins' => $activeCheckins,
            'totalHoursWorked' => round($totalHoursWorked, 1),
            'estimatedPayroll' => round($estimatedPayroll),
            'topEmployees' => $topEmployees,
            'todaySchedule' => $todaySchedule,
            'recentCheckins' => $recentCheckins,
            'weeklyHoursChart' => $weeklyHoursChart,
            'payrollChart' => $payrollChart,
        ]);
    }
}
