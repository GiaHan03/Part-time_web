<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Http\Request;

class EmployeeController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        if ($user && !$user->can('view_employees')) {
            return response()->json(Employee::where('status', 'active')
                ->where(function($q) use ($user) {
                    $q->where('phone', $user->phone)->orWhere('name', $user->name);
                })->get());
        }
        return response()->json(Employee::where('status', 'active')->get());
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|min:2|max:255',
            'phone' => 'nullable|string|regex:/^([0-9\s\-\+\(\)]*)$/|max:20',
            'role' => 'required|string',
            'hourlyWage' => 'required|numeric|min:0',
        ]);

        $employee = Employee::create([
            'id' => 'emp-' . round(microtime(true) * 1000), // Match JS Date.now() behavior
            'name' => $request->name,
            'phone' => $request->phone ?? '',
            'role' => $request->role,
            'hourlyWage' => $request->hourlyWage,
            'status' => 'active',
        ]);

        return response()->json($employee, 201);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'nullable|string|min:2|max:255',
            'phone' => 'nullable|string|regex:/^([0-9\s\-\+\(\)]*)$/|max:20',
            'role' => 'nullable|string',
            'hourlyWage' => 'nullable|numeric|min:0',
        ]);

        $employee = Employee::findOrFail($id);

        $employee->update([
            'name' => $request->name ?? $employee->name,
            'phone' => $request->has('phone') ? $request->phone : $employee->phone,
            'role' => $request->role ?? $employee->role,
            'hourlyWage' => $request->hourlyWage ?? $employee->hourlyWage,
        ]);

        return response()->json($employee);
    }

    public function destroy($id)
    {
        $employee = Employee::findOrFail($id);
        $employee->update(['status' => 'inactive']); // Soft delete

        return response()->json(['message' => 'Employee deactivated successfully.']);
    }
}
