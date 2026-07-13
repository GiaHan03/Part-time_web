<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Setting;

class SettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Use firstOrCreate with no conditions to ensure a single row exists
        Setting::firstOrCreate([], [
            'default_salary' => 25000,
            'allowed_late_minutes' => 15,
            'theme_color' => 'brand-600',
            'shift_start_time' => '08:00:00',
            'shift_end_time' => '17:00:00',
        ]);
    }
}
