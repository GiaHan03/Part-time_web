<?php

namespace App\Http\Controllers;

use App\Models\SalaryAdvance;
use App\Models\Employee;
use App\Models\Timekeeping;
use App\Models\Setting;
use Illuminate\Http\Request;

class SalaryAdvanceController extends Controller
{
    public function index(Request $request)
    {
        $year = $request->query('year') ? (int) $request->query('year') : now()->year;
        $month = $request->query('month') ? (int) $request->query('month') : now()->month;

        $advances = SalaryAdvance::with('employee')
            ->whereMonth('date', $month)
            ->whereYear('date', $year)
            ->orderBy('date', 'desc')
            ->get();

        return response()->json($advances);
    }

    /**
     * Tính tổng lương đã làm được của nhân viên trong tháng (chưa trừ ứng).
     */
    private function calcEarnedSalary(string $employeeId, int $month, int $year): float
    {
        $emp = Employee::find($employeeId);
        if (!$emp) return 0;

        $prefix = sprintf('%04d-%02d', $year, $month);
        $timekeepings = Timekeeping::where('employeeId', $employeeId)
            ->where('checkInTime', 'like', $prefix . '%')
            ->get();

        $totalHours = 0;
        $now = now();
        foreach ($timekeepings as $tk) {
            $h = $tk->actualHours;
            if ($tk->checkOutTime === null && $tk->checkInTime) {
                $h = round(abs($now->diffInSeconds($tk->checkInTime)) / 3600, 2);
            }
            $totalHours += $h;
        }

        $defaultSalary = Setting::getValue('default_salary') ?: 25000;
        $wage = $emp->hourlyWage > 0 ? $emp->hourlyWage : $defaultSalary;

        return $totalHours * $wage;
    }

    public function store(Request $request)
    {
        $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'amount'      => 'required|numeric|min:10000',
            'date'        => 'required|date',
            'reason'      => 'nullable|string|max:500',
        ]);

        $employeeId = $request->employee_id;
        $amount     = (float) $request->amount;
        $date       = $request->date;

        // Lấy tháng/năm từ ngày ứng
        $carbonDate = \Carbon\Carbon::parse($date);
        $month = (int) $carbonDate->month;
        $year  = (int) $carbonDate->year;

        // ── Quy tắc 1: Tối đa 2 lần / tháng (kể cả pending, approved) ──
        $advancesThisMonth = SalaryAdvance::where('employee_id', $employeeId)
            ->whereMonth('date', $month)
            ->whereYear('date', $year)
            ->whereIn('status', ['pending', 'approved'])
            ->count();

        if ($advancesThisMonth >= 2) {
            return response()->json([
                'message' => 'Nhân viên này đã đạt giới hạn 2 lần ứng lương trong tháng ' . $month . '/' . $year . '.',
            ], 422);
        }

        // ── Quy tắc 2: Mỗi lần không vượt quá 50% lương đã làm được ──
        $earnedSalary = $this->calcEarnedSalary($employeeId, $month, $year);
        $maxAllowed   = $earnedSalary * 0.5;

        if ($earnedSalary <= 0) {
            return response()->json([
                'message' => 'Nhân viên này chưa có giờ công ghi nhận trong tháng ' . $month . '/' . $year . ', không thể ứng lương.',
            ], 422);
        }

        if ($amount > $maxAllowed) {
            return response()->json([
                'message' => 'Số tiền ứng (' . number_format($amount, 0, ',', '.') . ' đ) vượt quá 50% lương đã làm được ('
                    . number_format($maxAllowed, 0, ',', '.') . ' đ / tổng ' . number_format($earnedSalary, 0, ',', '.') . ' đ).',
            ], 422);
        }

        $advance = SalaryAdvance::create([
            'employee_id' => $employeeId,
            'amount'      => $amount,
            'date'        => $date,
            'reason'      => $request->reason,
            'status'      => 'pending',
        ]);

        return response()->json([
            'message' => 'Yêu cầu ứng lương đã được tạo và đang chờ duyệt.',
            'data'    => $advance->load('employee'),
            'meta'    => [
                'earned_salary' => round($earnedSalary),
                'max_allowed'   => round($maxAllowed),
                'advances_this_month' => $advancesThisMonth + 1,
            ],
        ], 201);
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status'       => 'required|in:approved,rejected',
            'manager_note' => 'nullable|string|max:500',
        ]);

        $advance = SalaryAdvance::findOrFail($id);

        if ($advance->status !== 'pending') {
            return response()->json(['message' => 'Yêu cầu này đã được xử lý rồi.'], 422);
        }

        $advance->status       = $request->status;
        $advance->manager_note = $request->manager_note;
        $advance->save();

        $label = $request->status === 'approved' ? 'duyệt' : 'từ chối';
        return response()->json([
            'message' => 'Đã ' . $label . ' yêu cầu ứng lương.',
            'data'    => $advance->load('employee'),
        ]);
    }
}
