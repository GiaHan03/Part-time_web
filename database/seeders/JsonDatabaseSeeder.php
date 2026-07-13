<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\Shift;
use App\Models\Timekeeping;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class JsonDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $backupPath = base_path('node_backup/database.json');

        if (!File::exists($backupPath)) {
            $this->command->warn("Backup file not found at: {$backupPath}");
            return;
        }

        $json = File::get($backupPath);
        $data = json_decode($json, true);

        if (!$data) {
            $this->command->error("Failed to decode JSON data.");
            return;
        }

        // 1. Seed Employees
        if (isset($data['employees'])) {
            foreach ($data['employees'] as $emp) {
                Employee::updateOrCreate(
                    ['id' => $emp['id']],
                    [
                        'name' => $emp['name'],
                        'phone' => $emp['phone'] ?? null,
                        'role' => $emp['role'],
                        'hourlyWage' => $emp['hourlyWage'],
                        'status' => $emp['status'] ?? 'active',
                        'created_at' => isset($emp['createdAt']) ? date('Y-m-d H:i:s', strtotime($emp['createdAt'])) : now(),
                        'updated_at' => now(),
                    ]
                );
            }
            $this->command->info("Migrated " . count($data['employees']) . " employees.");
        }

        // 2. Seed Shifts
        if (isset($data['shifts'])) {
            foreach ($data['shifts'] as $shift) {
                Shift::updateOrCreate(
                    ['id' => $shift['id']],
                    [
                        'employeeId' => $shift['employeeId'],
                        'date' => $shift['date'],
                        'startTime' => $shift['startTime'],
                        'endTime' => $shift['endTime'],
                        'status' => $shift['status'] ?? 'Scheduled',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
            $this->command->info("Migrated " . count($data['shifts']) . " shifts.");
        }

        // 3. Seed Timekeeping
        if (isset($data['timekeeping'])) {
            foreach ($data['timekeeping'] as $t) {
                Timekeeping::updateOrCreate(
                    ['id' => $t['id']],
                    [
                        'employeeId' => $t['employeeId'],
                        'checkInTime' => isset($t['checkInTime']) ? date('Y-m-d H:i:s', strtotime($t['checkInTime'])) : null,
                        'checkOutTime' => isset($t['checkOutTime']) ? date('Y-m-d H:i:s', strtotime($t['checkOutTime'])) : null,
                        'actualHours' => $t['actualHours'] ?? 0,
                        'notes' => $t['notes'] ?? null,
                        'created_at' => isset($t['checkInTime']) ? date('Y-m-d H:i:s', strtotime($t['checkInTime'])) : now(),
                        'updated_at' => now(),
                    ]
                );
            }
            $this->command->info("Migrated " . count($data['timekeeping']) . " timekeeping records.");
        }
    }
}
