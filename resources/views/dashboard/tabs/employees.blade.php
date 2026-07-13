<!-- ----------------- 2. EMPLOYEES VIEW ----------------- -->
            <section id="view-employees" class="tab-view hidden space-y-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-2xl font-bold tracking-tight text-white">Quản lý nhân viên</h2>
                        <p class="text-slate-400 text-sm">Hồ sơ, trạng thái làm việc, lương và lịch ca của từng nhân
                            viên.</p>
                    </div>
                    <button onclick="openEmployeeModal()"
                        class="px-4 py-2.5 bg-brand-600 hover:bg-brand-500 rounded-xl text-xs font-semibold text-white transition flex items-center gap-2 shadow-lg shadow-brand-600/10">
                        <i class="fa-solid fa-plus text-xs"></i> Thêm nhân viên mới
                    </button>
                </div>

                <!-- Stats strip -->
                <div class="grid grid-cols-3 gap-4">
                    <div class="glass-panel rounded-xl p-4 flex items-center gap-3">
                        <div class="w-9 h-9 rounded-lg bg-emerald-500/15 flex items-center justify-center shrink-0">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-400"></span>
                        </div>
                        <div>
                            <p class="text-[10px] text-slate-500 uppercase tracking-wider font-semibold">Đang hoạt động
                            </p>
                            <p class="text-lg font-bold text-white font-mono" id="emp-stat-active">0</p>
                        </div>
                    </div>
                    <div class="glass-panel rounded-xl p-4 flex items-center gap-3">
                        <div class="w-9 h-9 rounded-lg bg-amber-500/15 flex items-center justify-center shrink-0">
                            <span class="w-2.5 h-2.5 rounded-full bg-amber-400"></span>
                        </div>
                        <div>
                            <p class="text-[10px] text-slate-500 uppercase tracking-wider font-semibold">Nghỉ phép</p>
                            <p class="text-lg font-bold text-white font-mono" id="emp-stat-leave">0</p>
                        </div>
                    </div>
                    <div class="glass-panel rounded-xl p-4 flex items-center gap-3">
                        <div class="w-9 h-9 rounded-lg bg-rose-500/15 flex items-center justify-center shrink-0">
                            <span class="w-2.5 h-2.5 rounded-full bg-rose-400"></span>
                        </div>
                        <div>
                            <p class="text-[10px] text-slate-500 uppercase tracking-wider font-semibold">Đã nghỉ</p>
                            <p class="text-lg font-bold text-white font-mono" id="emp-stat-inactive">0</p>
                        </div>
                    </div>
                </div>

                <div class="glass-panel rounded-2xl overflow-hidden">
                    <div
                        class="p-4 bg-slate-900/40 border-b border-slate-800/80 flex flex-col sm:flex-row gap-3 items-center justify-between">
                        <div class="relative w-full sm:w-80">
                            <i
                                class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-500 text-xs"></i>
                            <input type="text" id="search-emp-input" onkeyup="filterEmployeesTable()"
                                placeholder="Tìm theo tên hoặc số điện thoại..."
                                class="w-full bg-slate-950 border border-slate-800 rounded-xl pl-9 pr-4 py-2 text-xs focus:border-brand-500 focus:ring-1 focus:ring-brand-500 outline-none text-slate-300">
                        </div>
                        <div class="flex items-center gap-2">
                            <button onclick="filterEmpByStatus('')" id="emp-filter-all"
                                class="px-3 py-1.5 rounded-lg text-[10px] font-semibold transition bg-brand-600 text-white">Tất
                                cả</button>
                            <button onclick="filterEmpByStatus('active')" id="emp-filter-active"
                                class="px-3 py-1.5 rounded-lg text-[10px] font-semibold transition bg-slate-800 text-slate-400 hover:bg-emerald-500/20 hover:text-emerald-400">Đang
                                làm</button>
                            <button onclick="filterEmpByStatus('leave')" id="emp-filter-leave"
                                class="px-3 py-1.5 rounded-lg text-[10px] font-semibold transition bg-slate-800 text-slate-400 hover:bg-amber-500/20 hover:text-amber-400">Nghỉ
                                phép</button>
                            <button onclick="filterEmpByStatus('inactive')" id="emp-filter-inactive"
                                class="px-3 py-1.5 rounded-lg text-[10px] font-semibold transition bg-slate-800 text-slate-400 hover:bg-rose-500/20 hover:text-rose-400">Đã
                                nghỉ</button>
                            <span class="text-xs text-slate-500 ml-2">Tổng: <span class="text-white font-bold font-mono"
                                    id="emp-count-badge">0</span></span>
                        </div>
                    </div>

                    <div class="overflow-x-auto custom-scrollbar">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr
                                    class="bg-slate-900/30 border-b border-slate-800 text-slate-400 font-semibold uppercase tracking-wider text-[10px]">
                                    <th class="p-4">Nhân viên</th>
                                    <th class="p-4">Số điện thoại</th>
                                    <th class="p-4">Vị trí</th>
                                    <th class="p-4">Lương/giờ</th>
                                    <th class="p-4">Trạng thái</th>
                                    <th class="p-4">Ngày vào</th>
                                    <th class="p-4 text-center">Hành động</th>
                                </tr>
                            </thead>
                            <tbody id="employees-tbody" class="divide-y divide-slate-800/50">
                                <tr>
                                    <td colspan="7" class="p-8 text-center text-slate-500">Đang tải danh sách nhân
                                        viên...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Employee Profile Slide-in Panel -->
                <div id="emp-profile-panel" class="hidden glass-panel rounded-2xl p-6 space-y-5">
                    <div class="flex items-center justify-between">
                        <h3 class="font-bold text-white text-base">Hồ sơ nhân viên</h3>
                        <button onclick="closeEmpProfile()"
                            class="w-7 h-7 rounded-lg bg-slate-800 hover:bg-slate-700 flex items-center justify-center text-slate-400 hover:text-white transition">
                            <i class="fa-solid fa-xmark text-xs"></i>
                        </button>
                    </div>
                    <div class="flex items-center gap-5">
                        <img id="emp-profile-avatar" src=""
                            class="w-16 h-16 rounded-2xl border-2 border-brand-500/30 shadow-lg" alt="Avatar">
                        <div>
                            <h4 id="emp-profile-name" class="text-xl font-bold text-white"></h4>
                            <p id="emp-profile-role" class="text-sm text-slate-400 mt-0.5"></p>
                            <span id="emp-profile-status-badge"
                                class="mt-1.5 inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold"></span>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <div class="bg-slate-900/50 rounded-xl p-3">
                            <p class="text-[10px] text-slate-500 uppercase tracking-wider mb-1">Mã nhân viên</p>
                            <p id="emp-profile-id" class="font-mono font-bold text-white text-sm"></p>
                        </div>
                        <div class="bg-slate-900/50 rounded-xl p-3">
                            <p class="text-[10px] text-slate-500 uppercase tracking-wider mb-1">Số điện thoại</p>
                            <p id="emp-profile-phone" class="font-mono font-bold text-white text-sm"></p>
                        </div>
                        <div class="bg-slate-900/50 rounded-xl p-3">
                            <p class="text-[10px] text-slate-500 uppercase tracking-wider mb-1">Lương / giờ</p>
                            <p id="emp-profile-wage" class="font-mono font-bold text-amber-400 text-sm"></p>
                        </div>
                        <div class="bg-slate-900/50 rounded-xl p-3">
                            <p class="text-[10px] text-slate-500 uppercase tracking-wider mb-1">Ngày vào làm</p>
                            <p id="emp-profile-date" class="font-mono font-bold text-white text-sm"></p>
                        </div>
                    </div>
                    <div class="flex gap-3 flex-wrap">
                        <button id="emp-profile-edit-btn" onclick=""
                            class="px-4 py-2 bg-brand-600 hover:bg-brand-500 text-white font-semibold rounded-lg text-xs transition flex items-center gap-2">
                            <i class="fa-solid fa-pen"></i> Chỉnh sửa hồ sơ
                        </button>
                        <button id="emp-profile-schedule-btn" onclick=""
                            class="px-4 py-2 bg-slate-700 hover:bg-slate-600 text-slate-200 font-semibold rounded-lg text-xs transition flex items-center gap-2">
                            <i class="fa-solid fa-calendar-days"></i> Xem lịch làm
                        </button>
                        <button id="emp-profile-checkin-btn" onclick=""
                            class="px-4 py-2 bg-emerald-700 hover:bg-emerald-600 text-white font-semibold rounded-lg text-xs transition flex items-center gap-2">
                            <i class="fa-solid fa-fingerprint"></i> Chấm công
                        </button>
                    </div>
                </div>
            </section>
