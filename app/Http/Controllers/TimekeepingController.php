<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Shift;
use App\Models\Timekeeping;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\Request;

class TimekeepingController extends Controller
{
    public function history()
    {
        $history = Timekeeping::with('employee')
            ->orderBy('checkInTime', 'desc')
            ->get()
            ->map(function ($t) {
                $tArray = $t->toArray();
                $tArray['employeeName'] = $t->employee ? $t->employee->name : 'Unknown Employee';
                $tArray['role'] = $t->employee ? $t->employee->role : '';
                $tArray['hourlyWage'] = $t->employee ? $t->employee->hourlyWage : 0;
                
                // Format times for JS compatibility
                $tArray['checkInTime'] = $t->checkInTime ? $t->checkInTime->toISOString() : null;
                $tArray['checkOutTime'] = $t->checkOutTime ? $t->checkOutTime->toISOString() : null;
                
                unset($tArray['employee']);
                return $tArray;
            });

        return response()->json($history);
    }

    public function checkin(Request $request)
    {
        // Determine employee ID based on role
        if (auth()->user()->hasRole('staff')) {
            // Attempt to link via phone number matching user email
            $employee = Employee::where('phone', auth()->user()->email)->where('status', 'active')->first();
            if (!$employee) {
                return response()->json(['error' => 'Không tìm thấy nhân viên liên kết với tài khoản hiện tại.'], 400);
            }
            $employeeId = $employee->id;
        } else {
            $request->validate([
                'employeeId' => 'required|string',
            ]);
            $employeeId = $request->employeeId;
        }

        $notes = $request->notes;

        $employee = Employee::where('id', $employeeId)->where('status', 'active')->first();
        if (!$employee) {
            return response()->json(['error' => 'Active employee not found.'], 400);
        }

        $activeSession = Timekeeping::where('employeeId', $employeeId)->whereNull('checkOutTime')->first();
        if ($activeSession) {
            return response()->json(['error' => 'Nhân viên đã vào ca (Check-in) trước đó và chưa ra ca!'], 400);
        }

        $now = now();
        $todayStr = $now->format('Y-m-d');
        $notes = $request->notes ?: '';

        // Check if employee has a scheduled shift today and is late
        $shift = Shift::where('employeeId', $employeeId)
            ->where('date', $todayStr)
            ->where('status', 'Scheduled')
            ->first();

        if ($shift && $shift->startTime) {
            $shiftStart = Carbon::parse($todayStr . ' ' . $shift->startTime);
            $allowedLateMinutes = Setting::getValue('allowed_late_minutes') ?: 15;
            
            $limitTime = $shiftStart->copy()->addMinutes($allowedLateMinutes);
            if ($now->greaterThan($limitTime)) {
                $lateMinutes = $shiftStart->diffInMinutes($now);
                $lateMsg = "Đi trễ $lateMinutes phút (Ca $shift->startTime)";
                $notes = $notes ? $notes . ' | ' . $lateMsg : $lateMsg;
            }
        }
        
        $notes = $notes ?: 'Vào ca đúng giờ';

        $record = Timekeeping::create([
            'id' => 'time-' . round(microtime(true) * 1000),
            'employeeId' => $employeeId,
            'checkInTime' => $now,
            'notes' => $notes,
        ]);

        $recordArray = $record->toArray();
        $recordArray['checkInTime'] = $record->checkInTime->toISOString();
        
        return response()->json($recordArray, 201);
    }

    public function checkout(Request $request)
    {
        // Determine employee ID based on role
        if (auth()->user()->hasRole('staff')) {
            $employee = Employee::where('phone', auth()->user()->email)->where('status', 'active')->first();
            if (!$employee) {
                return response()->json(['error' => 'Không tìm thấy nhân viên liên kết với tài khoản hiện tại.'], 400);
            }
            $employeeId = $employee->id;
        } else {
            $request->validate([
                'employeeId' => 'required|string',
            ]);
            $employeeId = $request->employeeId;
        }

        $notes = $request->notes;

        $record = Timekeeping::where('employeeId', $employeeId)->whereNull('checkOutTime')->first();

        if (!$record) {
            return response()->json(['error' => 'Nhân viên hiện không ở trong ca làm việc nào (Cần Check-in trước)!'], 400);
        }

        $checkOutTime = now();
        $checkInTime = $record->checkInTime;

        $diffHours = round(abs($checkOutTime->diffInSeconds($checkInTime)) / 3600, 2);

        if ($diffHours > 24) {
            $diffHours = 24;
            $notes = $notes ? $notes . ' | Cảnh báo: Tự động chốt tối đa 24h' : 'Cảnh báo: Tự động chốt tối đa 24h';
        }

        $newNotes = $notes ? ($record->notes . ' | Checkout: ' . $notes) : $record->notes;

        $record->update([
            'checkOutTime' => $checkOutTime,
            'actualHours' => $diffHours,
            'notes' => $newNotes,
        ]);

        // Auto complete shift for today if scheduled
        $todayStr = now()->format('Y-m-d');
        Shift::where('employeeId', $employeeId)
            ->where('date', $todayStr)
            ->where('status', 'Scheduled')
            ->update(['status' => 'Completed']);

        $recordArray = $record->fresh()->toArray();
        $recordArray['checkInTime'] = $record->fresh()->checkInTime->toISOString();
        $recordArray['checkOutTime'] = $record->fresh()->checkOutTime->toISOString();

        return response()->json($recordArray);
    }
    // Return current employee info for the authenticated user
    public function currentEmployee()
    {
        $employee = Employee::where('phone', auth()->user()->email)->where('status', 'active')->first();
        if (!$employee) {
            return response()->json(['error' => 'Không tìm thấy nhân viên liên kết.'], 404);
        }
        return response()->json($employee);
    }

    // Return status of the logged-in employee (self)
    public function status()
    {
        $employee = Employee::where('phone', auth()->user()->email)->where('status', 'active')->first();
        if (!$employee) {
            return response()->json(['error' => 'Không tìm thấy nhân viên liên kết.'], 404);
        }
        $activeSession = Timekeeping::where('employeeId', $employee->id)->whereNull('checkOutTime')->first();
        $data = [
            'employee' => $employee,
            'isWorking' => $activeSession ? true : false,
            'checkInTime' => $activeSession ? $activeSession->checkInTime->toIsoString() : null,
        ];
        return response()->json($data);
    }

    // Manager summary: employees working and employees not checked in today
    public function managerSummary()
    {
        $today = now()->toDateString();

        // Employees currently working
        $working = Timekeeping::whereDate('checkInTime', $today)
            ->whereNull('checkOutTime')
            ->with('employee')
            ->get()
            ->map(function ($t) {
                return [
                    'employeeId' => $t->employeeId,
                    'name' => $t->employee ? $t->employee->name : 'Unknown',
                    'checkInTime' => $t->checkInTime->toIsoString(),
                ];
            });

        // Employees who have not checked in today
        $allActive = Employee::where('status', 'active')->pluck('id');
        $checkedInToday = Timekeeping::whereDate('checkInTime', $today)->pluck('employeeId');
        $notCheckedInIds = $allActive->diff($checkedInToday);
        $notCheckedIn = Employee::whereIn('id', $notCheckedInIds)->get()->map(function ($e) {
            return ['employeeId' => $e->id, 'name' => $e->name, 'phone' => $e->phone];
        });

        return response()->json([
            'working' => $working,
            'notCheckedIn' => $notCheckedIn,
        ]);
    }

}
