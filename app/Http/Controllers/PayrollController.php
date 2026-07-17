<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Timekeeping;
use App\Models\Setting;
use App\Models\PayrollMonthlyData;
use App\Models\SalaryAdvance;
use Illuminate\Http\Request;

class PayrollController extends Controller
{
    public function index(Request $request)
    {
        $year = $request->query('year') ? (int) $request->query('year') : now()->year;
        $month = $request->query('month') ? (int) $request->query('month') : now()->month;

        $prefix = sprintf('%04d-%02d', $year, $month);

        $employees = Employee::with(['timekeepings' => function($q) use ($prefix) {
            $q->where('checkInTime', 'like', $prefix . '%');
        }])->get();
        
        $defaultSalary = Setting::getValue('default_salary') ?: 25000;
        $now = now();
        $payrollReport = [];

        foreach ($employees as $emp) {
            $totalHours = 0;
            foreach ($emp->timekeepings as $tk) {
                $h = $tk->actualHours;
                if ($tk->checkOutTime === null && $tk->checkInTime) {
                    $h = round(abs($now->diffInSeconds($tk->checkInTime)) / 3600, 2);
                }
                $totalHours += $h;
            }
            
            $wage = $emp->hourlyWage > 0 ? $emp->hourlyWage : $defaultSalary;
            $basicSalary = $totalHours * $wage;
            
            // Get or create monthly data
            $monthlyData = PayrollMonthlyData::firstOrCreate(
                ['employeeId' => $emp->id, 'month' => $month, 'year' => $year],
                ['bonus' => 0, 'penalty' => 0, 'status' => 'unpaid']
            );

            // Calculate total advance for the month
            $totalAdvance = SalaryAdvance::where('employee_id', $emp->id)
                ->whereMonth('date', $month)
                ->whereYear('date', $year)
                ->where('status', 'approved')
                ->sum('amount');

            if ($emp->status === 'active' || $totalHours > 0 || $monthlyData->bonus > 0 || $monthlyData->penalty > 0 || $totalAdvance > 0) {
                $totalWage = $basicSalary + $monthlyData->bonus - $monthlyData->penalty - $totalAdvance;
                if ($totalWage < 0) $totalWage = 0; // Prevent negative salary
                
                $payrollReport[] = [
                    'employeeId' => $emp->id,
                    'name' => $emp->name,
                    'role' => $emp->role,
                    'hourlyWage' => $wage,
                    'totalHours' => round($totalHours, 2),
                    'basicSalary' => round($basicSalary),
                    'advance' => $totalAdvance,
                    'bonus' => $monthlyData->bonus,
                    'penalty' => $monthlyData->penalty,
                    'totalWage' => round($totalWage),
                    'shiftsCount' => $emp->timekeepings->whereNotNull('checkOutTime')->count(),
                    'status' => $emp->status,
                    'paymentStatus' => $monthlyData->status,
                    'paidAt' => $monthlyData->paidAt,
                ];
            }
        }

        return response()->json([
            'year' => $year,
            'month' => $month,
            'report' => $payrollReport,
        ]);
    }
    
    public function updateAdjustment(Request $request)
    {
        $request->validate([
            'employeeId' => 'required|string',
            'month' => 'required|integer',
            'year' => 'required|integer',
            'bonus' => 'nullable|numeric',
            'penalty' => 'nullable|numeric',
        ]);
        
        $monthlyData = PayrollMonthlyData::firstOrCreate(
            ['employeeId' => $request->employeeId, 'month' => $request->month, 'year' => $request->year]
        );
        
        if ($monthlyData->status === 'paid') {
            return response()->json(['error' => 'Không thể sửa lương đã thanh toán.'], 400);
        }
        
        if ($request->has('bonus')) $monthlyData->bonus = $request->bonus;
        if ($request->has('penalty')) $monthlyData->penalty = $request->penalty;
        
        $monthlyData->save();
        
        return response()->json(['message' => 'Cập nhật thành công', 'data' => $monthlyData]);
    }
    
    public function pay(Request $request)
    {
        $request->validate([
            'employeeId' => 'required|string',
            'month' => 'required|integer',
            'year' => 'required|integer',
        ]);
        
        $monthlyData = PayrollMonthlyData::firstOrCreate(
            ['employeeId' => $request->employeeId, 'month' => $request->month, 'year' => $request->year]
        );
        
        if ($monthlyData->status === 'paid') {
            return response()->json(['error' => 'Lương tháng này đã được thanh toán rồi.'], 400);
        }
        
        $monthlyData->status = 'paid';
        $monthlyData->paidAt = now();
        $monthlyData->save();
        
        return response()->json(['message' => 'Đã thanh toán thành công', 'data' => $monthlyData]);
    }
}
