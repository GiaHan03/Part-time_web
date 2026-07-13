<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Setting;

class SettingController extends Controller
{
    public function index()
    {
        $setting = Setting::firstOrCreate([]);
        return response()->json($setting);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'default_salary' => 'numeric|min:0',
            'allowed_late_minutes' => 'integer|min:0',
            'theme_color' => 'string|max:20',
            'shift_start_time' => 'date_format:H:i',
            'shift_end_time' => 'date_format:H:i',
        ]);

        $setting = Setting::firstOrCreate([]);
        $setting->update($validated);

        return response()->json([
            'message' => 'Cập nhật cài đặt thành công',
            'setting' => $setting
        ]);
    }
}
