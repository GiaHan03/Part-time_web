<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hệ Thống Quản Lý Nhân Viên Làm Thêm (Part-time)</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

        @include('dashboard.styles')

</head>

<body class="text-slate-800 min-h-screen flex flex-col font-sans">

        @include('dashboard.header')
<!-- Global Alert Banner -->
    <div id="global-shift-alert" class="hidden bg-rose-500/90 border-b border-rose-600 px-6 py-2.5 text-white shadow-md relative z-30 flex items-center justify-center gap-3 transition-all duration-500">
        <i class="fa-solid fa-bullhorn text-sm animate-bounce shrink-0"></i>
        <div id="global-shift-alert-text" class="text-xs font-bold tracking-wide text-center"></div>
    </div>

    <div class="flex flex-1">
            @include('dashboard.sidebar')
<!-- Main Content Area -->
        <main class="flex-1 p-6 pb-24 lg:pb-6 overflow-y-auto custom-scrollbar flex flex-col gap-6">

            <!-- ALERT MESSAGE CONTAINER -->
            <div id="toast"
                class="hidden fixed bottom-6 right-6 z-50 flex items-center gap-3 px-4 py-3.5 rounded-xl shadow-xl border text-sm transition-all duration-300 transform translate-y-10 opacity-0">
                <i id="toast-icon" class="fa-solid"></i>
                <span id="toast-msg">Thông báo ở đây</span>
            </div>

                @include('dashboard.tabs.dashboard')
    @include('dashboard.tabs.employees')
    @include('dashboard.tabs.shifts')
    @include('dashboard.tabs.timekeeping')
    @include('dashboard.tabs.payroll')
    @include('dashboard.tabs.reports')
    @include('dashboard.tabs.permissions')
    @include('dashboard.tabs.systemlogs')
    @include('dashboard.tabs.settings')
        </main>
    </div>
<!-- Footer Copyright -->
    <footer
        class="glass-panel border-b-0 border-l-0 border-r-0 py-4 px-6 text-center text-slate-500 text-[10px] mt-auto">
        <p>© 2026 Part-time Employee Management System. Thiết kế bởi Antigravity. Hoạt động trên nền tảng Node.js &
            Express.</p>
    </footer>

    <!-- Mobile Bottom Navigation Bar (visible only on small screens) -->
    <nav
        class="lg:hidden fixed bottom-0 left-0 right-0 z-40 dark-mobile-nav border-t border-white/10 flex items-center justify-start px-2 py-2 overflow-x-auto custom-scrollbar gap-2">
        @can('view_dashboard')
            <button onclick="switchTab('dashboard')" id="mob-btn-dashboard"
                class="mob-nav-btn shrink-0 flex flex-col items-center gap-1 px-3 py-2 rounded-xl text-brand-400 bg-brand-600/20 transition-all min-w-[64px]">
                <i class="fa-solid fa-chart-pie text-sm"></i>
                <span class="text-[9px] font-semibold">Tổng quan</span>
            </button>
        @endcan
        @can('view_employees')
            <button onclick="switchTab('employees')" id="mob-btn-employees"
                class="mob-nav-btn shrink-0 flex flex-col items-center gap-1 px-3 py-2 rounded-xl text-slate-400 hover:text-slate-200 transition-all min-w-[64px]">
                <i class="fa-solid fa-users text-sm"></i>
                <span class="text-[9px] font-semibold">Nhân viên</span>
            </button>
        @endcan
        @can('view_shifts')
            <button onclick="switchTab('shifts')" id="mob-btn-shifts"
                class="mob-nav-btn shrink-0 flex flex-col items-center gap-1 px-3 py-2 rounded-xl text-slate-400 hover:text-slate-200 transition-all min-w-[64px]">
                <i class="fa-solid fa-calendar-days text-sm"></i>
                <span class="text-[9px] font-semibold">Ca làm</span>
            </button>
        @endcan
        @can('view_timekeeping')
            <button onclick="switchTab('timekeeping')" id="mob-btn-timekeeping"
                class="mob-nav-btn shrink-0 flex flex-col items-center gap-1 px-3 py-2 rounded-xl text-slate-400 hover:text-slate-200 transition-all min-w-[64px]">
                <i class="fa-solid fa-clock text-sm"></i>
                <span class="text-[9px] font-semibold">Điểm danh</span>
            </button>
        @endcan
        @can('view_payroll')
            <button onclick="switchTab('payroll')" id="mob-btn-payroll"
                class="mob-nav-btn shrink-0 flex flex-col items-center gap-1 px-3 py-2 rounded-xl text-slate-400 hover:text-slate-200 transition-all min-w-[64px]">
                <i class="fa-solid fa-wallet text-sm"></i>
                <span class="text-[9px] font-semibold">Lương</span>
            </button>
        @endcan
        @can('view_reports')
            <button onclick="switchTab('reports')" id="mob-btn-reports"
                class="mob-nav-btn shrink-0 flex flex-col items-center gap-1 px-3 py-2 rounded-xl text-slate-400 hover:text-slate-200 transition-all min-w-[64px]">
                <i class="fa-solid fa-file-invoice text-sm"></i>
                <span class="text-[9px] font-semibold">Báo cáo</span>
            </button>
        @endcan
        @can('view_permissions')
            <button onclick="switchTab('permissions')" id="mob-btn-permissions"
                class="mob-nav-btn shrink-0 flex flex-col items-center gap-1 px-3 py-2 rounded-xl text-slate-400 hover:text-slate-200 transition-all min-w-[64px]">
                <i class="fa-solid fa-user-shield text-sm"></i>
                <span class="text-[9px] font-semibold">Phân quyền</span>
            </button>
        @endcan
        @can('view_logs')
            <button onclick="switchTab('systemlogs')" id="mob-btn-systemlogs"
                class="mob-nav-btn shrink-0 flex flex-col items-center gap-1 px-3 py-2 rounded-xl text-slate-400 hover:text-slate-200 transition-all min-w-[64px]">
                <i class="fa-solid fa-clipboard-list text-sm"></i>
                <span class="text-[9px] font-semibold">Nhật ký</span>
            </button>
        @endcan
        @can('manage_settings')
            <button onclick="switchTab('settings')" id="mob-btn-settings"
                class="mob-nav-btn shrink-0 flex flex-col items-center gap-1 px-3 py-2 rounded-xl text-slate-400 hover:text-slate-200 transition-all min-w-[64px]">
                <i class="fa-solid fa-gear text-sm"></i>
                <span class="text-[9px] font-semibold">Cài đặt</span>
            </button>
        @endcan
    </nav>


        @include('dashboard.modals.employee-modal')
    @include('dashboard.modals.shift-modal')
    @include('dashboard.modals.register-shift-modal')
    @include('dashboard.modals.edit-shift-employee-modal')
    @include('dashboard.modals.payroll-adjustment-modal')
    @include('dashboard.modals.payslip-modal')
    @include('dashboard.scripts')
</body>

</html>