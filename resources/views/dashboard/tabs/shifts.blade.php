<!-- ----------------- 3. SHIFTS VIEW (UNIFIED) ----------------- -->
            <section id="view-shifts" class="tab-view hidden space-y-6">
                <!-- Shift Alert Banner -->
                <div id="global-shift-alert" class="hidden bg-rose-500/90 border border-rose-600 rounded-xl px-6 py-2.5 text-white shadow-md relative z-10 flex items-center justify-center gap-3 transition-all duration-500 mb-4">
                    <i class="fa-solid fa-bullhorn text-sm animate-bounce shrink-0"></i>
                    <div id="global-shift-alert-text" class="text-xs font-bold tracking-wide text-center"></div>
                </div>

                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-2xl font-bold tracking-tight text-white">Lịch làm việc</h2>
                        <p class="text-slate-400 text-sm">Giao diện xếp lịch, đăng ký và duyệt ca làm việc.</p>
                    </div>
                    
                    <!-- Nút Tùy Chọn Ẩn Hiện -->
                    <div class="relative" id="shift-action-container">
                        <button onclick="toggleShiftMenu(event)" class="w-10 h-10 flex items-center justify-center bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl transition-all shadow-lg border border-slate-700 hover:border-slate-600">
                            <i class="fa-solid fa-ellipsis-vertical"></i>
                        </button>
                        <!-- Dropdown Menu -->
                        <div id="shift-action-menu" class="hidden absolute right-0 mt-2 w-56 bg-slate-800 border border-slate-700 rounded-xl shadow-2xl shadow-black/50 z-50 overflow-hidden divide-y divide-slate-700/50 transition-all">
                            @can('manage_shifts')
                            <button onclick="openShiftModal(); document.getElementById('shift-action-menu').classList.add('hidden')" class="w-full text-left px-4 py-3 text-[11px] font-semibold text-slate-300 hover:bg-brand-600 hover:text-white transition flex items-center gap-2 group">
                                <i class="fa-solid fa-calendar-plus w-4 text-brand-400 group-hover:text-white transition-colors"></i> Mở cửa sổ xếp lịch
                            </button>
                            @else
                            <button onclick="openRegisterModal(); document.getElementById('shift-action-menu').classList.add('hidden')" class="w-full text-left px-4 py-3 text-[11px] font-semibold text-slate-300 hover:bg-brand-600 hover:text-white transition flex items-center gap-2 group">
                                <i class="fa-solid fa-calendar-plus w-4 text-brand-400 group-hover:text-white transition-colors"></i> Mở cửa sổ đăng ký
                            </button>
                            @endcan
                        </div>
                    </div>
                </div>

                <div class="flex flex-col xl:flex-row gap-6 mt-2">
                    <!-- Unified Timetable Grid -->
                    <div class="flex-1 glass-panel p-5 rounded-2xl flex flex-col gap-4 overflow-hidden">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-4">
                                <div class="flex items-center gap-2">
                                    <i class="fa-solid fa-table-cells text-brand-400"></i>
                                    <h3 class="font-bold text-white text-base">Lịch làm việc</h3>
                                </div>
                                <!-- WEEK PICKER -->
                                <div class="flex items-center gap-2 ml-4">
                                    <label class="text-[11px] text-slate-400">Tuần:</label>
                                    <input id="week-picker" type="date" onchange="setWeek(this.value)"
                                        class="px-2 py-1.5 rounded-lg bg-slate-900 border border-slate-700 text-slate-200 text-[11px] outline-none focus:border-brand-500" />
                                    <button onclick="prevWeek()"
                                        class="w-7 h-7 flex items-center justify-center bg-slate-800 hover:bg-slate-700 rounded-lg text-slate-300 transition"
                                        title="Tuần trước"><i class="fa-solid fa-chevron-left text-[10px]"></i></button>
                                    <button onclick="nextWeek()"
                                        class="w-7 h-7 flex items-center justify-center bg-slate-800 hover:bg-slate-700 rounded-lg text-slate-300 transition"
                                        title="Tuần sau"><i class="fa-solid fa-chevron-right text-[10px]"></i></button>
                                    <button onclick="loadAllWeeks()"
                                        class="ml-2 px-3 py-1.5 bg-brand-600/20 text-brand-400 hover:bg-brand-600 hover:text-white border border-brand-500/30 rounded-lg text-[10px] font-semibold transition">Xem
                                        toàn bộ</button>
                                </div>
                            </div>
                            <div class="text-[11px] font-medium flex gap-4 items-center">
                                <span class="flex items-center gap-1.5"><span
                                        class="w-3 h-3 rounded bg-blue-500/20 border border-blue-500/50"></span> Ca
                                    Sáng</span>
                                <span class="flex items-center gap-1.5"><span
                                        class="w-3 h-3 rounded bg-amber-500/20 border border-amber-500/50"></span> Ca
                                    Chiều</span>
                                <span class="flex items-center gap-1.5"><span
                                        class="w-3 h-3 rounded bg-purple-500/20 border border-purple-500/50"></span> Ca
                                    Tối</span>
                                <div class="w-px h-4 bg-slate-700 mx-1"></div>
                                <button onclick="toggleShiftSidebar()" class="w-7 h-7 flex items-center justify-center bg-brand-500/10 hover:bg-brand-500/20 text-brand-400 hover:text-brand-300 border border-brand-500/20 rounded-lg transition-all" title="Thu gọn / Mở rộng">
                                    <i id="sidebar-toggle-icon" class="fa-solid fa-arrow-right-to-bracket text-[11px]"></i>
                                </button>
                            </div>
                        </div>

                        <div class="overflow-x-auto custom-scrollbar">
                            <table class="w-full text-center border-collapse text-xs table-fixed min-w-[800px]"
                                id="schedule-grid-table">
                                <thead>
                                    <tr class="bg-slate-900/40 border-b border-slate-800 text-slate-400"
                                        id="schedule-grid-header">
                                        <th class="py-3 px-2 w-32 border-r border-slate-800">Ca làm</th>
                                    </tr>
                                </thead>
                                <tbody id="schedule-grid-body" class="divide-y divide-slate-800/50">
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Sidebar Panels (Right) -->
                    <div id="shift-sidebar" class="w-full xl:w-[340px] flex flex-col gap-6 shrink-0 transition-all duration-300 transform origin-right">
                        <!-- Panel 1: Đăng ký / Xếp ca -->
                        <div class="glass-panel p-5 rounded-2xl flex flex-col gap-4 border-t-2 border-t-brand-500/50 shadow-2xl shadow-brand-900/10 relative overflow-hidden group">
                            <!-- Decorative bg -->
                            <div class="absolute -top-12 -right-12 w-32 h-32 bg-brand-500/10 rounded-full blur-3xl group-hover:bg-brand-500/20 transition-all duration-700 pointer-events-none"></div>

                            <div class="relative z-10">
                                <h3 class="font-bold text-white text-sm border-b border-slate-700/50 pb-3 flex items-center gap-2">
                                    <div class="w-6 h-6 rounded-lg bg-gradient-to-br from-brand-400 to-brand-600 flex items-center justify-center text-white text-[10px] shadow-lg shadow-brand-500/30">1</div>
                                    Đăng ký / Xếp ca
                                </h3>
                                <form id="sidebar-shift-form" onsubmit="submitSidebarShift(event)" class="space-y-4 mt-3">
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-400 mb-1.5 uppercase tracking-wider">Ngày <span class="text-rose-500">*</span></label>
                                        <div class="relative">
                                            <i class="fa-regular fa-calendar absolute left-3 top-1/2 -translate-y-1/2 text-slate-500"></i>
                                            <input type="date" id="sidebar-shift-date" required
                                                class="w-full bg-slate-900 border border-slate-700 rounded-xl pl-9 pr-3 py-2.5 text-xs focus:border-brand-500 focus:ring-1 focus:ring-brand-500 outline-none text-slate-200 transition-all shadow-inner">
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-400 mb-1.5 uppercase tracking-wider">Khung giờ ca làm <span class="text-rose-500">*</span></label>
                                        <div class="relative">
                                            <i class="fa-regular fa-clock absolute left-3 top-1/2 -translate-y-1/2 text-slate-500"></i>
                                            <select id="sidebar-shift-preset" required onchange="document.getElementById('sidebar-shift-start').value = this.value.split('-')[0]; document.getElementById('sidebar-shift-end').value = this.value.split('-')[1];"
                                                class="w-full bg-slate-900 border border-slate-700 rounded-xl pl-9 pr-3 py-2.5 text-xs focus:border-brand-500 focus:ring-1 focus:ring-brand-500 outline-none text-slate-200 transition-all shadow-inner appearance-none custom-select-arrow">
                                                <option value="08:00-12:00">Ca Sáng (08:00 - 12:00)</option>
                                                <option value="13:00-17:00">Ca Chiều (13:00 - 17:00)</option>
                                                <option value="18:00-22:00">Ca Tối (18:00 - 22:00)</option>
                                            </select>
                                        </div>
                                    </div>
                                    <input type="hidden" id="sidebar-shift-start" value="08:00">
                                    <input type="hidden" id="sidebar-shift-end" value="12:00">
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-400 mb-1.5 uppercase tracking-wider">Nhân viên <span class="text-rose-500">*</span></label>
                                        <div class="relative">
                                            <i class="fa-solid fa-user absolute left-3 top-1/2 -translate-y-1/2 text-slate-500"></i>
                                            <select id="sidebar-shift-emp" required
                                                class="w-full bg-slate-900 border border-slate-700 rounded-xl pl-9 pr-3 py-2.5 text-xs focus:border-brand-500 focus:ring-1 focus:ring-brand-500 outline-none text-slate-200 transition-all shadow-inner appearance-none custom-select-arrow">
                                                <option value="">-- Chọn nhân viên --</option>
                                            </select>
                                        </div>
                                    </div>
                                    <button type="submit"
                                        class="w-full py-3 bg-gradient-to-r from-brand-600 to-brand-500 hover:from-brand-500 hover:to-brand-400 text-white font-bold rounded-xl text-[11px] transition-all mt-4 shadow-lg shadow-brand-600/25 flex items-center justify-center gap-2 uppercase tracking-wide">
                                        <i class="fa-solid fa-paper-plane text-[11px]"></i> XÁC NHẬN GỬI
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Panel 2: Duyệt yêu cầu (only for managers) -->
                        @can('manage_shifts')
                            <div class="glass-panel p-5 rounded-2xl flex flex-col gap-4 border-t-2 border-t-amber-500/50 shadow-2xl shadow-amber-900/10 relative group">
                                <!-- Decorative bg -->
                                <div class="absolute -top-12 -right-12 w-32 h-32 bg-amber-500/10 rounded-full blur-3xl group-hover:bg-amber-500/20 transition-all duration-700 pointer-events-none"></div>

                                <div class="relative z-10 flex flex-col h-full">
                                    <div class="flex items-center justify-between border-b border-slate-700/50 pb-3">
                                        <h3 class="font-bold text-white text-sm flex items-center gap-2">
                                            <div class="w-6 h-6 rounded-lg bg-gradient-to-br from-amber-400 to-amber-600 flex items-center justify-center text-white text-[10px] shadow-lg shadow-amber-500/30">2</div>
                                            Duyệt yêu cầu
                                        </h3>
                                        <span id="sidebar-registrations-title"
                                            class="bg-amber-500/20 border border-amber-500/30 text-amber-400 text-[10px] font-bold px-2.5 py-0.5 rounded-full shadow-inner">0</span>
                                    </div>
                                    <div id="sidebar-registrations-list"
                                        class="flex flex-col gap-3 pr-1 mt-3">
                                        <div class="text-center text-slate-500 py-6 text-xs">Không có yêu cầu chờ duyệt.</div>
                                    </div>
                                </div>
                            </div>
                        @endcan
                    </div>
                </div>
            </section>
