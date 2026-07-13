<!-- Sidebar Navigation -->
        <aside class="w-64 dark-sidebar border-t-0 border-l-0 hidden lg:flex flex-col justify-between p-4 gap-6">
            <nav class="space-y-5 overflow-y-auto custom-scrollbar pr-2 h-full">
                <!-- DASHBOARD -->
                @can('view_dashboard')
                    <button onclick="switchTab('dashboard')" id="btn-dashboard"
                        class="nav-btn w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-200 bg-brand-600 text-white shadow-lg shadow-brand-600/10">
                        <i class="fa-solid fa-chart-pie text-base w-5 text-center"></i>
                        <span>Dashboard</span>
                    </button>
                @endcan

                <!-- NHÂN VIÊN -->
                @can('view_employees')
                    <button onclick="switchTab('employees')" id="btn-employees"
                        class="nav-btn w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-200 text-slate-400 hover:text-slate-200 hover:bg-slate-800/40">
                        <i class="fa-solid fa-users text-base w-5 text-center"></i>
                        <span>Nhân viên</span>
                    </button>
                @endcan

                <!-- CA LÀM -->
                @can('view_shifts')
                    <button onclick="switchTab('shifts')" id="btn-shifts"
                        class="nav-btn w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-200 text-slate-400 hover:text-slate-200 hover:bg-slate-800/40">
                        <i class="fa-solid fa-calendar-days text-base w-5 text-center"></i>
                        <span>Lịch làm việc</span>
                    </button>
                @endcan

                <!-- CHẤM CÔNG -->
                @can('view_timekeeping')
                    <button onclick="switchTab('timekeeping')" id="btn-timekeeping"
                        class="nav-btn w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-200 text-slate-400 hover:text-slate-200 hover:bg-slate-800/40">
                        <i class="fa-solid fa-clock text-base w-5 text-center"></i>
                        <span>Chấm công</span>
                    </button>
                @endcan

                <!-- LƯƠNG -->
                @can('view_payroll')
                    <button onclick="switchTab('payroll')" id="btn-payroll"
                        class="nav-btn w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-200 text-slate-400 hover:text-slate-200 hover:bg-slate-800/40">
                        <i class="fa-solid fa-file-invoice-dollar text-base w-5 text-center"></i>
                        <span>Lương</span>
                    </button>
                @endcan

                <!-- BÁO CÁO -->
                @can('view_reports')
                    <button onclick="switchTab('reports')" id="btn-reports"
                        class="nav-btn w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-200 text-slate-400 hover:text-slate-200 hover:bg-slate-800/40">
                        <i class="fa-solid fa-chart-bar text-base w-5 text-center"></i>
                        <span>Báo cáo</span>
                    </button>
                @endcan

                <!-- PHÂN QUYỀN -->
                @can('view_permissions')
                    <button onclick="switchTab('permissions')" id="btn-permissions"
                        class="nav-btn w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-200 text-slate-400 hover:text-slate-200 hover:bg-slate-800/40">
                        <i class="fa-solid fa-user-shield text-base w-5 text-center"></i>
                        <span>Phân quyền</span>
                    </button>
                @endcan

                <!-- CÀI ĐẶT -->
                @can('manage_settings')
                    <button onclick="switchTab('settings')" id="btn-settings"
                        class="nav-btn w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-200 text-slate-400 hover:text-slate-200 hover:bg-slate-800/40 mb-4">
                        <i class="fa-solid fa-gear text-base w-5 text-center"></i>
                        <span>Cài đặt</span>
                    </button>
                @endcan
            </nav>

            <div class="p-3 bg-slate-900/60 border border-slate-800/80 rounded-xl">
                <div class="flex items-center gap-2.5 mb-1.5">
                    <i class="fa-solid fa-database text-brand-400 text-xs"></i>
                    <p class="text-xs font-semibold text-slate-300">File Storage</p>
                </div>
                <p class="text-[10px] text-slate-400 leading-relaxed">
                    Dữ liệu được lưu tự động tại file <code
                        class="text-brand-300 font-mono text-[9px]">database.json</code> trong thư mục dự án.
                </p>
            </div>
        </aside>
