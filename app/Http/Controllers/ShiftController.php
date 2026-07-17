<?php

namespace App\Http\Controllers;

use App\Models\Shift;
use App\Models\ShiftRegistration;
use Illuminate\Http\Request;

class ShiftController extends Controller
{
    public function index(Request $request)
    {
        $startDate = $request->query('startDate');
        $endDate = $request->query('endDate');
        
        $query = Shift::with('employee');
        
        if ($startDate && $endDate) {
            $query->whereBetween('date', [$startDate, $endDate]);
        }

        // Return shifts with employeeName and role attached
        $shifts = $query->get()->map(function ($shift) {
            $shiftArray = $shift->toArray();
            $shiftArray['employeeName'] = $shift->employee ? $shift->employee->name : 'Ca mở (Chưa phân công)';
            $shiftArray['role'] = $shift->employee ? $shift->employee->role : '';
            unset($shiftArray['employee']); // keep clean json structure
            return $shiftArray;
        });

        return response()->json($shifts);
    }

    public function timetableStats(Request $request)
    {
        $startDate = $request->query('startDate');
        $endDate = $request->query('endDate');

        // We count approved and pending registrations per slot
        $query = ShiftRegistration::selectRaw('date, startTime, endTime, count(*) as count, sum(case when status="approved" then 1 else 0 end) as approved_count')
            ->whereIn('status', ['pending', 'approved']);
            
        if ($startDate && $endDate) {
            $query->whereBetween('date', [$startDate, $endDate]);
        }
        
        $stats = $query->groupBy('date', 'startTime', 'endTime')->get();

        return response()->json($stats);
    }

    public function store(Request $request)
    {
        $request->validate([
            'employeeId' => 'nullable|string',
            'date' => 'required|date',
            'startTime' => 'required|date_format:H:i',
            'endTime' => 'required|date_format:H:i|after:startTime',
        ]);

        $dateStr = $request->date;
        $dayOfWeek = date('w', strtotime($dateStr));
        $maxSlots = ($dayOfWeek == 0 || $dayOfWeek == 6) ? 7 : 5;
        $currentCount = Shift::where('date', $dateStr)
            ->where('startTime', $request->startTime)
            ->where('endTime', $request->endTime)
            ->count();
            
        if ($currentCount >= $maxSlots) {
            return response()->json(['error' => 'Ca này đã đầy, không thể thêm!'], 400);
        }

        if ($request->employeeId) {
            $conflict = Shift::where('employeeId', $request->employeeId)
                ->where('date', $request->date)
                ->where(function ($query) use ($request) {
                    $query->where('startTime', '<', $request->endTime)
                          ->where('endTime', '>', $request->startTime);
                })
                ->first();

            if ($conflict) {
                return response()->json(['error' => 'Trùng lịch! Nhân viên đã có ca từ ' . $conflict->startTime . ' đến ' . $conflict->endTime . '.'], 400);
            }
        }

        $shift = Shift::create([
            'id' => 'shift-' . round(microtime(true) * 1000),
            'employeeId' => $request->employeeId,
            'date' => $request->date,
            'startTime' => $request->startTime,
            'endTime' => $request->endTime,
            'status' => 'Scheduled',
        ]);

        return response()->json($shift, 201);
    }

    public function update(Request $request, $id)
    {
        $shift = Shift::findOrFail($id);

        if ($request->has('status')) {
            $shift->update(['status' => $request->status]);
        }

        if ($request->has('employeeId')) {
            $newEmpId = $request->employeeId;

            // Check for conflicts if changing employee
            if ($newEmpId && $newEmpId !== $shift->employeeId) {
                $conflict = Shift::where('employeeId', $newEmpId)
                    ->where('date', $shift->date)
                    ->where('id', '!=', $id)
                    ->where(function ($q) use ($shift) {
                        $q->where('startTime', '<', $shift->endTime)
                          ->where('endTime', '>', $shift->startTime);
                    })
                    ->first();

                if ($conflict) {
                    return response()->json(['error' => 'Nhân viên đã có ca trùng giờ trong ngày này (' . $conflict->startTime . ' - ' . $conflict->endTime . ').'], 400);
                }
            }

            $shift->update(['employeeId' => $newEmpId]);
        }

        return response()->json($shift);
    }

    public function register(Request $request)
    {
        $request->validate([
            'employee_id' => 'required|string',
            'date' => 'required|date',
            'startTime' => 'required|string',
            'endTime' => 'required|string',
        ]);

        $dateStr = $request->date;
        $dayOfWeek = date('w', strtotime($dateStr));
        $maxSlots = ($dayOfWeek == 0 || $dayOfWeek == 6) ? 7 : 5;

        // Count current slots taken
        $currentCount = ShiftRegistration::where('date', $dateStr)
            ->where('startTime', $request->startTime)
            ->where('endTime', $request->endTime)
            ->whereIn('status', ['pending', 'approved'])
            ->count();

        if ($currentCount >= $maxSlots) {
            return response()->json(['error' => 'Ca này đã đủ số lượng người đăng ký tối đa (' . $maxSlots . ' slot).'], 400);
        }

        // Check if employee already registered
        $existing = ShiftRegistration::where('employee_id', $request->employee_id)
            ->where('date', $dateStr)
            ->where('startTime', $request->startTime)
            ->where('endTime', $request->endTime)
            ->first();

        if ($existing) {
            return response()->json(['error' => 'Bạn đã đăng ký ca này rồi.'], 400);
        }

        $registration = ShiftRegistration::create([
            'date' => $dateStr,
            'startTime' => $request->startTime,
            'endTime' => $request->endTime,
            'employee_id' => $request->employee_id,
        ]);

        return response()->json($registration, 201);
    }

    public function registrations(Request $request)
    {
        $startDate = $request->query('startDate');
        $endDate = $request->query('endDate');

        $query = ShiftRegistration::with('employee')
            ->whereIn('status', ['pending', 'rejected']);
            
        if ($startDate && $endDate) {
            $query->whereBetween('date', [$startDate, $endDate]);
        }
        
        $registrations = $query->get();
        return response()->json($registrations);
    }

    public function approveRegistration($id)
    {
        $registration = ShiftRegistration::findOrFail($id);
        if ($registration->status !== 'pending') {
            return response()->json(['error' => 'Yêu cầu này đã được xử lý.'], 400);
        }

        $registration->update(['status' => 'approved']);

        // Create official shift
        Shift::create([
            'id' => 'shift-' . round(microtime(true) * 1000) . rand(10,99),
            'employeeId' => $registration->employee_id,
            'date' => $registration->date,
            'startTime' => $registration->startTime,
            'endTime' => $registration->endTime,
            'status' => 'Scheduled',
        ]);

        return response()->json(['message' => 'Đã duyệt ca làm và thêm vào lịch chính thức.']);
    }

    public function rejectRegistration($id)
    {
        $registration = ShiftRegistration::findOrFail($id);
        $registration->update(['status' => 'rejected']);
        return response()->json(['message' => 'Đã từ chối đăng ký.']);
    }

    public function updateRegistration(Request $request, $id)
    {
        $registration = ShiftRegistration::findOrFail($id);
        if ($request->has('employeeId')) {
            $registration->update(['employee_id' => $request->employeeId]);
        }
        if ($request->has('status')) {
            $registration->update(['status' => $request->status]);
        }
        return response()->json($registration);
    }

    public function dragDropUpdate(Request $request, $id)
    {
        $request->validate([
            'date' => 'required|date',
            'startTime' => 'nullable|string',
            'endTime' => 'nullable|string',
        ]);

        $shift = Shift::findOrFail($id);
        $empId = $shift->employeeId;

        $startTime = $request->startTime ?? $shift->startTime;
        $endTime = $request->endTime ?? $shift->endTime;
        
        $dayOfWeek = date('w', strtotime($request->date));
        $maxSlots = ($dayOfWeek == 0 || $dayOfWeek == 6) ? 7 : 5;
        $currentCount = Shift::where('date', $request->date)
            ->where('startTime', $startTime)
            ->where('endTime', $endTime)
            ->where('id', '!=', $id)
            ->count();

        if ($currentCount >= $maxSlots) {
            return response()->json(['error' => 'Ca đích đã đầy, không thể chuyển sang!'], 400);
        }
        
        // Check conflict if changing date or time
        $conflict = Shift::where('employeeId', $empId)
            ->where('date', $request->date)
            ->where('id', '!=', $id)
            ->where(function ($query) use ($startTime, $endTime) {
                $query->where('startTime', '<', $endTime)
                      ->where('endTime', '>', $startTime);
            })
            ->first();

        if ($conflict) {
            return response()->json(['error' => 'Trùng lịch với ca hiện tại của nhân viên.'], 400);
        }

        $shift->update([
            'date' => $request->date,
            'startTime' => $startTime,
            'endTime' => $endTime,
        ]);

        return response()->json($shift);
    }
}
