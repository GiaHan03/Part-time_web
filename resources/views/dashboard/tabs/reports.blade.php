<!-- ----------------- 6. REPORTS VIEW ----------------- -->
            <section id="view-reports" class="tab-view hidden space-y-6">
                <div>
                    <h2 class="text-2xl font-bold tracking-tight text-white">Thống kê & Báo cáo Lương</h2>
                    <p class="text-slate-400 text-sm">Tổng quan quỹ lương, trung bình và các biểu đồ hiệu suất.</p>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-slate-900/40 border border-slate-800/50 p-5 rounded-xl shadow-lg">
                        <div class="text-slate-400 text-[11px] font-semibold uppercase tracking-wider mb-2">Quỹ lương tháng</div>
                        <div class="text-2xl font-bold text-white font-mono" id="stat-total-budget">0 đ</div>
                    </div>
                    <div class="bg-slate-900/40 border border-slate-800/50 p-5 rounded-xl shadow-lg">
                        <div class="text-slate-400 text-[11px] font-semibold uppercase tracking-wider mb-2">Lương trung bình</div>
                        <div class="text-2xl font-bold text-amber-400 font-mono" id="stat-avg-salary">0 đ</div>
                    </div>
                    <div class="bg-slate-900/40 border border-slate-800/50 p-5 rounded-xl shadow-lg">
                        <div class="text-slate-400 text-[11px] font-semibold uppercase tracking-wider mb-2">Cao nhất tháng</div>
                        <div class="text-xl font-bold text-emerald-400 font-mono" id="stat-highest-salary">0 đ</div>
                        <div class="text-[10px] text-slate-500 mt-1" id="stat-highest-emp">-</div>
                    </div>
                    <div class="bg-slate-900/40 border border-slate-800/50 p-5 rounded-xl shadow-lg">
                        <div class="text-slate-400 text-[11px] font-semibold uppercase tracking-wider mb-2">Nhiều giờ làm nhất</div>
                        <div class="text-xl font-bold text-violet-400 font-mono" id="stat-most-hours">0 giờ</div>
                        <div class="text-[10px] text-slate-500 mt-1" id="stat-most-hours-emp">-</div>
                    </div>
                </div>

                <div class="glass-panel p-5 rounded-2xl space-y-5">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-bold text-slate-200">Biểu đồ Lương Thực Nhận (Top Nhân Viên)</h3>
                        <button onclick="calculatePayroll()" class="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 rounded text-xs text-slate-300 transition"><i class="fa-solid fa-rotate-right"></i> Làm mới dữ liệu</button>
                    </div>
                    <div class="w-full h-[400px]">
                        <canvas id="payrollChart"></canvas>
                    </div>
                </div>
            </section>
