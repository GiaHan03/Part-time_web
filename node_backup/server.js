const express = require('express');
const cors = require('cors');
const fs = require('fs');
const path = require('path');

const app = express();
const PORT = process.env.PORT || 3000;

app.use(cors());
app.use(express.json());
app.use(express.urlencoded({ extended: true }));

const DB_PATH = path.join(__dirname, 'database.json');

// --- DATABASE UTILITIES ---
function readDatabase() {
    try {
        if (!fs.existsSync(DB_PATH)) {
            // Write defaults if file doesn't exist
            const defaults = { employees: [], shifts: [], timekeeping: [] };
            fs.writeFileSync(DB_PATH, JSON.stringify(defaults, null, 2), 'utf8');
            return defaults;
        }
        const data = fs.readFileSync(DB_PATH, 'utf8');
        return JSON.parse(data);
    } catch (error) {
        console.error("Error reading database:", error);
        return { employees: [], shifts: [], timekeeping: [] };
    }
}

function writeDatabase(data) {
    try {
        fs.writeFileSync(DB_PATH, JSON.stringify(data, null, 2), 'utf8');
        return true;
    } catch (error) {
        console.error("Error writing database:", error);
        return false;
    }
}

// --- REST API ENDPOINTS ---

// 1. Dashboard stats
app.get('/api/dashboard/stats', (req, res) => {
    const db = readDatabase();
    const todayStr = new Date().toISOString().split('T')[0];

    const totalEmployees = db.employees.filter(e => e.status === 'active').length;
    const todayShifts = db.shifts.filter(s => s.date === todayStr).length;
    const activeCheckins = db.timekeeping.filter(t => !t.checkOutTime).length;
    
    // Sum hours worked in the current month
    const now = new Date();
    const currentMonthPrefix = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`;
    
    const monthlyRecords = db.timekeeping.filter(t => 
        t.checkInTime.startsWith(currentMonthPrefix) && t.checkOutTime
    );
    
    const totalHoursWorked = monthlyRecords.reduce((sum, r) => sum + (r.actualHours || 0), 0);
    
    // Calculate total wages for this month
    let estimatedPayroll = 0;
    monthlyRecords.forEach(r => {
        const emp = db.employees.find(e => e.id === r.employeeId);
        if (emp) {
            estimatedPayroll += (r.actualHours || 0) * emp.hourlyWage;
        }
    });

    res.json({
        totalEmployees,
        todayShifts,
        activeCheckins,
        totalHoursWorked: parseFloat(totalHoursWorked.toFixed(1)),
        estimatedPayroll: Math.round(estimatedPayroll)
    });
});

// 2. Employees API
app.get('/api/employees', (req, res) => {
    const db = readDatabase();
    res.json(db.employees.filter(e => e.status === 'active'));
});

app.post('/api/employees', (req, res) => {
    const { name, phone, role, hourlyWage } = req.body;
    if (!name || !role || !hourlyWage) {
        return res.status(400).json({ error: "Name, Role, and Hourly Wage are required." });
    }

    const db = readDatabase();
    const newEmployee = {
        id: 'emp-' + Date.now(),
        name,
        phone: phone || '',
        role,
        hourlyWage: parseInt(hourlyWage),
        status: 'active',
        createdAt: new Date().toISOString()
    };

    db.employees.push(newEmployee);
    writeDatabase(db);
    res.status(201).json(newEmployee);
});

app.put('/api/employees/:id', (req, res) => {
    const { id } = req.params;
    const { name, phone, role, hourlyWage } = req.body;

    const db = readDatabase();
    const empIndex = db.employees.findIndex(e => e.id === id);

    if (empIndex === -1) {
        return res.status(404).json({ error: "Employee not found." });
    }

    db.employees[empIndex] = {
        ...db.employees[empIndex],
        name: name || db.employees[empIndex].name,
        phone: phone !== undefined ? phone : db.employees[empIndex].phone,
        role: role || db.employees[empIndex].role,
        hourlyWage: hourlyWage !== undefined ? parseInt(hourlyWage) : db.employees[empIndex].hourlyWage
    };

    writeDatabase(db);
    res.json(db.employees[empIndex]);
});

app.delete('/api/employees/:id', (req, res) => {
    const { id } = req.params;
    const db = readDatabase();
    const empIndex = db.employees.findIndex(e => e.id === id);

    if (empIndex === -1) {
        return res.status(404).json({ error: "Employee not found." });
    }

    // Soft delete to preserve shifts/timekeeping logs
    db.employees[empIndex].status = 'inactive';
    writeDatabase(db);
    res.json({ message: "Employee deactivated successfully." });
});

// 3. Shifts API
app.get('/api/shifts', (req, res) => {
    const db = readDatabase();
    // Return shifts with employee info attached
    const shiftsWithInfo = db.shifts.map(s => {
        const emp = db.employees.find(e => e.id === s.employeeId);
        return {
            ...s,
            employeeName: emp ? emp.name : 'Unknown Employee',
            role: emp ? emp.role : ''
        };
    });
    res.json(shiftsWithInfo);
});

app.post('/api/shifts', (req, res) => {
    const { employeeId, date, startTime, endTime } = req.body;
    if (!employeeId || !date || !startTime || !endTime) {
        return res.status(400).json({ error: "Employee ID, Date, Start Time, and End Time are required." });
    }

    const db = readDatabase();
    const newShift = {
        id: 'shift-' + Date.now(),
        employeeId,
        date,
        startTime,
        endTime,
        status: 'Scheduled'
    };

    db.shifts.push(newShift);
    writeDatabase(db);
    res.status(201).json(newShift);
});

app.put('/api/shifts/:id', (req, res) => {
    const { id } = req.params;
    const { status } = req.body;

    const db = readDatabase();
    const shiftIndex = db.shifts.findIndex(s => s.id === id);

    if (shiftIndex === -1) {
        return res.status(404).json({ error: "Shift not found." });
    }

    db.shifts[shiftIndex].status = status || db.shifts[shiftIndex].status;
    writeDatabase(db);
    res.json(db.shifts[shiftIndex]);
});

// 4. Timekeeping API
app.get('/api/timekeeping/history', (req, res) => {
    const db = readDatabase();
    const history = db.timekeeping.map(t => {
        const emp = db.employees.find(e => e.id === t.employeeId);
        return {
            ...t,
            employeeName: emp ? emp.name : 'Unknown Employee',
            role: emp ? emp.role : '',
            hourlyWage: emp ? emp.hourlyWage : 0
        };
    }).sort((a, b) => new Date(b.checkInTime) - new Date(a.checkInTime));
    
    res.json(history);
});

app.post('/api/timekeeping/checkin', (req, res) => {
    const { employeeId, notes } = req.body;
    if (!employeeId) {
        return res.status(400).json({ error: "Employee ID is required." });
    }

    const db = readDatabase();
    
    // Check if employee exists and is active
    const emp = db.employees.find(e => e.id === employeeId && e.status === 'active');
    if (!emp) {
        return res.status(400).json({ error: "Active employee not found." });
    }

    // Check if already checked in
    const activeSession = db.timekeeping.find(t => t.employeeId === employeeId && !t.checkOutTime);
    if (activeSession) {
        return res.status(400).json({ error: "Nhân viên đã vào ca (Check-in) trước đó và chưa ra ca!" });
    }

    const newRecord = {
        id: 'time-' + Date.now(),
        employeeId,
        checkInTime: new Date().toISOString(),
        checkOutTime: null,
        actualHours: 0,
        notes: notes || 'Vào ca đúng giờ'
    };

    db.timekeeping.push(newRecord);
    writeDatabase(db);
    res.status(201).json(newRecord);
});

app.post('/api/timekeeping/checkout', (req, res) => {
    const { employeeId, notes } = req.body;
    if (!employeeId) {
        return res.status(400).json({ error: "Employee ID is required." });
    }

    const db = readDatabase();
    const activeIndex = db.timekeeping.findIndex(t => t.employeeId === employeeId && !t.checkOutTime);

    if (activeIndex === -1) {
        return res.status(400).json({ error: "Nhân viên hiện không ở trong ca làm việc nào (Cần Check-in trước)!" });
    }

    const record = db.timekeeping[activeIndex];
    const checkOutTime = new Date().toISOString();
    
    // Calculate elapsed hours
    const diffMs = new Date(checkOutTime) - new Date(record.checkInTime);
    const diffHours = parseFloat((diffMs / (1000 * 60 * 60)).toFixed(2));

    db.timekeeping[activeIndex] = {
        ...record,
        checkOutTime,
        actualHours: diffHours,
        notes: notes ? `${record.notes} | Checkout: ${notes}` : record.notes
    };

    // Auto complete shift for today if scheduled
    const todayStr = new Date().toISOString().split('T')[0];
    const scheduledShiftIndex = db.shifts.findIndex(s => 
        s.employeeId === employeeId && 
        s.date === todayStr && 
        s.status === 'Scheduled'
    );
    if (scheduledShiftIndex !== -1) {
        db.shifts[scheduledShiftIndex].status = 'Completed';
    }

    writeDatabase(db);
    res.json(db.timekeeping[activeIndex]);
});

// 5. Payroll calculations
app.get('/api/payroll', (req, res) => {
    const { year, month } = req.query;
    
    const now = new Date();
    const targetYear = year ? parseInt(year) : now.getFullYear();
    const targetMonth = month ? parseInt(month) : (now.getMonth() + 1);

    const prefix = `${targetYear}-${String(targetMonth).padStart(2, '0')}`;
    
    const db = readDatabase();
    
    const payrollReport = db.employees.map(emp => {
        const records = db.timekeeping.filter(t => 
            t.employeeId === emp.id && 
            t.checkInTime.startsWith(prefix) && 
            t.checkOutTime
        );

        const totalHours = records.reduce((sum, r) => sum + r.actualHours, 0);
        const totalWage = totalHours * emp.hourlyWage;

        return {
            employeeId: emp.id,
            name: emp.name,
            role: emp.role,
            hourlyWage: emp.hourlyWage,
            totalHours: parseFloat(totalHours.toFixed(2)),
            totalWage: Math.round(totalWage),
            shiftsCount: records.length,
            status: emp.status
        };
    }).filter(p => p.status === 'active' || p.totalHours > 0);

    res.json({
        year: targetYear,
        month: targetMonth,
        report: payrollReport
    });
});


// --- EMBEDDED DASHBOARD UI FRONTEND ---
app.get('/', (req, res) => {
    res.send(`
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hệ Thống Quản Lý Nhân Viên Làm Thêm (Part-time)</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50: '#f5f3ff',
                            100: '#ede9fe',
                            500: '#8b5cf6',
                            600: '#7c3aed',
                            700: '#6d28d9',
                            900: '#4c1d95',
                        },
                        darkBg: '#0f172a',
                        glassBg: 'rgba(30, 41, 59, 0.7)',
                    }
                }
            }
        }
    </script>

    <style>
        body {
            background-color: #0b0f19;
            background-image: 
                radial-gradient(at 0% 0%, rgba(124, 58, 237, 0.15) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(59, 130, 246, 0.15) 0px, transparent 50%);
            background-attachment: fixed;
        }
        .glass-panel {
            background: rgba(17, 24, 39, 0.75);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .glass-card {
            background: rgba(30, 41, 59, 0.45);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.05);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .glass-card:hover {
            transform: translateY(-2px);
            border-color: rgba(139, 92, 246, 0.3);
            box-shadow: 0 10px 25px -5px rgba(124, 58, 237, 0.2);
        }
        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        .custom-scrollbar::-webkit-scrollbar-track {
            background: rgba(15, 23, 42, 0.5);
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: rgba(139, 92, 246, 0.3);
            border-radius: 9999px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background: rgba(139, 92, 246, 0.6);
        }
    </style>
</head>
<body class="text-slate-100 min-h-screen flex flex-col font-sans">

    <!-- Top Navigation Header -->
    <header class="glass-panel sticky top-0 z-40 px-6 py-4 flex items-center justify-between shadow-lg">
        <div class="flex items-center gap-3">
            <div class="bg-gradient-to-tr from-brand-600 to-indigo-500 w-10 h-10 rounded-xl flex items-center justify-center shadow-lg shadow-brand-500/20">
                <i class="fa-solid fa-business-time text-lg text-white"></i>
            </div>
            <div>
                <h1 class="text-lg font-bold tracking-tight bg-gradient-to-r from-white via-slate-100 to-brand-100 bg-clip-text text-transparent">PARTTIME-MANAGER</h1>
                <p class="text-xs text-slate-400 font-medium">Hệ thống quản lý nhân viên làm thêm</p>
            </div>
        </div>

        <div class="flex items-center gap-6">
            <div class="hidden md:flex items-center gap-2 px-3 py-1.5 rounded-lg bg-slate-900/60 border border-slate-800 text-xs">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                <span class="text-slate-300 font-mono" id="live-time">Đang tải thời gian...</span>
            </div>
            <div class="flex items-center gap-2.5">
                <div class="text-right">
                    <p class="text-xs font-semibold text-slate-200">Quản trị viên</p>
                    <p class="text-[10px] text-emerald-400 font-medium">Cơ sở dữ liệu Online</p>
                </div>
                <div class="w-9 h-9 rounded-full bg-brand-500/20 border border-brand-500/40 flex items-center justify-center text-brand-300 font-bold">
                    AD
                </div>
            </div>
        </div>
    </header>

    <div class="flex flex-1">
        <!-- Sidebar Navigation -->
        <aside class="w-64 glass-panel border-t-0 border-l-0 hidden lg:flex flex-col justify-between p-4 gap-6">
            <nav class="space-y-1.5">
                <p class="text-[10px] font-semibold text-slate-500 uppercase tracking-wider pl-3 mb-2">Chức năng chính</p>
                
                <button onclick="switchTab('dashboard')" id="btn-dashboard" class="nav-btn w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-200 bg-brand-600 text-white shadow-lg shadow-brand-600/10">
                    <i class="fa-solid fa-chart-pie text-base w-5 text-center"></i>
                    <span>Bảng điều khiển</span>
                </button>

                <button onclick="switchTab('employees')" id="btn-employees" class="nav-btn w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-200 text-slate-400 hover:text-slate-200 hover:bg-slate-800/40">
                    <i class="fa-solid fa-users text-base w-5 text-center"></i>
                    <span>Nhân viên</span>
                </button>

                <button onclick="switchTab('shifts')" id="btn-shifts" class="nav-btn w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-200 text-slate-400 hover:text-slate-200 hover:bg-slate-800/40">
                    <i class="fa-solid fa-calendar-days text-base w-5 text-center"></i>
                    <span>Lịch ca làm</span>
                </button>

                <button onclick="switchTab('timekeeping')" id="btn-timekeeping" class="nav-btn w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-200 text-slate-400 hover:text-slate-200 hover:bg-slate-800/40">
                    <i class="fa-solid fa-clock text-base w-5 text-center"></i>
                    <span>Điểm danh ca</span>
                </button>

                <button onclick="switchTab('payroll')" id="btn-payroll" class="nav-btn w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-200 text-slate-400 hover:text-slate-200 hover:bg-slate-800/40">
                    <i class="fa-solid fa-wallet text-base w-5 text-center"></i>
                    <span>Tính lương ca</span>
                </button>
            </nav>

            <div class="p-3 bg-slate-900/60 border border-slate-800/80 rounded-xl">
                <div class="flex items-center gap-2.5 mb-1.5">
                    <i class="fa-solid fa-database text-brand-400 text-xs"></i>
                    <p class="text-xs font-semibold text-slate-300">File Storage</p>
                </div>
                <p class="text-[10px] text-slate-400 leading-relaxed">
                    Dữ liệu được lưu tự động tại file <code class="text-brand-300 font-mono text-[9px]">database.json</code> trong thư mục dự án.
                </p>
            </div>
        </aside>

        <!-- Main Content Area -->
        <main class="flex-1 p-6 overflow-y-auto custom-scrollbar flex flex-col gap-6">
            
            <!-- ALERT MESSAGE CONTAINER -->
            <div id="toast" class="hidden fixed bottom-6 right-6 z-50 flex items-center gap-3 px-4 py-3.5 rounded-xl shadow-xl border text-sm transition-all duration-300 transform translate-y-10 opacity-0">
                <i id="toast-icon" class="fa-solid"></i>
                <span id="toast-msg">Thông báo ở đây</span>
            </div>

            <!-- ----------------- 1. DASHBOARD VIEW ----------------- -->
            <section id="view-dashboard" class="tab-view space-y-6">
                <!-- Greeting -->
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <h2 class="text-2xl font-bold tracking-tight text-white">Tổng quan hệ thống</h2>
                        <p class="text-slate-400 text-sm">Theo dõi trực quan trạng thái điểm danh, ca trực và hiệu suất nhân viên part-time.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button onclick="fetchStats(); fetchTimekeepingHistory(); showToast('Đã làm mới dữ liệu!', 'info');" class="px-3.5 py-2 bg-slate-850 border border-slate-700 hover:bg-slate-850/80 rounded-lg text-xs font-semibold text-slate-200 transition flex items-center gap-2">
                            <i class="fa-solid fa-arrows-rotate"></i> Làm mới dữ liệu
                        </button>
                    </div>
                </div>

                <!-- Stats Summary Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <!-- Total Employees -->
                    <div class="glass-card p-5 rounded-2xl flex items-center justify-between">
                        <div class="space-y-1">
                            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Tổng nhân viên</p>
                            <h3 class="text-3xl font-extrabold tracking-tight text-white" id="stat-total-emp">0</h3>
                            <p class="text-[10px] text-emerald-400 font-medium"><i class="fa-solid fa-circle text-[8px] mr-1"></i> Đang hoạt động</p>
                        </div>
                        <div class="w-12 h-12 rounded-xl bg-violet-500/10 border border-violet-500/20 flex items-center justify-center text-violet-400">
                            <i class="fa-solid fa-users text-xl"></i>
                        </div>
                    </div>

                    <!-- Shifts Today -->
                    <div class="glass-card p-5 rounded-2xl flex items-center justify-between">
                        <div class="space-y-1">
                            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Lịch ca hôm nay</p>
                            <h3 class="text-3xl font-extrabold tracking-tight text-white" id="stat-today-shifts">0</h3>
                            <p class="text-[10px] text-slate-400 font-medium">Lập kế hoạch phân bổ</p>
                        </div>
                        <div class="w-12 h-12 rounded-xl bg-blue-500/10 border border-blue-500/20 flex items-center justify-center text-blue-400">
                            <i class="fa-solid fa-calendar-day text-xl"></i>
                        </div>
                    </div>

                    <!-- Current Active Shift -->
                    <div class="glass-card p-5 rounded-2xl flex items-center justify-between">
                        <div class="space-y-1">
                            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Đang trong ca trực</p>
                            <h3 class="text-3xl font-extrabold tracking-tight text-white text-emerald-400" id="stat-active-checkins">0</h3>
                            <p class="text-[10px] text-emerald-400/80 font-medium animate-pulse"><i class="fa-solid fa-clock-rotate-left mr-1"></i> Đang đếm giờ</p>
                        </div>
                        <div class="w-12 h-12 rounded-xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-400">
                            <i class="fa-solid fa-user-clock text-xl"></i>
                        </div>
                    </div>

                    <!-- Estimated Payroll -->
                    <div class="glass-card p-5 rounded-2xl flex items-center justify-between">
                        <div class="space-y-1">
                            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Quỹ lương tháng này</p>
                            <h3 class="text-xl font-bold tracking-tight text-amber-400" id="stat-monthly-payroll">0 đ</h3>
                            <p class="text-[10px] text-slate-400 font-medium" id="stat-monthly-hours">Đã tích lũy: 0 giờ</p>
                        </div>
                        <div class="w-12 h-12 rounded-xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-center text-amber-400">
                            <i class="fa-solid fa-money-bill-wave text-xl"></i>
                        </div>
                    </div>
                </div>

                <!-- Two Column Layout: Quick Attendance & Live History -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Quick Timekeeper Termnal -->
                    <div class="glass-panel p-5 rounded-2xl lg:col-span-1 flex flex-col justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-2 mb-2">
                                <i class="fa-solid fa-fingerprint text-brand-400"></i>
                                <h3 class="font-bold text-white text-base">Cổng điểm nhanh ca nhanh</h3>
                            </div>
                            <p class="text-xs text-slate-400 mb-4">Điểm danh Check-in khi bắt đầu và Check-out khi bàn giao ca trực.</p>
                            
                            <div class="space-y-3.5">
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Chọn nhân viên</label>
                                    <select id="quick-att-emp-select" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3.5 py-2.5 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500 outline-none text-slate-200">
                                        <option value="">-- Chọn nhân viên --</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Ghi chú ca trực (Không bắt buộc)</label>
                                    <input type="text" id="quick-att-notes" placeholder="VD: Bàn giao tủ tiền mặt, đúng giờ" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3.5 py-2.5 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500 outline-none text-slate-200">
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3 mt-6">
                            <button onclick="handleQuickAttendance('checkin')" class="py-3 bg-emerald-600 hover:bg-emerald-500 active:bg-emerald-700 text-white font-bold rounded-xl text-xs tracking-wide shadow-lg shadow-emerald-600/10 flex items-center justify-center gap-2 transition-all">
                                <i class="fa-solid fa-right-to-bracket"></i> VÀO CA (IN)
                            </button>
                            <button onclick="handleQuickAttendance('checkout')" class="py-3 bg-amber-600 hover:bg-amber-500 active:bg-amber-700 text-white font-bold rounded-xl text-xs tracking-wide shadow-lg shadow-amber-600/10 flex items-center justify-center gap-2 transition-all">
                                <i class="fa-solid fa-right-from-bracket"></i> RA CA (OUT)
                            </button>
                        </div>
                    </div>

                    <!-- Live Attendance Logs -->
                    <div class="glass-panel p-5 rounded-2xl lg:col-span-2 flex flex-col gap-4">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <i class="fa-solid fa-list-check text-brand-400"></i>
                                <h3 class="font-bold text-white text-base">Nhật ký làm việc hôm nay</h3>
                            </div>
                            <span class="px-2 py-0.5 bg-slate-900 rounded-full text-[10px] font-mono text-slate-400 border border-slate-800">Cập nhật thời gian thực</span>
                        </div>

                        <div class="overflow-x-auto custom-scrollbar">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="border-b border-slate-800 text-slate-400">
                                        <th class="py-2.5 font-semibold">Nhân viên</th>
                                        <th class="py-2.5 font-semibold">Vai trò</th>
                                        <th class="py-2.5 font-semibold">Vào ca (Check-in)</th>
                                        <th class="py-2.5 font-semibold">Ra ca (Check-out)</th>
                                        <th class="py-2.5 font-semibold">Thực làm</th>
                                        <th class="py-2.5 font-semibold text-right">Trạng thái</th>
                                    </tr>
                                </thead>
                                <tbody id="dashboard-time-tbody" class="divide-y divide-slate-800/40">
                                    <tr>
                                        <td colspan="6" class="py-6 text-center text-slate-500">Đang tải nhật ký điểm danh...</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>


            <!-- ----------------- 2. EMPLOYEES VIEW ----------------- -->
            <section id="view-employees" class="tab-view hidden space-y-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-2xl font-bold tracking-tight text-white">Danh sách nhân viên</h2>
                        <p class="text-slate-400 text-sm">Quản lý lý lịch, vị trí công việc và cấu hình mức lương theo giờ.</p>
                    </div>
                    <button onclick="openEmployeeModal()" class="px-4 py-2.5 bg-brand-600 hover:bg-brand-500 rounded-xl text-xs font-semibold text-white transition flex items-center gap-2 shadow-lg shadow-brand-600/10">
                        <i class="fa-solid fa-plus text-xs"></i> Thêm nhân viên mới
                    </button>
                </div>

                <div class="glass-panel rounded-2xl overflow-hidden">
                    <div class="p-4 bg-slate-900/40 border-b border-slate-800/80 flex flex-col sm:flex-row gap-3 items-center justify-between">
                        <div class="relative w-full sm:w-80">
                            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-500 text-xs"></i>
                            <input type="text" id="search-emp-input" onkeyup="filterEmployeesTable()" placeholder="Tìm theo tên nhân viên..." class="w-full bg-slate-950 border border-slate-800 rounded-xl pl-9 pr-4 py-2 text-xs focus:border-brand-500 focus:ring-1 focus:ring-brand-500 outline-none text-slate-300">
                        </div>
                        <div class="text-xs text-slate-400">
                            Tổng số nhân viên: <span class="text-white font-bold font-mono" id="emp-count-badge">0</span>
                        </div>
                    </div>

                    <div class="overflow-x-auto custom-scrollbar">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-900/30 border-b border-slate-800 text-slate-400 font-semibold uppercase tracking-wider text-[10px]">
                                    <th class="p-4">Mã số</th>
                                    <th class="p-4">Họ và Tên</th>
                                    <th class="p-4">Số điện thoại</th>
                                    <th class="p-4">Vị trí trực</th>
                                    <th class="p-4">Lương giờ (VND)</th>
                                    <th class="p-4">Ngày tạo hồ sơ</th>
                                    <th class="p-4 text-center">Hành động</th>
                                </tr>
                            </thead>
                            <tbody id="employees-tbody" class="divide-y divide-slate-800/50">
                                <tr>
                                    <td colspan="7" class="p-8 text-center text-slate-500">Đang tải danh sách nhân viên...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>


            <!-- ----------------- 3. SHIFTS VIEW ----------------- -->
            <section id="view-shifts" class="tab-view hidden space-y-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-2xl font-bold tracking-tight text-white">Lịch phân bổ ca trực</h2>
                        <p class="text-slate-400 text-sm">Xây dựng thời gian biểu, phân công vị trí cho nhân viên part-time hằng ngày.</p>
                    </div>
                    <button onclick="openShiftModal()" class="px-4 py-2.5 bg-brand-600 hover:bg-brand-500 rounded-xl text-xs font-semibold text-white transition flex items-center gap-2 shadow-lg shadow-brand-600/10">
                        <i class="fa-solid fa-calendar-plus text-xs"></i> Lên lịch ca mới
                    </button>
                </div>

                <!-- Active Shifts Grid -->
                <div class="glass-panel rounded-2xl overflow-hidden">
                    <div class="p-4 bg-slate-900/40 border-b border-slate-800/80 flex flex-col sm:flex-row gap-4 items-center justify-between">
                        <div class="flex items-center gap-3 w-full sm:w-auto">
                            <label class="text-xs text-slate-400 whitespace-nowrap">Lọc theo ngày:</label>
                            <input type="date" id="filter-shift-date" onchange="filterShiftsTable()" class="bg-slate-950 border border-slate-800 rounded-xl px-3 py-1.5 text-xs text-slate-200 outline-none focus:border-brand-500">
                            <button onclick="clearShiftDateFilter()" class="text-[10px] text-slate-500 hover:text-slate-350">Xóa lọc</button>
                        </div>
                    </div>

                    <div class="overflow-x-auto custom-scrollbar">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-900/30 border-b border-slate-800 text-slate-400 font-semibold uppercase tracking-wider text-[10px]">
                                    <th class="p-4">Mã ca</th>
                                    <th class="p-4">Tên nhân viên</th>
                                    <th class="p-4">Vị trí trực</th>
                                    <th class="p-4">Ngày trực</th>
                                    <th class="p-4">Khung giờ</th>
                                    <th class="p-4">Trạng thái ca</th>
                                    <th class="p-4 text-center">Xác nhận ca</th>
                                </tr>
                            </thead>
                            <tbody id="shifts-tbody" class="divide-y divide-slate-800/50">
                                <tr>
                                    <td colspan="7" class="p-8 text-center text-slate-500">Đang tải lịch phân bổ ca...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>


            <!-- ----------------- 4. TIMEKEEPING VIEW ----------------- -->
            <section id="view-timekeeping" class="tab-view hidden space-y-6">
                <div>
                    <h2 class="text-2xl font-bold tracking-tight text-white">Điểm danh ca làm việc</h2>
                    <p class="text-slate-400 text-sm">Theo dõi chi tiết nhật ký vào và ra ca, số giờ thực tế làm việc đã tích lũy.</p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Standard Terminal UI Card -->
                    <div class="glass-panel p-5 rounded-2xl lg:col-span-1 flex flex-col justify-between gap-5">
                        <div class="space-y-4">
                            <div class="flex items-center gap-2">
                                <i class="fa-solid fa-calculator text-brand-400"></i>
                                <h3 class="font-bold text-white text-base">Bộ đếm giờ tích hợp</h3>
                            </div>
                            <p class="text-xs text-slate-400">Hỗ trợ điểm danh thủ công chính xác theo giây dựa trên hệ thống máy chủ local.</p>

                            <div class="p-4 bg-slate-950 border border-slate-850 rounded-xl space-y-3">
                                <div>
                                    <label class="block text-[10px] font-semibold text-slate-500 uppercase tracking-wider mb-1">Thời gian máy chủ</label>
                                    <p class="text-lg font-mono font-bold text-slate-200" id="terminal-clock">00:00:00</p>
                                </div>
                                <div class="border-t border-slate-900 pt-2">
                                    <label class="block text-[10px] font-semibold text-slate-500 uppercase tracking-wider mb-1">Mã ca đang mở</label>
                                    <p class="text-xs text-slate-400" id="terminal-active-summary">Hiện có 0 ca đang đếm giờ.</p>
                                </div>
                            </div>
                        </div>

                        <!-- Checkin/out Controls -->
                        <div class="space-y-4">
                            <div class="space-y-3">
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Nhân viên thực hiện</label>
                                    <select id="terminal-emp-select" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3.5 py-2.5 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500 outline-none text-slate-200">
                                        <option value="">-- Chọn nhân viên --</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Ghi chú ca</label>
                                    <input type="text" id="terminal-notes" placeholder="Mô tả sự cố hoặc ca bàn giao..." class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3.5 py-2.5 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500 outline-none text-slate-200">
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <button onclick="handleTerminalAttendance('checkin')" class="py-3 bg-emerald-600 hover:bg-emerald-500 active:bg-emerald-700 text-white font-bold rounded-xl text-xs tracking-wider transition-all shadow-lg shadow-emerald-650/10">
                                    <i class="fa-solid fa-check mr-1.5"></i> VÀO CA
                                </button>
                                <button onclick="handleTerminalAttendance('checkout')" class="py-3 bg-amber-600 hover:bg-amber-500 active:bg-amber-700 text-white font-bold rounded-xl text-xs tracking-wider transition-all shadow-lg shadow-amber-650/10">
                                    <i class="fa-solid fa-arrow-right-to-bracket mr-1.5"></i> RA CA
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Complete History Logs -->
                    <div class="glass-panel p-5 rounded-2xl lg:col-span-2 space-y-4">
                        <div class="flex items-center justify-between">
                            <h3 class="font-bold text-white text-base">Toàn bộ lịch sử điểm danh</h3>
                            <div class="relative w-48">
                                <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-500 text-[10px]"></i>
                                <input type="text" id="search-log-input" onkeyup="filterLogsTable()" placeholder="Lọc theo tên..." class="w-full bg-slate-950 border border-slate-850 rounded-lg pl-7 pr-3 py-1.5 text-[10px] text-slate-300 outline-none focus:border-brand-500">
                            </div>
                        </div>

                        <div class="overflow-x-auto custom-scrollbar max-h-[360px]">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="bg-slate-900/30 border-b border-slate-800 text-slate-400">
                                        <th class="py-2.5 px-2">Nhân viên</th>
                                        <th class="py-2.5 px-2">Vào ca</th>
                                        <th class="py-2.5 px-2">Ra ca</th>
                                        <th class="py-2.5 px-2">Số giờ</th>
                                        <th class="py-2.5 px-2">Ghi chú nhật ký</th>
                                    </tr>
                                </thead>
                                <tbody id="logs-tbody" class="divide-y divide-slate-800/40">
                                    <tr>
                                        <td colspan="5" class="py-6 text-center text-slate-500">Đang tải lịch sử...</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>


            <!-- ----------------- 5. PAYROLL VIEW ----------------- -->
            <section id="view-payroll" class="tab-view hidden space-y-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-2xl font-bold tracking-tight text-white">Bảng tính lương tháng</h2>
                        <p class="text-slate-400 text-sm">Tính toán và tổng hợp lương thực nhận cho nhân viên dựa trên tổng số giờ làm tích lũy.</p>
                    </div>
                </div>

                <div class="glass-panel p-5 rounded-2xl space-y-5">
                    <div class="flex flex-col sm:flex-row gap-4 items-end bg-slate-900/40 p-4 rounded-xl border border-slate-800/50">
                        <div class="space-y-1.5">
                            <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Chọn năm</label>
                            <select id="payroll-year" class="bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-xs text-slate-200 outline-none focus:border-brand-500">
                                <option value="2026" selected>2026</option>
                                <option value="2027">2027</option>
                            </select>
                        </div>
                        <div class="space-y-1.5">
                            <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Chọn tháng</label>
                            <select id="payroll-month" class="bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-xs text-slate-200 outline-none focus:border-brand-500">
                                <option value="1">Tháng 1</option>
                                <option value="2">Tháng 2</option>
                                <option value="3">Tháng 3</option>
                                <option value="4">Tháng 4</option>
                                <option value="5" selected>Tháng 5</option>
                                <option value="6">Tháng 6</option>
                                <option value="7">Tháng 7</option>
                                <option value="8">Tháng 8</option>
                                <option value="9">Tháng 9</option>
                                <option value="10">Tháng 10</option>
                                <option value="11">Tháng 11</option>
                                <option value="12">Tháng 12</option>
                            </select>
                        </div>
                        <button onclick="calculatePayroll()" class="px-5 py-2 bg-brand-600 hover:bg-brand-500 rounded-lg text-xs font-semibold text-white transition flex items-center gap-2 shadow-lg shadow-brand-650/15">
                            <i class="fa-solid fa-calculator"></i> Tính lương
                        </button>
                    </div>

                    <div class="overflow-x-auto custom-scrollbar">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-900/30 border-b border-slate-800 text-slate-400 font-semibold uppercase tracking-wider text-[10px]">
                                    <th class="p-4">Mã số nhân viên</th>
                                    <th class="p-4">Tên nhân viên</th>
                                    <th class="p-4">Vị trí trực</th>
                                    <th class="p-4">Lương giờ định mức</th>
                                    <th class="p-4">Số ca hoàn thành</th>
                                    <th class="p-4">Tổng số giờ làm</th>
                                    <th class="p-4 text-right">Tổng lương thực nhận</th>
                                </tr>
                            </thead>
                            <tbody id="payroll-tbody" class="divide-y divide-slate-800/50">
                                <tr>
                                    <td colspan="7" class="p-8 text-center text-slate-500">Chọn cấu hình lọc tháng ở trên để bắt đầu tính lương.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="flex justify-end gap-3 pt-3 border-t border-slate-800/40">
                        <button onclick="simulateExportCSV()" class="px-4 py-2 bg-slate-900 hover:bg-slate-850 border border-slate-800 rounded-lg text-xs font-semibold text-slate-300 transition flex items-center gap-2">
                            <i class="fa-solid fa-file-csv text-emerald-500"></i> Xuất Báo Cáo Excel
                        </button>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <!-- Footer Copyright -->
    <footer class="glass-panel border-b-0 border-l-0 border-r-0 py-4 px-6 text-center text-slate-500 text-[10px] mt-auto">
        <p>© 2026 Part-time Employee Management System. Thiết kế bởi Antigravity. Hoạt động trên nền tảng Node.js & Express.</p>
    </footer>


    <!-- ----------------- ADD/EDIT EMPLOYEE MODAL ----------------- -->
    <div id="employee-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
        <div class="bg-slate-900 border border-slate-800 rounded-2xl w-full max-w-md overflow-hidden shadow-2xl flex flex-col">
            <div class="px-5 py-4 border-b border-slate-800 flex items-center justify-between">
                <h4 id="employee-modal-title" class="font-bold text-white text-base">Thêm nhân viên mới</h4>
                <button onclick="closeEmployeeModal()" class="w-6 h-6 rounded-md hover:bg-slate-800 flex items-center justify-center text-slate-400 hover:text-white transition">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            </div>
            
            <form onsubmit="handleEmployeeSubmit(event)" class="p-5 space-y-4 flex-1">
                <input type="hidden" id="emp-id-field">
                
                <div>
                    <label class="block text-xs font-semibold text-slate-400 mb-1.5">Họ và Tên <span class="text-rose-500">*</span></label>
                    <input type="text" id="emp-name-field" required placeholder="VD: Nguyễn Văn An" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2 text-xs focus:border-brand-500 outline-none text-slate-200">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-400 mb-1.5">Số điện thoại</label>
                    <input type="text" id="emp-phone-field" placeholder="VD: 0912345678" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2 text-xs focus:border-brand-500 outline-none text-slate-200">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-400 mb-1.5">Vị trí trực / Phân vai <span class="text-rose-500">*</span></label>
                    <select id="emp-role-field" required class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2.5 text-xs focus:border-brand-500 outline-none text-slate-200">
                        <option value="">-- Chọn vị trí --</option>
                        <option value="Thu ngân (Cashier)">Thu ngân (Cashier)</option>
                        <option value="Phục vụ (Waiter)">Phục vụ (Waiter)</option>
                        <option value="Nhân viên Bếp (Kitchen Staff)">Nhân viên Bếp (Kitchen Staff)</option>
                        <option value="Pha chế (Barista)">Pha chế (Barista)</option>
                        <option value="Bảo vệ (Security)">Bảo vệ (Security)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-400 mb-1.5">Mức lương theo giờ (VND) <span class="text-rose-500">*</span></label>
                    <input type="number" id="emp-wage-field" required placeholder="VD: 25000" min="1000" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2 text-xs focus:border-brand-500 outline-none text-slate-200">
                </div>

                <div class="flex justify-end gap-3 pt-3 border-t border-slate-850 mt-6">
                    <button type="button" onclick="closeEmployeeModal()" class="px-4 py-2 bg-slate-800 hover:bg-slate-750 text-slate-300 font-semibold rounded-lg text-xs transition">Hủy bỏ</button>
                    <button type="submit" class="px-4 py-2 bg-brand-600 hover:bg-brand-500 text-white font-semibold rounded-lg text-xs transition">Lưu cấu hình</button>
                </div>
            </form>
        </div>
    </div>


    <!-- ----------------- ADD SHIFT MODAL ----------------- -->
    <div id="shift-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
        <div class="bg-slate-900 border border-slate-800 rounded-2xl w-full max-w-md overflow-hidden shadow-2xl flex flex-col">
            <div class="px-5 py-4 border-b border-slate-800 flex items-center justify-between">
                <h4 class="font-bold text-white text-base">Phân ca trực cho nhân viên</h4>
                <button onclick="closeShiftModal()" class="w-6 h-6 rounded-md hover:bg-slate-800 flex items-center justify-center text-slate-400 hover:text-white transition">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            </div>
            
            <form onsubmit="handleShiftSubmit(event)" class="p-5 space-y-4 flex-1">
                <div>
                    <label class="block text-xs font-semibold text-slate-400 mb-1.5">Nhân viên được chọn <span class="text-rose-500">*</span></label>
                    <select id="shift-emp-field" required class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2.5 text-xs focus:border-brand-500 outline-none text-slate-200">
                        <option value="">-- Chọn nhân viên --</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-400 mb-1.5">Ngày trực ca <span class="text-rose-500">*</span></label>
                    <input type="date" id="shift-date-field" required class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2 text-xs focus:border-brand-500 outline-none text-slate-200">
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-400 mb-1.5">Giờ bắt đầu <span class="text-rose-500">*</span></label>
                        <input type="time" id="shift-start-field" required class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2 text-xs focus:border-brand-500 outline-none text-slate-200">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-400 mb-1.5">Giờ kết thúc <span class="text-rose-500">*</span></label>
                        <input type="time" id="shift-end-field" required class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2 text-xs focus:border-brand-500 outline-none text-slate-200">
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-3 border-t border-slate-850 mt-6">
                    <button type="button" onclick="closeShiftModal()" class="px-4 py-2 bg-slate-800 hover:bg-slate-750 text-slate-300 font-semibold rounded-lg text-xs transition">Hủy</button>
                    <button type="submit" class="px-4 py-2 bg-brand-600 hover:bg-brand-500 text-white font-semibold rounded-lg text-xs transition">Đặt lịch ngay</button>
                </div>
            </form>
        </div>
    </div>


    <!-- ----------------- JAVASCRIPT APP ENGINE ----------------- -->
    <script>
        // State variables
        let employees = [];
        let shifts = [];
        let timekeepingLogs = [];

        // Application Initialization
        window.addEventListener('DOMContentLoaded', () => {
            // Live clock logic
            setInterval(() => {
                const now = new Date();
                const opt = { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false };
                const formattedTime = now.toLocaleTimeString('vi-VN', opt);
                const formattedDate = now.toLocaleDateString('vi-VN', { weekday: 'long', year: 'numeric', month: 'numeric', day: 'numeric' });
                
                document.getElementById('live-time').innerText = \`\${formattedDate} - \${formattedTime}\`;
                
                const termClock = document.getElementById('terminal-clock');
                if (termClock) termClock.innerText = formattedTime;
            }, 1000);

            // Fetch and render initialization data
            fetchStats();
            fetchEmployees();
            fetchShifts();
            fetchTimekeepingHistory();

            // Set default date for shift modal to today
            const todayStr = new Date().toISOString().split('T')[0];
            document.getElementById('shift-date-field').value = todayStr;
        });

        // --- CORE NAVIGATION ---
        function switchTab(tabName) {
            // Hide all views
            document.querySelectorAll('.tab-view').forEach(view => {
                view.classList.add('hidden');
            });
            // Show selected view
            document.getElementById('view-' + tabName).classList.remove('hidden');

            // Deactivate all sidebar buttons
            document.querySelectorAll('.nav-btn').forEach(btn => {
                btn.classList.remove('bg-brand-600', 'text-white', 'shadow-lg', 'shadow-brand-600/10');
                btn.classList.add('text-slate-400', 'hover:text-slate-200', 'hover:bg-slate-800/40');
            });
            // Activate selected sidebar button
            const activeBtn = document.getElementById('btn-' + tabName);
            if (activeBtn) {
                activeBtn.classList.remove('text-slate-400', 'hover:text-slate-200', 'hover:bg-slate-800/40');
                activeBtn.classList.add('bg-brand-600', 'text-white', 'shadow-lg', 'shadow-brand-600/10');
            }

            // Perform context-specific updates
            if (tabName === 'dashboard') {
                fetchStats();
            } else if (tabName === 'payroll') {
                calculatePayroll();
            }
        }

        // --- TOAST NOTIFICATIONS ---
        function showToast(msg, type = 'success') {
            const toast = document.getElementById('toast');
            const icon = document.getElementById('toast-icon');
            const messageSpan = document.getElementById('toast-msg');

            messageSpan.innerText = msg;
            
            // Clean up styles
            toast.className = "fixed bottom-6 right-6 z-50 flex items-center gap-3 px-4 py-3.5 rounded-xl shadow-xl border text-sm transition-all duration-300 transform translate-y-0 opacity-100";
            
            if (type === 'success') {
                toast.classList.add('bg-slate-900', 'border-emerald-500/30', 'text-emerald-400');
                icon.className = "fa-solid fa-circle-check text-base text-emerald-400";
            } else if (type === 'error') {
                toast.classList.add('bg-slate-900', 'border-rose-500/30', 'text-rose-400');
                icon.className = "fa-solid fa-circle-exclamation text-base text-rose-400";
            } else {
                toast.classList.add('bg-slate-900', 'border-blue-500/30', 'text-blue-400');
                icon.className = "fa-solid fa-circle-info text-base text-blue-400";
            }

            // Dismiss after 3.5 seconds
            setTimeout(() => {
                toast.classList.add('translate-y-10', 'opacity-0');
                setTimeout(() => toast.classList.add('hidden'), 300);
            }, 3500);
        }

        // --- API DATA INTERFACES ---

        // 1. Fetch Stats
        async function fetchStats() {
            try {
                const res = await fetch('/api/dashboard/stats');
                const data = await res.json();

                document.getElementById('stat-total-emp').innerText = data.totalEmployees;
                document.getElementById('stat-today-shifts').innerText = data.todayShifts;
                document.getElementById('stat-active-checkins').innerText = data.activeCheckins;
                document.getElementById('stat-monthly-payroll').innerText = data.estimatedPayroll.toLocaleString('vi-VN') + ' đ';
                document.getElementById('stat-monthly-hours').innerText = \`Đã tích lũy: \${data.totalHoursWorked} giờ\`;
                
                // Update active count summary in timekeeper tab
                const termSummary = document.getElementById('terminal-active-summary');
                if (termSummary) {
                    termSummary.innerText = \`Hiện tại đang có \${data.activeCheckins} nhân viên trong ca làm việc.\`;
                }
            } catch (err) {
                console.error("Error fetching stats:", err);
            }
        }

        // 2. Fetch & Render Employees
        async function fetchEmployees() {
            try {
                const res = await fetch('/api/employees');
                employees = await res.json();

                renderEmployeesTable();
                updateEmployeeSelectors();
            } catch (err) {
                console.error("Error fetching employees:", err);
            }
        }

        function renderEmployeesTable() {
            const tbody = document.getElementById('employees-tbody');
            tbody.innerHTML = '';
            document.getElementById('emp-count-badge').innerText = employees.length;

            if (employees.length === 0) {
                tbody.innerHTML = \`
                    <tr>
                        <td colspan="7" class="p-8 text-center text-slate-500">Chưa có dữ liệu nhân viên. Thêm mới ở góc trên!</td>
                    </tr>
                \`;
                return;
            }

            employees.forEach(emp => {
                const tr = document.createElement('tr');
                tr.className = "hover:bg-slate-900/20 transition-all border-b border-slate-800/40 text-slate-300";
                
                const createdDate = new Date(emp.createdAt).toLocaleDateString('vi-VN');
                
                tr.innerHTML = \`
                    <td class="p-4 font-mono font-semibold text-slate-400">\${emp.id}</td>
                    <td class="p-4 font-semibold text-white">\${emp.name}</td>
                    <td class="p-4 text-slate-400 font-mono">\${emp.phone || '-'}</td>
                    <td class="p-4">
                        <span class="px-2.5 py-1 bg-brand-500/10 border border-brand-500/20 text-brand-300 rounded-lg font-medium text-[10px]">\${emp.role}</span>
                    </td>
                    <td class="p-4 font-semibold font-mono text-slate-200">\${emp.hourlyWage.toLocaleString('vi-VN')} đ</td>
                    <td class="p-4 text-slate-400 font-mono">\${createdDate}</td>
                    <td class="p-4 text-center">
                        <div class="flex items-center justify-center gap-2">
                            <button onclick="editEmployee('\${emp.id}')" class="w-8 h-8 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 transition flex items-center justify-center" title="Sửa thông tin">
                                <i class="fa-solid fa-pen text-xs"></i>
                            </button>
                            <button onclick="deleteEmployee('\${emp.id}')" class="w-8 h-8 rounded-lg bg-rose-500/10 border border-rose-500/20 hover:bg-rose-500 hover:text-white text-rose-400 transition flex items-center justify-center" title="Xóa nhân viên">
                                <i class="fa-solid fa-trash text-xs"></i>
                            </button>
                        </div>
                    </td>
                \`;
                tbody.appendChild(tr);
            });
        }

        function updateEmployeeSelectors() {
            const quickSelect = document.getElementById('quick-att-emp-select');
            const termSelect = document.getElementById('terminal-emp-select');
            const shiftSelect = document.getElementById('shift-emp-field');

            // Save values
            const qVal = quickSelect.value;
            const tVal = termSelect.value;
            const sVal = shiftSelect.value;

            const makeOptions = () => {
                let html = '<option value="">-- Chọn nhân viên --</option>';
                employees.forEach(emp => {
                    html += \`<option value="\${emp.id}">\${emp.name} (\${emp.role})</option>\`;
                });
                return html;
            };

            const opts = makeOptions();
            quickSelect.innerHTML = opts;
            termSelect.innerHTML = opts;
            shiftSelect.innerHTML = opts;

            // Restore values
            quickSelect.value = qVal;
            termSelect.value = tVal;
            shiftSelect.value = sVal;
        }

        // 3. Employee CRUD Handlers
        function openEmployeeModal() {
            document.getElementById('employee-modal-title').innerText = "Thêm nhân viên mới";
            document.getElementById('emp-id-field').value = "";
            document.getElementById('emp-name-field').value = "";
            document.getElementById('emp-phone-field').value = "";
            document.getElementById('emp-role-field').value = "";
            document.getElementById('emp-wage-field').value = "";
            document.getElementById('employee-modal').classList.remove('hidden');
        }

        function closeEmployeeModal() {
            document.getElementById('employee-modal').classList.add('hidden');
        }

        function editEmployee(id) {
            const emp = employees.find(e => e.id === id);
            if (!emp) return;

            document.getElementById('employee-modal-title').innerText = "Cập nhật hồ sơ nhân viên";
            document.getElementById('emp-id-field').value = emp.id;
            document.getElementById('emp-name-field').value = emp.name;
            document.getElementById('emp-phone-field').value = emp.phone;
            document.getElementById('emp-role-field').value = emp.role;
            document.getElementById('emp-wage-field').value = emp.hourlyWage;

            document.getElementById('employee-modal').classList.remove('hidden');
        }

        async function handleEmployeeSubmit(event) {
            event.preventDefault();
            const id = document.getElementById('emp-id-field').value;
            const name = document.getElementById('emp-name-field').value;
            const phone = document.getElementById('emp-phone-field').value;
            const role = document.getElementById('emp-role-field').value;
            const hourlyWage = document.getElementById('emp-wage-field').value;

            const url = id ? \`/api/employees/\${id}\` : '/api/employees';
            const method = id ? 'PUT' : 'POST';

            try {
                const res = await fetch(url, {
                    method,
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ name, phone, role, hourlyWage })
                });

                if (!res.ok) throw new Error("API submit error");

                showToast(id ? "Cập nhật hồ sơ nhân viên thành công!" : "Đã đăng ký thêm nhân viên mới!", "success");
                closeEmployeeModal();
                fetchEmployees();
            } catch (err) {
                showToast("Đã xảy ra lỗi, vui lòng thử lại!", "error");
            }
        }

        async function deleteEmployee(id) {
            if (!confirm("Bạn có chắc chắn muốn ngưng kích hoạt nhân viên này khỏi hệ thống? Dữ liệu lịch làm và chấm công cũ của họ vẫn sẽ được giữ lại.")) {
                return;
            }

            try {
                const res = await fetch(\`/api/employees/\${id}\`, { method: 'DELETE' });
                if (!res.ok) throw new Error("API delete error");

                showToast("Nhân viên đã được chuyển sang trạng thái ngưng hoạt động.", "success");
                fetchEmployees();
            } catch (err) {
                showToast("Không thể xóa nhân viên này!", "error");
            }
        }

        function filterEmployeesTable() {
            const query = document.getElementById('search-emp-input').value.toLowerCase();
            const tbody = document.getElementById('employees-tbody');
            const rows = tbody.getElementsByTagName('tr');

            for (let i = 0; i < rows.length; i++) {
                const nameCell = rows[i].getElementsByTagName('td')[1];
                if (nameCell) {
                    const text = nameCell.textContent || nameCell.innerText;
                    rows[i].style.display = text.toLowerCase().indexOf(query) > -1 ? "" : "none";
                }
            }
        }

        // 4. Fetch & Render Shifts
        async function fetchShifts() {
            try {
                const res = await fetch('/api/shifts');
                shifts = await res.json();
                renderShiftsTable();
            } catch (err) {
                console.error("Error fetching shifts:", err);
            }
        }

        function renderShiftsTable() {
            const tbody = document.getElementById('shifts-tbody');
            tbody.innerHTML = '';

            if (shifts.length === 0) {
                tbody.innerHTML = \`
                    <tr>
                        <td colspan="7" class="p-8 text-center text-slate-500">Chưa có lịch phân ca trực nào được tạo lập.</td>
                    </tr>
                \`;
                return;
            }

            // Filter
            const filterDate = document.getElementById('filter-shift-date').value;
            let displayShifts = shifts;
            if (filterDate) {
                displayShifts = shifts.filter(s => s.date === filterDate);
            }

            // Sort shifts (newest date first)
            displayShifts.sort((a, b) => new Date(b.date + 'T' + b.startTime) - new Date(a.date + 'T' + a.startTime));

            displayShifts.forEach(shift => {
                const tr = document.createElement('tr');
                tr.className = "hover:bg-slate-900/20 transition border-b border-slate-800/40 text-slate-300";
                
                // Status badge
                let statusBadge = '';
                if (shift.status === 'Completed') {
                    statusBadge = '<span class="px-2 py-0.5 bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 rounded text-[10px] font-semibold"><i class="fa-solid fa-circle text-[6px] mr-1"></i>Đã xong ca</span>';
                } else if (shift.status === 'Cancelled') {
                    statusBadge = '<span class="px-2 py-0.5 bg-rose-500/10 border border-rose-500/20 text-rose-400 rounded text-[10px] font-semibold"><i class="fa-solid fa-circle text-[6px] mr-1"></i>Hủy ca trực</span>';
                } else {
                    statusBadge = '<span class="px-2 py-0.5 bg-amber-500/10 border border-amber-500/20 text-amber-400 rounded text-[10px] font-semibold animate-pulse"><i class="fa-solid fa-circle text-[6px] mr-1"></i>Đang lập lịch</span>';
                }

                // Date formatting
                const formattedDate = new Date(shift.date).toLocaleDateString('vi-VN', { weekday: 'short', month: 'numeric', day: 'numeric' });

                tr.innerHTML = \`
                    <td class="p-4 font-mono font-semibold text-slate-500 text-[11px]">\${shift.id}</td>
                    <td class="p-4 font-semibold text-white">\${shift.employeeName}</td>
                    <td class="p-4 text-slate-400">\${shift.role}</td>
                    <td class="p-4 font-mono text-slate-300">\${formattedDate} (\${shift.date})</td>
                    <td class="p-4 font-mono text-slate-200 font-semibold">\${shift.startTime} - \${shift.endTime}</td>
                    <td class="p-4">\${statusBadge}</td>
                    <td class="p-4 text-center">
                        <div class="flex items-center justify-center gap-1.5">
                            \${shift.status === 'Scheduled' ? \`
                                <button onclick="updateShiftStatus('\${shift.id}', 'Completed')" class="px-2 py-1 bg-emerald-600/20 border border-emerald-500/30 hover:bg-emerald-600 text-emerald-400 hover:text-white rounded text-[10px] font-medium transition">Hoàn thành</button>
                                <button onclick="updateShiftStatus('\${shift.id}', 'Cancelled')" class="px-2 py-1 bg-rose-600/20 border border-rose-500/30 hover:bg-rose-600 text-rose-400 hover:text-white rounded text-[10px] font-medium transition">Hủy ca</button>
                            \` : \`<span class="text-slate-550 text-[10px] font-medium">Bàn giao lưu trữ</span>\`}
                        </div>
                    </td>
                \`;
                tbody.appendChild(tr);
            });
        }

        function openShiftModal() {
            document.getElementById('shift-emp-field').value = "";
            document.getElementById('shift-start-field').value = "08:00";
            document.getElementById('shift-end-field').value = "12:00";
            document.getElementById('shift-modal').classList.remove('hidden');
        }

        function closeShiftModal() {
            document.getElementById('shift-modal').classList.add('hidden');
        }

        async function handleShiftSubmit(event) {
            event.preventDefault();
            const employeeId = document.getElementById('shift-emp-field').value;
            const date = document.getElementById('shift-date-field').value;
            const startTime = document.getElementById('shift-start-field').value;
            const endTime = document.getElementById('shift-end-field').value;

            try {
                const res = await fetch('/api/shifts', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ employeeId, date, startTime, endTime })
                });

                if (!res.ok) throw new Error("API post shift error");

                showToast("Đã lập lịch phân ca làm việc mới cho nhân viên!", "success");
                closeShiftModal();
                fetchShifts();
                fetchStats();
            } catch (err) {
                showToast("Có lỗi xảy ra, vui lòng điền đủ các trường!", "error");
            }
        }

        async function updateShiftStatus(id, status) {
            try {
                const res = await fetch(\`/api/shifts/\${id}\`, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ status })
                });

                if (!res.ok) throw new Error("API update shift error");

                showToast(\`Đã cập nhật trạng thái ca: \${status === 'Completed' ? 'Hoàn thành' : 'Đã hủy ca'}\`, "info");
                fetchShifts();
                fetchStats();
            } catch (err) {
                showToast("Không thể cập nhật ca làm!", "error");
            }
        }

        function filterShiftsTable() {
            renderShiftsTable();
        }

        function clearShiftDateFilter() {
            document.getElementById('filter-shift-date').value = '';
            renderShiftsTable();
        }

        // 5. Fetch & Render Timekeeping
        async function fetchTimekeepingHistory() {
            try {
                const res = await fetch('/api/timekeeping/history');
                timekeepingLogs = await res.json();
                
                renderTimekeepingLogs();
                renderDashboardAttendance();
            } catch (err) {
                console.error("Error fetching logs:", err);
            }
        }

        function renderTimekeepingLogs() {
            const tbody = document.getElementById('logs-tbody');
            tbody.innerHTML = '';

            if (timekeepingLogs.length === 0) {
                tbody.innerHTML = \`
                    <tr>
                        <td colspan="5" class="py-8 text-center text-slate-500">Chưa có nhật ký chấm công trong hệ thống.</td>
                    </tr>
                \`;
                return;
            }

            timekeepingLogs.forEach(log => {
                const tr = document.createElement('tr');
                tr.className = "hover:bg-slate-900/10 border-b border-slate-800/40 text-slate-300";
                
                const checkinStr = new Date(log.checkInTime).toLocaleString('vi-VN');
                const checkoutStr = log.checkOutTime ? new Date(log.checkOutTime).toLocaleString('vi-VN') : '-';
                
                let hourBadge = '';
                if (log.checkOutTime) {
                    hourBadge = \`<span class="px-2 py-0.5 bg-violet-500/10 border border-violet-500/20 text-violet-300 rounded font-mono font-bold text-[10px]">\${log.actualHours} h</span>\`;
                } else {
                    hourBadge = '<span class="px-2 py-0.5 bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 rounded text-[10px] font-semibold animate-pulse"><i class="fa-solid fa-clock-rotate-left mr-1"></i>Đang trực</span>';
                }

                tr.innerHTML = \`
                    <td class="py-3 px-2">
                        <p class="font-semibold text-white text-[12px]">\${log.employeeName}</p>
                        <p class="text-[10px] text-slate-400">\${log.role}</p>
                    </td>
                    <td class="py-3 px-2 font-mono text-[11px] text-slate-350">\${checkinStr}</td>
                    <td class="py-3 px-2 font-mono text-[11px] text-slate-350">\${checkoutStr}</td>
                    <td class="py-3 px-2">\${hourBadge}</td>
                    <td class="py-3 px-2 text-slate-400 max-w-xs truncate" title="\${log.notes || ''}">\${log.notes || '-'}</td>
                \`;
                tbody.appendChild(tr);
            });
        }

        function renderDashboardAttendance() {
            const tbody = document.getElementById('dashboard-time-tbody');
            tbody.innerHTML = '';

            // Get only today's records or active ones
            const todayStr = new Date().toISOString().split('T')[0];
            const list = timekeepingLogs.filter(log => 
                log.checkInTime.startsWith(todayStr) || !log.checkOutTime
            ).slice(0, 5); // Limit to top 5 for dashboard screen

            if (list.length === 0) {
                tbody.innerHTML = \`
                    <tr>
                        <td colspan="6" class="py-6 text-center text-slate-500">Hôm nay chưa có ai Check-in ca.</td>
                    </tr>
                \`;
                return;
            }

            list.forEach(log => {
                const tr = document.createElement('tr');
                tr.className = "hover:bg-slate-900/10 border-b border-slate-800/40 text-slate-300";

                const cIn = new Date(log.checkInTime).toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' });
                const cOut = log.checkOutTime ? new Date(log.checkOutTime).toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' }) : '-';

                let statusBadge = '';
                if (log.checkOutTime) {
                    statusBadge = '<span class="px-2 py-0.5 bg-slate-800 text-slate-400 rounded-full font-medium text-[9px]"><i class="fa-solid fa-check text-[7px] mr-1 text-emerald-400"></i>Đã xong ca</span>';
                } else {
                    statusBadge = '<span class="px-2 py-0.5 bg-emerald-500/15 text-emerald-400 rounded-full font-medium text-[9px] animate-pulse"><i class="fa-solid fa-spinner text-[7px] mr-1 animate-spin"></i>Đang trực ca</span>';
                }

                tr.innerHTML = \`
                    <td class="py-3 font-semibold text-white">\${log.employeeName}</td>
                    <td class="py-3 text-slate-400">\${log.role}</td>
                    <td class="py-3 font-mono">\${cIn}</td>
                    <td class="py-3 font-mono">\${cOut}</td>
                    <td class="py-3 font-mono font-bold text-slate-200">\${log.checkOutTime ? log.actualHours + ' h' : '-'}</td>
                    <td class="py-3 text-right">\${statusBadge}</td>
                \`;
                tbody.appendChild(tr);
            });
        }

        // Attendance Execution API Handlers
        async function handleAttendance(employeeId, action, notes) {
            if (!employeeId) {
                showToast("Bạn phải chọn một nhân viên để ghi nhận điểm danh!", "error");
                return;
            }

            const url = \`/api/timekeeping/\${action}\`;
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ employeeId, notes })
                });

                const data = await res.json();
                if (!res.ok) {
                    showToast(data.error || "Giao dịch lỗi!", "error");
                    return;
                }

                showToast(\`\${action === 'checkin' ? 'Vào ca thành công! Bắt đầu ghi giờ.' : 'Ra ca hoàn tất! Lương ca trực đã được tính lũy.'}\`, "success");
                
                // Clear fields
                document.getElementById('quick-att-notes').value = '';
                document.getElementById('terminal-notes').value = '';
                
                // Reload tables
                fetchTimekeepingHistory();
                fetchShifts();
                fetchStats();
            } catch (err) {
                showToast("Lỗi kết nối máy chủ điểm danh!", "error");
            }
        }

        function handleQuickAttendance(action) {
            const empId = document.getElementById('quick-att-emp-select').value;
            const notes = document.getElementById('quick-att-notes').value;
            handleAttendance(empId, action, notes);
        }

        function handleTerminalAttendance(action) {
            const empId = document.getElementById('terminal-emp-select').value;
            const notes = document.getElementById('terminal-notes').value;
            handleAttendance(empId, action, notes);
        }

        function filterLogsTable() {
            const query = document.getElementById('search-log-input').value.toLowerCase();
            const tbody = document.getElementById('logs-tbody');
            const rows = tbody.getElementsByTagName('tr');

            for (let i = 0; i < rows.length; i++) {
                const nameCell = rows[i].getElementsByTagName('td')[0];
                if (nameCell) {
                    const text = nameCell.textContent || nameCell.innerText;
                    rows[i].style.display = text.toLowerCase().indexOf(query) > -1 ? "" : "none";
                }
            }
        }

        // 6. Fetch & Calculate Monthly Payroll
        async function calculatePayroll() {
            const year = document.getElementById('payroll-year').value;
            const month = document.getElementById('payroll-month').value;
            const tbody = document.getElementById('payroll-tbody');

            tbody.innerHTML = \`
                <tr>
                    <td colspan="7" class="p-8 text-center text-slate-500">Đang tổng hợp dữ liệu và tính lương...</td>
                </tr>
            \`;

            try {
                const res = await fetch(\`/api/payroll?year=\${year}&month=\${month}\`);
                const data = await res.json();
                
                tbody.innerHTML = '';
                if (data.report.length === 0) {
                    tbody.innerHTML = \`
                        <tr>
                            <td colspan="7" class="p-8 text-center text-slate-500">Tháng này chưa ghi nhận ca làm hay chấm công thành công nào.</td>
                        </tr>
                    \`;
                    return;
                }

                data.report.forEach(p => {
                    const tr = document.createElement('tr');
                    tr.className = "hover:bg-slate-900/20 border-b border-slate-800/40 text-slate-350";
                    
                    tr.innerHTML = \`
                        <td class="p-4 font-mono text-slate-400 font-semibold">\${p.employeeId}</td>
                        <td class="p-4 font-semibold text-white text-[12px]">\${p.name}</td>
                        <td class="p-4 text-slate-400">\${p.role}</td>
                        <td class="p-4 font-mono text-slate-300">\${p.hourlyWage.toLocaleString('vi-VN')} đ</td>
                        <td class="p-4 font-mono text-slate-300 font-semibold">\${p.shiftsCount} ca</td>
                        <td class="p-4 font-mono text-violet-300 font-bold">\${p.totalHours} giờ</td>
                        <td class="p-4 text-right font-mono font-bold text-amber-400 text-[13px]">\${p.totalWage.toLocaleString('vi-VN')} đ</td>
                    \`;
                    tbody.appendChild(tr);
                });
            } catch (err) {
                tbody.innerHTML = \`
                    <tr>
                        <td colspan="7" class="p-8 text-center text-rose-500">Không thể kết nối đến máy chủ tính lương!</td>
                    </tr>
                \`;
            }
        }

        function simulateExportCSV() {
            const year = document.getElementById('payroll-year').value;
            const month = document.getElementById('payroll-month').value;
            showToast(\`Đã chuẩn bị tệp báo cáo lương tháng \${month}/\${year}. Trình duyệt đang đóng gói Excel... \`, "info");
            
            setTimeout(() => {
                showToast("Xuất Excel mô phỏng thành công! (Dữ liệu sẵn sàng tải xuống)", "success");
            }, 1500);
        }
    </script>
</body>
</html>
    `);
});

// Start express server listener
app.listen(PORT, () => {
    console.log(`=============================================================`);
    console.log(`PARTTIME EMPLOYEE MANAGER SERVER IS SUCCESSFULLY INITIATED!`);
    console.log(`API URL   : http://localhost:${PORT}/api`);
    console.log(`Dashboard : http://localhost:${PORT}`);
    console.log(`Database  : ${DB_PATH}`);
    console.log(`=============================================================`);
});
