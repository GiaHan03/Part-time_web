<!-- ----------------- 1. DASHBOARD VIEW ----------------- -->
            <section id="view-dashboard" class="tab-view space-y-6">
                <!-- Greeting -->
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <h2 class="text-2xl font-bold tracking-tight text-white">Xin chào <span
                                class="text-brand-400">{{ auth()->user()->name }}</span> 👋</h2>
                        <p class="text-slate-400 text-sm mt-1">Hôm nay: {{ now()->format('d/m/Y') }} - <span
                                id="current-day-name"></span></p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button onclick="fetchStats(); showToast('Đã làm mới dữ liệu!', 'info');"
                            class="px-3.5 py-2 bg-slate-850 border border-slate-700 hover:bg-slate-850/80 rounded-lg text-xs font-semibold text-slate-200 transition flex items-center gap-2 shadow-lg">
                            <i class="fa-solid fa-arrows-rotate"></i> Làm mới dữ liệu
                        </button>
                    </div>
                </div>

                <!-- Row 1: KPI Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <!-- Total Employees -->
                    <div
                        class="glass-card p-5 rounded-2xl flex items-center justify-between hover:-translate-y-1 transition-transform duration-300">
                        <div class="space-y-1">
                            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Tổng nhân viên</p>
                            <h3 class="text-3xl font-extrabold tracking-tight text-white" id="stat-total-emp">0</h3>
                        </div>
                        <div
                            class="w-12 h-12 rounded-xl bg-violet-500/10 border border-violet-500/20 flex items-center justify-center text-violet-400 shadow-[0_0_15px_rgba(139,92,246,0.2)]">
                            <i class="fa-solid fa-users text-xl"></i>
                        </div>
                    </div>

                    <!-- Active Checkins -->
                    <div
                        class="glass-card p-5 rounded-2xl flex items-center justify-between hover:-translate-y-1 transition-transform duration-300">
                        <div class="space-y-1">
                            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Đang làm</p>
                            <h3 class="text-3xl font-extrabold tracking-tight text-emerald-400"
                                id="stat-active-checkins">0</h3>
                        </div>
                        <div
                            class="w-12 h-12 rounded-xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-400 shadow-[0_0_15px_rgba(16,185,129,0.2)]">
                            <i class="fa-solid fa-user-clock text-xl animate-pulse"></i>
                        </div>
                    </div>

                    <!-- Shifts Today -->
                    <div
                        class="glass-card p-5 rounded-2xl flex items-center justify-between hover:-translate-y-1 transition-transform duration-300">
                        <div class="space-y-1">
                            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Ca hôm nay</p>
                            <h3 class="text-3xl font-extrabold tracking-tight text-blue-400" id="stat-today-shifts">0
                            </h3>
                        </div>
                        <div
                            class="w-12 h-12 rounded-xl bg-blue-500/10 border border-blue-500/20 flex items-center justify-center text-blue-400 shadow-[0_0_15px_rgba(59,130,246,0.2)]">
                            <i class="fa-solid fa-calendar-day text-xl"></i>
                        </div>
                    </div>

                    <!-- Estimated Payroll -->
                    <div
                        class="glass-card p-5 rounded-2xl flex items-center justify-between hover:-translate-y-1 transition-transform duration-300">
                        <div class="space-y-1">
                            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Chi phí lương</p>
                            <h3 class="text-xl font-bold tracking-tight text-amber-400" id="stat-monthly-payroll">0 đ
                            </h3>
                        </div>
                        <div
                            class="w-12 h-12 rounded-xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-center text-amber-400 shadow-[0_0_15px_rgba(245,158,11,0.2)]">
                            <i class="fa-solid fa-money-bill-wave text-xl"></i>
                        </div>
                    </div>
                </div>

                <!-- Row 2: Charts & Today Schedule -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Biểu đồ giờ làm tuần này -->
                    <div class="glass-panel p-5 rounded-2xl flex flex-col shadow-lg">
                        <div class="flex items-center gap-2 mb-6">
                            <i class="fa-solid fa-chart-bar text-brand-400"></i>
                            <h3 class="font-bold text-white text-base">Biểu đồ giờ làm 7 ngày qua</h3>
                        </div>
                        <div class="flex-1 flex flex-col justify-center space-y-3" id="weekly-hours-chart">
                            <div class="text-center text-slate-500 text-xs py-4">Đang tải biểu đồ...</div>
                        </div>
                    </div>

                    <!-- Lịch ca hôm nay -->
                    <div class="glass-panel p-5 rounded-2xl flex flex-col shadow-lg">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center gap-2">
                                <i class="fa-solid fa-calendar-check text-blue-400"></i>
                                <h3 class="font-bold text-white text-base">Lịch ca hôm nay</h3>
                            </div>
                            <span
                                class="px-2 py-0.5 bg-blue-500/10 text-blue-400 rounded-full text-[10px] font-semibold border border-blue-500/20"
                                id="today-shifts-count">0 ca</span>
                        </div>
                        <div class="flex-1 overflow-y-auto custom-scrollbar pr-2 space-y-3" id="today-schedule-list"
                            style="max-height: 230px;">
                            <div class="text-center text-slate-500 text-xs py-4">Đang tải lịch ca...</div>
                        </div>
                    </div>
                </div>

                <!-- Row 3: Recent Checkins & Outstanding Employees -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Check-in gần đây -->
                    <div class="glass-panel p-5 rounded-2xl flex flex-col shadow-lg">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center gap-2">
                                <i class="fa-solid fa-clock-rotate-left text-emerald-400"></i>
                                <h3 class="font-bold text-white text-base">Check-in gần đây</h3>
                            </div>
                        </div>
                        <div class="space-y-3" id="recent-checkins-list">
                            <div class="text-center text-slate-500 text-xs py-4">Đang tải lịch sử...</div>
                        </div>
                    </div>

                    <!-- Nhân viên nổi bật & Biểu đồ lương -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <!-- Nhân viên nổi bật -->
                        <div class="glass-panel p-5 rounded-2xl flex flex-col shadow-lg">
                            <div class="flex items-center gap-2 mb-4">
                                <i class="fa-solid fa-star text-amber-400"></i>
                                <h3 class="font-bold text-white text-base">Nhân viên nổi bật</h3>
                            </div>
                            <div class="space-y-4" id="top-employees-list">
                                <div class="text-center text-slate-500 text-xs py-4">Đang tải...</div>
                            </div>
                        </div>

                        <!-- Biểu đồ chi phí lương -->
                        <div class="glass-panel p-5 rounded-2xl flex flex-col shadow-lg">
                            <div class="flex items-center gap-2 mb-5">
                                <i class="fa-solid fa-money-check-dollar text-rose-400"></i>
                                <h3 class="font-bold text-white text-base">Chi phí lương</h3>
                            </div>
                            <div class="flex-1 flex flex-col justify-center space-y-4" id="payroll-chart">
                                <div class="text-center text-slate-500 text-xs py-4">Đang tải biểu đồ...</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Row 4: System Notifications -->
                <div
                    class="glass-panel p-5 rounded-2xl flex items-start gap-4 border-l-4 border-brand-500 shadow-lg relative overflow-hidden group">
                    <div
                        class="absolute -right-10 -top-10 w-32 h-32 bg-brand-500/5 rounded-full blur-2xl group-hover:bg-brand-500/10 transition-colors">
                    </div>
                    <div
                        class="w-10 h-10 rounded-full bg-brand-500/20 flex items-center justify-center text-brand-400 shrink-0 shadow-[0_0_15px_rgba(14,165,233,0.3)]">
                        <i class="fa-solid fa-bell"></i>
                    </div>
                    <div class="z-10 relative w-full" id="system-notifications-content">
                        <h3 class="font-bold text-white text-sm mb-1">Thông báo hệ thống</h3>
                        <p class="text-xs text-slate-400 leading-relaxed">
                            Chào mừng bạn đến với phiên bản giao diện Dashboard mới. Hệ thống đang tự động theo dõi và
                            cập nhật chi phí lương cùng lịch biểu ca làm theo thời gian thực.
                        </p>
                    </div>
                </div>
            </section>
