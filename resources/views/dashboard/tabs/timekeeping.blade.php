<!-- ----------------- 4. TIMEKEEPING VIEW ----------------- -->
            <section id="view-timekeeping" class="tab-view hidden space-y-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-2xl font-bold tracking-tight text-white">Chấm công ca làm việc</h2>
                        <p class="text-slate-400 text-sm">Ghi nhận vào ca / ra ca và theo dõi tổng giờ thực tế của nhân
                            viên.</p>
                    </div>
                </div>

                <!-- Top Status Bar & Daily Stats -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                    <div class="glass-panel p-4 rounded-2xl flex flex-col justify-center border-l-4 border-emerald-500">
                        <div class="text-slate-400 text-[11px] font-semibold uppercase tracking-wider mb-2">Đang trong ca</div>
                        <div class="flex items-center gap-3">
                            <span class="w-3 h-3 rounded-full bg-emerald-400 animate-pulse"></span>
                            <div class="text-2xl font-bold text-white font-mono" id="tk-stat-active">0</div>
                            <span class="text-xs text-slate-500">người</span>
                        </div>
                    </div>
                    <div class="glass-panel p-4 rounded-2xl flex flex-col justify-center border-l-4 border-brand-500">
                        <div class="text-slate-400 text-[11px] font-semibold uppercase tracking-wider mb-2">Ca hoàn thành</div>
                        <div class="flex items-center gap-3">
                            <i class="fa-solid fa-check-circle text-brand-400 text-xl"></i>
                            <div class="text-2xl font-bold text-white font-mono" id="tk-stat-completed">0</div>
                            <span class="text-xs text-slate-500">ca (hôm nay)</span>
                        </div>
                    </div>
                    <div class="glass-panel p-4 rounded-2xl flex flex-col justify-center border-l-4 border-violet-500">
                        <div class="text-slate-400 text-[11px] font-semibold uppercase tracking-wider mb-2">Tổng giờ làm</div>
                        <div class="flex items-center gap-3">
                            <i class="fa-solid fa-clock text-violet-400 text-xl"></i>
                            <div class="text-2xl font-bold text-white font-mono" id="tk-stat-hours">0</div>
                            <span class="text-xs text-slate-500">giờ (hôm nay)</span>
                        </div>
                    </div>
                    <div class="glass-panel p-4 rounded-2xl flex flex-col justify-center border-l-4 border-rose-500">
                        <div class="text-slate-400 text-[11px] font-semibold uppercase tracking-wider mb-2">Lố giờ / Chưa ra ca</div>
                        <div class="flex items-center gap-3">
                            <i class="fa-solid fa-triangle-exclamation text-rose-500 text-xl animate-pulse"></i>
                            <div class="text-2xl font-bold text-rose-500 font-mono" id="tk-stat-warnings">0</div>
                            <span class="text-xs text-slate-500">trường hợp</span>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Checkin/Checkout Terminal Panel -->
                    <div class="glass-panel p-5 rounded-2xl lg:col-span-1 flex flex-col gap-4">
                        <!-- Clock -->
                        <div class="bg-slate-950 border border-slate-800 rounded-xl p-4 text-center">
                            <p class="text-[10px] font-semibold text-slate-500 uppercase tracking-widest mb-1">Giờ hệ
                                thống</p>
                            <p class="text-3xl font-mono font-bold text-white tracking-widest" id="terminal-clock">
                                00:00:00</p>
                            <p class="text-[11px] text-slate-500 mt-1" id="terminal-date-display"></p>
                        </div>

                        <!-- Employee Selector -->
                        <div>
                            <label
                                class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Nhân
                                viên thực hiện <span class="text-rose-400">*</span></label>
                            <select id="terminal-emp-select" onchange="updateEmpStatusIndicator()"
                                class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3.5 py-2.5 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500 outline-none text-slate-200">
                                <option value="">-- Chọn nhân viên --</option>
                            </select>
                        </div>

                        <!-- Employee Current Status Indicator -->
                        <div id="emp-status-indicator"
                            class="hidden px-3 py-2 rounded-lg text-xs font-semibold flex items-center gap-2"></div>
                            
                        <!-- Daily Info Card -->
                        <div id="daily-info-card" class="hidden mt-1 bg-slate-950 border border-slate-800 rounded-xl p-4 shadow-inner">
                        </div>

                        <!-- Notes Input Removed -->

                        <!-- Action Buttons -->
                        <div class="grid grid-cols-2 gap-3 mt-auto">
                            <button onclick="handleTerminalAttendance('checkin')" id="btn-checkin"
                                class="py-3.5 bg-emerald-600 hover:bg-emerald-500 active:scale-95 text-white font-bold rounded-xl text-xs tracking-wider transition-all shadow-lg shadow-emerald-600/20 flex items-center justify-center gap-2">
                                <i class="fa-solid fa-fingerprint text-base"></i> VÀO CA
                            </button>
                            <button onclick="handleTerminalAttendance('checkout')" id="btn-checkout"
                                class="py-3.5 bg-amber-600 hover:bg-amber-500 active:scale-95 text-white font-bold rounded-xl text-xs tracking-wider transition-all shadow-lg shadow-amber-600/20 flex items-center justify-center gap-2">
                                <i class="fa-solid fa-arrow-right-from-bracket text-base"></i> RA CA
                            </button>
                        </div>
                    </div>

                    <!-- History Logs Panel -->
                    <div class="glass-panel p-5 rounded-2xl lg:col-span-2 space-y-4">
                        <div class="flex items-center justify-between flex-wrap gap-3">
                            <h3 class="font-bold text-white text-base">Lịch sử chấm công</h3>
                            <div class="flex items-center gap-2">
                                <div class="relative w-44">
                                    <i
                                        class="fa-solid fa-magnifying-glass absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-500 text-[10px]"></i>
                                    <input type="text" id="search-log-input" onkeyup="filterLogsTable()"
                                        placeholder="Lọc theo tên..."
                                        class="w-full bg-slate-950 border border-slate-850 rounded-lg pl-7 pr-3 py-1.5 text-[10px] text-slate-300 outline-none focus:border-brand-500">
                                </div>
                                <input type="date" id="filter-log-date" onchange="renderTimekeepingLogs()"
                                    class="bg-slate-950 border border-slate-800 rounded-lg px-2.5 py-1.5 text-[10px] text-slate-300 outline-none focus:border-brand-500">
                                <button
                                    onclick="document.getElementById('filter-log-date').value=''; renderTimekeepingLogs();"
                                    class="text-[10px] text-slate-500 hover:text-slate-300 transition">Xóa bộ
                                    lọc</button>
                            </div>
                        </div>

                        <div class="overflow-y-auto custom-scrollbar max-h-[460px]">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead class="sticky top-0 bg-slate-900 z-10">
                                    <tr
                                        class="border-b border-slate-800 text-slate-400 font-semibold uppercase tracking-wider text-[10px]">
                                        <th class="py-2.5 px-3">Nhân viên</th>
                                        <th class="py-2.5 px-3">Vào ca</th>
                                        <th class="py-2.5 px-3">Ra ca</th>
                                        <th class="py-2.5 px-3">Số giờ</th>
                                        <th class="py-2.5 px-3">Trạng thái</th>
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
