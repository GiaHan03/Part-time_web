<!-- ----------------- JAVASCRIPT APP ENGINE ----------------- -->
    <script>
        // @formatter:off

        const CURRENT_USER = {
            id: "{{ auth()->check() ? auth()->user()->id : '' }}",
            name: "{{ auth()->check() ? auth()->user()->name : '' }}",
            phone: "{{ auth()->check() ? auth()->user()->phone : '' }}"
        };
        const CAN_MANAGE_SHIFTS = @json(auth()->check() && auth()->user()->can('manage_shifts'));

        // State variables
        let employees = [];
        let shifts = [];
        let timekeepingLogs = [];
        let isDragging = false;

        document.addEventListener('dragstart', () => isDragging = true);
        document.addEventListener('dragend', () => isDragging = false);
        document.addEventListener('drop', () => isDragging = false);

        // Application Initialization
        window.addEventListener('DOMContentLoaded', () => {
            // Live clock logic
            setInterval(() => {
                const now = new Date();
                const opt = { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false };
                const formattedTime = now.toLocaleTimeString('vi-VN', opt);
                const formattedDate = now.toLocaleDateString('vi-VN', { weekday: 'long', year: 'numeric', month: 'numeric', day: 'numeric' });

                document.getElementById('live-time').innerText = `${formattedDate} - ${formattedTime}`;

                const termClock = document.getElementById('terminal-clock');
                if (termClock) termClock.innerText = formattedTime;

                const termDate = document.getElementById('terminal-date-display');
                if (termDate) termDate.textContent = now.toLocaleDateString('vi-VN', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
            }, 1000);

            // Fetch and render initialization data
            fetchStats();
            fetchEmployees();
            fetchShifts();
            fetchTimekeepingHistory();
            loadSettings();

            // Auto-refresh dashboard data every 30 seconds
            setInterval(() => {
                if (!isDragging) {
                    fetchStats();
                    fetchEmployees();
                    fetchShifts();
                    fetchTimekeepingHistory();
                }
            }, 30000);

            // Set default date for shift modal to today
            const todayDate = new Date();
            const todayStr = todayDate.toISOString().split('T')[0];
            document.getElementById('shift-date-field').value = todayStr;

            // Set default payroll month and year to current
            const pMonth = document.getElementById('payroll-month');
            const pYear = document.getElementById('payroll-year');
            if(pMonth && pYear) {
                pMonth.value = todayDate.getMonth() + 1;
                // Add current year to options if not exists
                if(![...pYear.options].some(o => o.value == todayDate.getFullYear())) {
                    pYear.add(new Option(todayDate.getFullYear(), todayDate.getFullYear()));
                }
                pYear.value = todayDate.getFullYear();
            }

            // Restore last active tab from localStorage
            const savedTab = localStorage.getItem('activeTab');
            if (savedTab && document.getElementById('view-' + savedTab)) {
                switchTab(savedTab);
            }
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
            // Deactivate all mobile buttons
            document.querySelectorAll('.mob-nav-btn').forEach(btn => {
                btn.classList.remove('text-brand-400', 'bg-brand-600/20');
                btn.classList.add('text-slate-400');
            });
            // Activate selected sidebar button
            const activeBtn = document.getElementById('btn-' + tabName);
            if (activeBtn) {
                activeBtn.classList.remove('text-slate-400', 'hover:text-slate-200', 'hover:bg-slate-800/40');
                activeBtn.classList.add('bg-brand-600', 'text-white', 'shadow-lg', 'shadow-brand-600/10');
            }
            // Activate selected mobile button
            const activeMobBtn = document.getElementById('mob-btn-' + tabName);
            if (activeMobBtn) {
                activeMobBtn.classList.remove('text-slate-400');
                activeMobBtn.classList.add('text-brand-400', 'bg-brand-600/20');
            }

            // Save current tab to localStorage
            localStorage.setItem('activeTab', tabName);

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
                // Greeting day
                const dayName = new Date().toLocaleDateString('vi-VN', { weekday: 'long' });
                const dayNameEl = document.getElementById('current-day-name');
                if (dayNameEl) dayNameEl.innerText = dayName.charAt(0).toUpperCase() + dayName.slice(1);

                const res = await fetch('/api/dashboard/stats');
                const data = await res.json();

                // KPIs
                const safeSetText = (id, txt) => { const el = document.getElementById(id); if (el) el.innerText = txt; };
                safeSetText('stat-total-emp', data.totalEmployees);
                safeSetText('stat-today-shifts', data.todayShifts);
                safeSetText('stat-active-checkins', data.activeCheckins);
                safeSetText('stat-monthly-payroll', data.estimatedPayroll.toLocaleString('vi-VN') + ' đ');

                // Weekly Hours Chart
                const weeklyHoursEl = document.getElementById('weekly-hours-chart');
                if (weeklyHoursEl && data.weeklyHoursChart) {
                    weeklyHoursEl.innerHTML = '';
                    const maxHours = Math.max(...data.weeklyHoursChart.map(d => d.hours), 40); // Base scale on max hours, min 40
                    data.weeklyHoursChart.forEach(d => {
                        const pct = Math.min((d.hours / maxHours) * 100, 100);
                        weeklyHoursEl.innerHTML += `
                            <div class="flex items-center gap-3">
                                <span class="w-8 text-xs text-slate-400 font-medium">${d.label}</span>
                                <div class="flex-1 bg-slate-800 rounded-full h-4 overflow-hidden relative">
                                    <div class="bg-brand-500 h-full rounded-full transition-all duration-1000" style="width: 0%" data-target-width="${pct}%"></div>
                                </div>
                                <span class="w-10 text-right text-xs font-mono text-slate-300">${d.hours}h</span>
                            </div>
                        `;
                    });
                    // Trigger animation
                    setTimeout(() => {
                        weeklyHoursEl.querySelectorAll('[data-target-width]').forEach(el => {
                            el.style.width = el.getAttribute('data-target-width');
                        });
                    }, 100);
                }

                // Today Schedule
                const todayScheduleEl = document.getElementById('today-schedule-list');
                const todayCountEl = document.getElementById('today-shifts-count');
                if (todayScheduleEl && data.todaySchedule) {
                    if (todayCountEl) todayCountEl.innerText = data.todaySchedule.length + ' ca';
                    if (data.todaySchedule.length === 0) {
                        todayScheduleEl.innerHTML = `<div class="text-center text-slate-500 text-xs py-4">Không có ca trực nào hôm nay.</div>`;
                    } else {
                        todayScheduleEl.innerHTML = data.todaySchedule.map(s => `
                            <div class="p-3 bg-slate-800/40 rounded-xl border border-slate-700/50 flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-semibold text-slate-200">${s.employee ? s.employee.name : 'Chưa phân công'}</p>
                                    <p class="text-[10px] text-slate-400 mt-0.5"><i class="fa-solid fa-clock text-blue-400/70 mr-1"></i> ${s.startTime.slice(0, 5)} - ${s.endTime.slice(0, 5)}</p>
                                </div>
                                <span class="px-2 py-1 bg-blue-500/10 text-blue-400 rounded-md text-[10px] font-medium border border-blue-500/20">${s.employee ? s.employee.role : ''}</span>
                            </div>
                        `).join('');
                    }
                }

                // Recent Checkins
                const recentCheckinsEl = document.getElementById('recent-checkins-list');
                if (recentCheckinsEl && data.recentCheckins) {
                    if (data.recentCheckins.length === 0) {
                        recentCheckinsEl.innerHTML = `<div class="text-center text-slate-500 text-xs py-4">Chưa có dữ liệu điểm danh.</div>`;
                    } else {
                        recentCheckinsEl.innerHTML = data.recentCheckins.map(c => `
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-full bg-slate-800 flex items-center justify-center text-slate-400 text-xs font-bold shrink-0">
                                    ${c.employee ? c.employee.name.slice(0, 2).toUpperCase() : '??'}
                                </div>
                                <div class="flex-1">
                                    <p class="text-xs font-semibold text-slate-200">${c.employee ? c.employee.name : 'N/A'}</p>
                                    <p class="text-[10px] text-slate-400 mt-0.5">Vào: <span class="text-emerald-400 font-mono">${c.checkInTime.slice(11, 16)}</span> ${c.checkOutTime ? ` - Ra: <span class="text-rose-400 font-mono">${c.checkOutTime.slice(11, 16)}</span>` : '<span class="text-amber-400 animate-pulse">(Đang làm)</span>'}</p>
                                </div>
                            </div>
                        `).join('');
                    }
                }

                // Top Employees
                const topEmployeesEl = document.getElementById('top-employees-list');
                if (topEmployeesEl && data.topEmployees) {
                    if (data.topEmployees.length === 0) {
                        topEmployeesEl.innerHTML = `<div class="text-center text-slate-500 text-xs py-4">Chưa có dữ liệu tháng này.</div>`;
                    } else {
                        topEmployeesEl.innerHTML = data.topEmployees.map((emp, idx) => `
                            <div class="flex items-center gap-3">
                                <div class="w-6 h-6 flex items-center justify-center font-bold text-xs ${idx === 0 ? 'text-amber-400' : (idx === 1 ? 'text-slate-300' : 'text-amber-600')}">
                                    #${idx + 1}
                                </div>
                                <div class="flex-1">
                                    <p class="text-xs font-semibold text-slate-200">${emp.name}</p>
                                    <p class="text-[10px] text-slate-400 mt-0.5">${emp.role}</p>
                                </div>
                                <span class="text-xs font-mono text-brand-300 font-bold">${emp.hours.toFixed(1)}h</span>
                            </div>
                        `).join('');
                    }
                }

                // Payroll Chart
                const payrollChartEl = document.getElementById('payroll-chart');
                if (payrollChartEl && data.payrollChart) {
                    payrollChartEl.innerHTML = '';
                    const maxVal = Math.max(...data.payrollChart.map(d => d.value), 1000000);
                    data.payrollChart.forEach(d => {
                        const pct = Math.min((d.value / maxVal) * 100, 100);
                        const displayVal = (d.value / 1000000).toFixed(1) + 'tr';
                        payrollChartEl.innerHTML += `
                            <div class="flex items-center gap-3">
                                <span class="w-10 text-xs text-slate-400 font-medium">${d.label}</span>
                                <div class="flex-1 bg-slate-800 rounded-full h-4 overflow-hidden relative">
                                    <div class="bg-gradient-to-r from-rose-500 to-amber-500 h-full rounded-full transition-all duration-1000" style="width: 0%" data-target-width="${pct}%"></div>
                                </div>
                                <span class="w-10 text-right text-xs font-mono text-slate-300">${d.value > 0 ? displayVal : '0đ'}</span>
                            </div>
                        `;
                    });
                    setTimeout(() => {
                        payrollChartEl.querySelectorAll('[data-target-width]').forEach(el => {
                            el.style.width = el.getAttribute('data-target-width');
                        });
                    }, 100);
                }

                // Update active count summary in timekeeper tab
                const termSummary = document.getElementById('terminal-active-summary');
                if (termSummary) {
                    termSummary.innerText = `Hiện tại đang có ${data.activeCheckins} nhân viên trong ca làm việc.`;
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

                renderEmployeesTable(typeof currentEmpStatusFilter !== 'undefined' ? currentEmpStatusFilter : '');
                updateEmployeeSelectors();
                if (typeof populateSidebarEmpSelect === 'function') {
                    populateSidebarEmpSelect();
                }

                // Auto-select logged in employee in timekeeping terminal
                if (CURRENT_USER && CURRENT_USER.name) {
                    const matchedEmp = employees.find(e => e.phone === CURRENT_USER.phone || e.name === CURRENT_USER.name);
                    if (matchedEmp) {
                        const termSelect = document.getElementById('terminal-emp-select');
                        if (termSelect) {
                            termSelect.value = matchedEmp.id;
                            updateEmpStatusIndicator();
                        }
                    }
                }
            } catch (err) {
                console.error("Error fetching employees:", err);
            }
        }

        function renderEmployeesTable(filterStatus = '') {
            const tbody = document.getElementById('employees-tbody');
            tbody.innerHTML = '';
            document.getElementById('emp-count-badge').innerText = employees.length;

            // Update stats badges
            const activeCount = employees.filter(e => (e.workStatus || 'active') === 'active').length;
            const leaveCount = employees.filter(e => (e.workStatus || 'active') === 'leave').length;
            const inactiveCount = employees.filter(e => (e.workStatus || 'active') === 'inactive').length;
            const statActive = document.getElementById('emp-stat-active');
            const statLeave = document.getElementById('emp-stat-leave');
            const statInactive = document.getElementById('emp-stat-inactive');
            if (statActive) statActive.textContent = activeCount;
            if (statLeave) statLeave.textContent = leaveCount;
            if (statInactive) statInactive.textContent = inactiveCount;

            let displayEmployees = employees;
            if (filterStatus) {
                displayEmployees = employees.filter(e => (e.workStatus || 'active') === filterStatus);
            } else {
                const query = document.getElementById('search-emp-input')?.value.toLowerCase() || '';
                if (query) {
                    displayEmployees = employees.filter(e =>
                        (e.name || '').toLowerCase().includes(query) ||
                        (e.phone || '').toLowerCase().includes(query)
                    );
                }
            }

            if (displayEmployees.length === 0) {
                tbody.innerHTML = `<tr><td colspan="7" class="p-8 text-center text-slate-500">Không tìm thấy nhân viên nào.</td></tr>`;
                return;
            }

            displayEmployees.forEach(emp => {
                const tr = document.createElement('tr');
                tr.className = "hover:bg-slate-900/20 transition-all border-b border-slate-800/40 text-slate-300";

                const createdDate = emp.created_at
                    ? new Date(emp.created_at).toLocaleDateString('vi-VN')
                    : '-';

                const isWorkingNow = timekeepingLogs.some(log => log.employeeId == emp.id && !log.checkOutTime);
                const empStatus = emp.workStatus || 'active';
                let sc = {};
                
                if (empStatus === 'inactive') {
                    sc = { label: 'Đã nghỉ việc', dot: 'bg-rose-400', badge: 'bg-rose-500/10 border border-rose-500/20 text-rose-400' };
                } else if (empStatus === 'leave') {
                    sc = { label: 'Nghỉ phép', dot: 'bg-amber-400', badge: 'bg-amber-500/10 border border-amber-500/20 text-amber-400' };
                } else {
                    if (isWorkingNow) {
                        sc = { label: 'Đang trong ca', dot: 'bg-emerald-400', badge: 'bg-emerald-500/10 border border-emerald-500/20 text-emerald-400' };
                    } else {
                        sc = { label: 'Không trong ca', dot: 'bg-slate-400', badge: 'bg-slate-500/30 border border-slate-500/40 text-slate-300' };
                    }
                }

                tr.innerHTML = `
                    <td class="p-4">
                        <div class="flex items-center gap-3">
                            <img src="https://ui-avatars.com/api/?name=${encodeURIComponent(emp.name)}&background=334155&color=94a3b8" class="w-9 h-9 rounded-xl border border-slate-700 shadow-sm" alt="Avatar">
                            <div>
                                <p class="font-semibold text-white text-[13px]">${emp.name}</p>
                                <p class="font-mono text-[10px] text-slate-500">${emp.id}</p>
                            </div>
                        </div>
                    </td>
                    <td class="p-4 text-slate-400 font-mono">${emp.phone || '-'}</td>
                    <td class="p-4">
                        <span class="px-2.5 py-1 bg-brand-500/10 border border-brand-500/20 text-brand-300 rounded-lg font-medium text-[10px]">${emp.role}</span>
                    </td>
                    <td class="p-4 font-semibold font-mono text-amber-400">${emp.hourlyWage.toLocaleString('vi-VN')} đ</td>
                    <td class="p-4">
                        <span class="px-2.5 py-1 ${sc.badge} rounded-full font-semibold text-[10px] flex items-center gap-1.5 w-fit">
                            <span class="w-1.5 h-1.5 rounded-full ${sc.dot}"></span>${sc.label}
                        </span>
                    </td>
                    <td class="p-4 text-slate-500 font-mono text-[11px]">${createdDate}</td>
                    <td class="p-4">
                        <div class="flex items-center justify-center relative">
                            <button onclick="toggleEmpMenu('${emp.id}')" class="w-8 h-8 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 flex items-center justify-center transition" title="Tùy chọn">
                                <i class="fa-solid fa-ellipsis-vertical text-xs"></i>
                            </button>
                            <div id="emp-menu-${emp.id}" class="hidden absolute right-0 top-full mt-1 z-20 bg-slate-900 border border-slate-700 rounded-xl shadow-2xl w-44 py-1 overflow-hidden">
                                <button onclick="viewEmpProfile('${emp.id}'); toggleEmpMenu('${emp.id}')" class="w-full text-left px-4 py-2.5 text-xs text-slate-300 hover:bg-slate-800 hover:text-white flex items-center gap-2.5 transition">
                                    <i class="fa-solid fa-eye w-4 text-brand-400"></i> Xem hồ sơ
                                </button>
                                <button onclick="editEmployee('${emp.id}'); toggleEmpMenu('${emp.id}')" class="w-full text-left px-4 py-2.5 text-xs text-slate-300 hover:bg-slate-800 hover:text-white flex items-center gap-2.5 transition">
                                    <i class="fa-solid fa-pen w-4 text-brand-400"></i> Chỉnh sửa
                                </button>
                                <button onclick="quickScheduleEmp('${emp.id}'); toggleEmpMenu('${emp.id}')" class="w-full text-left px-4 py-2.5 text-xs text-slate-300 hover:bg-slate-800 hover:text-white flex items-center gap-2.5 transition">
                                    <i class="fa-solid fa-calendar-days w-4 text-brand-400"></i> Lịch làm
                                </button>
                                <button onclick="quickCheckinEmp('${emp.id}'); toggleEmpMenu('${emp.id}')" class="w-full text-left px-4 py-2.5 text-xs text-slate-300 hover:bg-slate-800 hover:text-white flex items-center gap-2.5 transition">
                                    <i class="fa-solid fa-fingerprint w-4 text-emerald-400"></i> Chấm công
                                </button>
                                <div class="border-t border-slate-800 my-1"></div>
                                <button onclick="deleteEmployee('${emp.id}'); toggleEmpMenu('${emp.id}')" class="w-full text-left px-4 py-2.5 text-xs text-rose-400 hover:bg-rose-500/10 hover:text-rose-300 flex items-center gap-2.5 transition">
                                    <i class="fa-solid fa-trash w-4"></i> Xóa
                                </button>
                            </div>
                        </div>
                    </td>
                `;
                tbody.appendChild(tr);
            });
        }

        let currentEmpStatusFilter = '';
        function filterEmpByStatus(status) {
            currentEmpStatusFilter = status;
            // Update button styles
            ['all', 'active', 'leave', 'inactive'].forEach(s => {
                const btn = document.getElementById(`emp-filter-${s || 'all'}`);
                if (!btn) return;
                if (s === status || (s === 'all' && !status)) {
                    btn.className = btn.className.replace(/bg-slate-800 text-slate-400.*$/, '') + 'bg-brand-600 text-white';
                } else {
                    btn.className = btn.className.replace(/bg-brand-600 text-white/, 'bg-slate-800 text-slate-400 hover:bg-emerald-500/20 hover:text-emerald-400');
                }
            });
            renderEmployeesTable(status);
        }

        function toggleEmpMenu(empId) {
            // Close all other menus
            document.querySelectorAll('[id^="emp-menu-"]').forEach(m => {
                if (m.id !== `emp-menu-${empId}`) m.classList.add('hidden');
            });
            document.getElementById(`emp-menu-${empId}`)?.classList.toggle('hidden');
        }
        
        function toggleShiftMenu(event) {
            if (event) event.stopPropagation();
            const menu = document.getElementById('shift-action-menu');
            if (menu) menu.classList.toggle('hidden');
        }

        // Close menus when clicking outside
        document.addEventListener('click', e => {
            if (!e.target.closest('[id^="emp-menu-"]') && !e.target.closest('button[onclick*="toggleEmpMenu"]')) {
                document.querySelectorAll('[id^="emp-menu-"]').forEach(m => m.classList.add('hidden'));
            }
            if (!e.target.closest('#shift-action-container')) {
                const shiftMenu = document.getElementById('shift-action-menu');
                if (shiftMenu) shiftMenu.classList.add('hidden');
            }
        });

        function viewEmpProfile(empId) {
            const emp = employees.find(e => e.id === empId);
            if (!emp) return;
            const panel = document.getElementById('emp-profile-panel');
            if (!panel) return;
            const status = emp.workStatus || 'active';
            const statusConfig = {
                active: { label: 'Đang làm việc', badge: 'bg-emerald-500/15 text-emerald-400 border border-emerald-500/30' },
                leave: { label: 'Nghỉ phép', badge: 'bg-amber-500/15 text-amber-400 border border-amber-500/30' },
                inactive: { label: 'Đã nghỉ', badge: 'bg-rose-500/15 text-rose-400 border border-rose-500/30' }
            };
            const sc = statusConfig[status] || statusConfig.active;
            document.getElementById('emp-profile-avatar').src = `https://ui-avatars.com/api/?name=${encodeURIComponent(emp.name)}&background=334155&color=94a3b8&size=128`;
            document.getElementById('emp-profile-name').textContent = emp.name;
            document.getElementById('emp-profile-role').textContent = emp.role;
            document.getElementById('emp-profile-id').textContent = emp.id;
            document.getElementById('emp-profile-phone').textContent = emp.phone || '-';
            document.getElementById('emp-profile-wage').textContent = emp.hourlyWage.toLocaleString('vi-VN') + ' đ/h';
            document.getElementById('emp-profile-date').textContent = emp.created_at ? new Date(emp.created_at).toLocaleDateString('vi-VN') : '-';
            const badge = document.getElementById('emp-profile-status-badge');
            badge.textContent = sc.label;
            badge.className = `mt-1.5 inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold ${sc.badge}`;
            document.getElementById('emp-profile-edit-btn').onclick = () => editEmployee(empId);
            document.getElementById('emp-profile-schedule-btn').onclick = () => { switchTab('shifts'); };
            document.getElementById('emp-profile-checkin-btn').onclick = () => quickCheckinEmp(empId);
            panel.classList.remove('hidden');
            panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }

        function closeEmpProfile() {
            const panel = document.getElementById('emp-profile-panel');
            if (panel) panel.classList.add('hidden');
        }

        function quickScheduleEmp(empId) {
            switchTab('shifts');
            setTimeout(() => {
                const sel = document.getElementById('shift-emp-field');
                if (sel) sel.value = empId;
            }, 400);
        }

        function quickCheckinEmp(empId) {
            switchTab('timekeeping');
            setTimeout(() => {
                const sel = document.getElementById('terminal-emp-select');
                if (sel) { sel.value = empId; updateEmpStatusIndicator(); }
            }, 400);
        }

        function updateEmployeeSelectors() {
            const quickSelect = document.getElementById('quick-att-emp-select');
            const termSelect = document.getElementById('terminal-emp-select');
            const shiftSelect = document.getElementById('shift-emp-field');
            const regShiftSelect = document.getElementById('reg-shift-emp-field');

            // Save values
            const qVal = quickSelect ? quickSelect.value : null;
            const tVal = termSelect ? termSelect.value : null;
            const sVal = shiftSelect ? shiftSelect.value : null;
            const rsVal = regShiftSelect ? regShiftSelect.value : null;

            const makeOptions = () => {
                let html = '<option value="">-- Chọn nhân viên --</option>';
                employees.forEach(emp => {
                    html += `<option value="${emp.id}">${emp.name} (${emp.role})</option>`;
                });
                return html;
            };

            const opts = makeOptions();
            if (quickSelect) quickSelect.innerHTML = opts;
            if (termSelect) termSelect.innerHTML = opts;
            if (shiftSelect) shiftSelect.innerHTML = opts;
            if (regShiftSelect) regShiftSelect.innerHTML = opts;

            // Restore values
            if (quickSelect && qVal) quickSelect.value = qVal;
            if (termSelect && tVal) termSelect.value = tVal;
            if (shiftSelect && sVal) shiftSelect.value = sVal;
            if (regShiftSelect && rsVal) regShiftSelect.value = rsVal;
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
            const statusField = document.getElementById('emp-status-field');
            if (statusField) statusField.value = emp.workStatus || 'active';

            document.getElementById('employee-modal').classList.remove('hidden');
        }

        async function handleEmployeeSubmit(event) {
            event.preventDefault();
            const id = document.getElementById('emp-id-field').value;
            const name = document.getElementById('emp-name-field').value;
            const phone = document.getElementById('emp-phone-field').value;
            const role = document.getElementById('emp-role-field').value;
            const hourlyWage = document.getElementById('emp-wage-field').value;
            const workStatus = document.getElementById('emp-status-field')?.value || 'active';

            const url = id ? `/api/employees/${id}` : '/api/employees';
            const method = id ? 'PUT' : 'POST';

            try {
                const res = await fetch(url, {
                    method,
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ name, phone, role, hourlyWage, workStatus })
                });

                const data = await res.json();
                if (!res.ok) {
                    const msg = data.message || (data.errors ? Object.values(data.errors).flat().join(' ') : null) || data.error || 'Đã xảy ra lỗi!';
                    showToast(msg, 'error');
                    return;
                }

                showToast(id ? "Cập nhật hồ sơ nhân viên thành công!" : "Đã đăng ký thêm nhân viên mới!", "success");
                closeEmployeeModal();
                fetchEmployees();
            } catch (err) {
                showToast("Lỗi kết nối máy chủ!", "error");
            }
        }

        async function deleteEmployee(id) {
            if (!confirm("Bạn có chắc chắn muốn ngưng kích hoạt nhân viên này khỏi hệ thống? Dữ liệu lịch làm và chấm công cũ của họ vẫn sẽ được giữ lại.")) {
                return;
            }

            try {
                const res = await fetch(`/api/employees/${id}`, { method: 'DELETE' });
                if (!res.ok) throw new Error("API delete error");

                showToast("Nhân viên đã được chuyển sang trạng thái ngưng hoạt động.", "success");
                fetchEmployees();
            } catch (err) {
                showToast("Không thể xóa nhân viên này!", "error");
            }
        }

        function filterEmployeesTable() {
            renderEmployeesTable(currentEmpStatusFilter);
        }

        // 4. Fetch & Render Shifts
        async function fetchShifts() {
            let url = '/api/shifts';
            if (typeof isViewAll !== 'undefined' && !isViewAll) {
                url += `?startDate=${weekDates[0].dateStr}&endDate=${weekDates[6].dateStr}`;
            }
            try {
                const res = await fetch(url);
                shifts = await res.json();
                renderShiftsTable();
            } catch (err) {
                console.error("Error fetching shifts:", err);
            }
        }

        function renderShiftsTable() {
            const tbody = document.getElementById('shifts-tbody');
            if (!tbody) return; // Table may not exist in this view

            tbody.innerHTML = '';

            if (shifts.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="7" class="p-8 text-center text-slate-500">Chưa có lịch phân ca trực nào được tạo lập.</td>
                    </tr>
                `;
                return;
            }

            // Filter
            const filterDateEl = document.getElementById('filter-shift-date');
            const filterDate = filterDateEl ? filterDateEl.value : '';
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

                tr.innerHTML = `
                    <td class="p-4 font-mono font-semibold text-slate-500 text-[11px]">${shift.id}</td>
                    <td class="p-4 font-semibold text-white">${shift.employeeName}</td>
                    <td class="p-4 text-slate-400">${shift.role}</td>
                    <td class="p-4 font-mono text-slate-300">${formattedDate} (${shift.date})</td>
                    <td class="p-4 font-mono text-slate-200 font-semibold">${shift.startTime} - ${shift.endTime}</td>
                    <td class="p-4">${statusBadge}</td>
                    <td class="p-4 text-center">
                        <div class="flex items-center justify-center gap-1.5">
                            ${shift.status === 'Scheduled' ? `
                                <button onclick="openEditShiftEmployeeModal('${shift.id}', '${shift.employeeId}')" class="px-2 py-1 bg-amber-600/20 border border-amber-500/30 hover:bg-amber-600 text-amber-400 hover:text-white rounded text-[10px] font-medium transition">Đổi NV</button>
                                <button onclick="updateShiftStatus('${shift.id}', 'Completed')" class="px-2 py-1 bg-emerald-600/20 border border-emerald-500/30 hover:bg-emerald-600 text-emerald-400 hover:text-white rounded text-[10px] font-medium transition">Hoàn thành</button>
                                <button onclick="updateShiftStatus('${shift.id}', 'Cancelled')" class="px-2 py-1 bg-rose-600/20 border border-rose-500/30 hover:bg-rose-600 text-rose-400 hover:text-white rounded text-[10px] font-medium transition">Hủy ca</button>
                            ` : `<span class="text-slate-550 text-[10px] font-medium">Bàn giao lưu trữ</span>`}
                        </div>
                    </td>
                `;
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
                const res = await fetch('/api/shifts/register', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ employee_id: employeeId, date, startTime, endTime })
                });

                const data = await res.json();
                if (!res.ok) {
                    const msg = data.message || (data.errors ? Object.values(data.errors).flat().join(' ') : null) || data.error || 'Có lỗi xảy ra!';
                    showToast(msg, 'error');
                    return;
                }

                showToast("Đã gửi yêu cầu đăng ký ca!", "success");
                closeShiftModal();
                fetchShifts();
                fetchStats();
            } catch (err) {
                showToast("Lỗi kết nối máy chủ!", "error");
            }
        }

        async function updateShiftStatus(id, status) {
            try {
                const res = await fetch(`/api/shifts/${id}`, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ status })
                });

                if (!res.ok) throw new Error("API update shift error");

                showToast(`Đã cập nhật trạng thái ca: ${status === 'Completed' ? 'Hoàn thành' : 'Đã hủy ca'}`, "info");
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
            const el = document.getElementById('filter-shift-date');
            if (el) el.value = '';
            renderShiftsTable();
        }

        // 5. Fetch & Render Timekeeping
        function formatHours(decimalHours) {
            if (!decimalHours || isNaN(decimalHours)) return '0 phút';
            const h = Math.floor(decimalHours);
            const m = Math.round((decimalHours - h) * 60);
            let str = '';
            if (h > 0) str += h + ' giờ ';
            if (m > 0) str += m + ' phút';
            if (h === 0 && m === 0) return '0 phút';
            return str.trim();
        }

        async function fetchTimekeepingHistory() {
            try {
                const res = await fetch('/api/timekeeping/history');
                timekeepingLogs = await res.json();

                renderTimekeepingLogs();
                renderDashboardAttendance();
                renderTimekeepingDailyStats();
                updateEmpStatusIndicator();
                if (typeof currentEmpStatusFilter !== 'undefined') {
                    renderEmployeesTable(currentEmpStatusFilter);
                }
            } catch (err) {
                console.error("Error fetching logs:", err);
            }
        }

        function renderTimekeepingLogs() {
            const tbody = document.getElementById('logs-tbody');
            tbody.innerHTML = '';

            const filterDateEl = document.getElementById('filter-log-date');
            const filterDate = filterDateEl ? filterDateEl.value : '';
            const nameFilter = (document.getElementById('search-log-input')?.value || '').toLowerCase();

            let logs = timekeepingLogs;
            if (filterDate) {
                logs = logs.filter(log => log.checkInTime && log.checkInTime.startsWith(filterDate));
            }
            if (nameFilter) {
                logs = logs.filter(log => (log.employeeName || '').toLowerCase().includes(nameFilter));
            }

            if (logs.length === 0) {
                tbody.innerHTML = `<tr><td colspan="6" class="py-8 text-center text-slate-500">Không tìm thấy dữ liệu chấm công phù hợp.</td></tr>`;
                return;
            }

            logs.forEach(log => {
                const tr = document.createElement('tr');
                tr.className = "hover:bg-slate-900/10 border-b border-slate-800/40 text-slate-300";

                const checkinStr = new Date(log.checkInTime).toLocaleString('vi-VN');
                const checkoutStr = log.checkOutTime ? new Date(log.checkOutTime).toLocaleString('vi-VN') : '-';

                let hourBadge = '';
                let statusBadge = '';
                if (log.checkOutTime) {
                    hourBadge = `<span class="px-2 py-0.5 bg-violet-500/10 border border-violet-500/20 text-violet-300 rounded font-mono font-bold text-[10px]">${formatHours(log.actualHours)}</span>`;
                    statusBadge = `<span class="px-2 py-0.5 bg-slate-700/60 text-slate-400 rounded text-[10px] font-medium"><i class="fa-solid fa-check text-emerald-400 text-[8px] mr-1"></i>Đã xong ca</span>`;
                } else {
                    hourBadge = `<span class="text-slate-500 font-mono text-[11px]">-</span>`;
                    const checkinDate = new Date(log.checkInTime);
                    const diffHours = (new Date() - checkinDate) / (1000 * 60 * 60);
                    
                    if (diffHours >= 12) {
                        statusBadge = `<span class="px-2 py-0.5 bg-rose-500/10 border border-rose-500/20 text-rose-400 rounded text-[10px] font-semibold animate-pulse" title="Lố ${Math.floor(diffHours)} giờ"><i class="fa-solid fa-triangle-exclamation text-[8px] mr-1"></i>Quá giờ ca</span>`;
                    } else {
                        statusBadge = `<span class="px-2 py-0.5 bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 rounded text-[10px] font-semibold animate-pulse"><i class="fa-solid fa-spinner animate-spin text-[8px] mr-1"></i>Đang trực</span>`;
                    }
                }

                tr.innerHTML = `
                    <td class="py-3 px-3">
                        <p class="font-semibold text-white text-[12px]">${log.employeeName}</p>
                        <p class="text-[10px] text-slate-500">${log.role}</p>
                    </td>
                    <td class="py-3 px-3 font-mono text-[11px] text-slate-350">${checkinStr}</td>
                    <td class="py-3 px-3 font-mono text-[11px] text-slate-350">${checkoutStr}</td>
                    <td class="py-3 px-3">${hourBadge}</td>
                    <td class="py-3 px-3">${statusBadge}</td>
                `;
                tbody.appendChild(tr);
            });
        }

        function renderDashboardAttendance() {
            const tbody = document.getElementById('dashboard-time-tbody');
            if (!tbody) return;
            tbody.innerHTML = '';

            // Get only today's records or active ones
            const todayStr = new Date().toISOString().split('T')[0];
            const list = timekeepingLogs.filter(log =>
                log.checkInTime.startsWith(todayStr) || !log.checkOutTime
            ).slice(0, 5); // Limit to top 5 for dashboard screen

            if (list.length === 0) {
                tbody.innerHTML = `<tr><td colspan="6" class="py-6 text-center text-slate-500">Hôm nay chưa có ai Check-in ca.</td></tr>`;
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

                tr.innerHTML = `
                    <td class="py-3 font-semibold text-white">${log.employeeName}</td>
                    <td class="py-3 text-slate-400">${log.role}</td>
                    <td class="py-3 font-mono">${cIn}</td>
                    <td class="py-3 font-mono">${cOut}</td>
                    <td class="py-3 font-mono font-bold text-slate-200">${log.checkOutTime ? formatHours(log.actualHours) : '-'}</td>
                    <td class="py-3 text-right">${statusBadge}</td>
                `;
                tbody.appendChild(tr);
            });
        }

        function renderTimekeepingDailyStats() {
            let activeCount = 0;
            let completedTodayCount = 0;
            let totalHoursToday = 0;
            let warningCount = 0;
            
            const todayStr = new Date().toISOString().split('T')[0];
            const now = new Date();

            timekeepingLogs.forEach(log => {
                if (!log.checkOutTime) {
                    activeCount++;
                    const checkinDate = new Date(log.checkInTime);
                    if ((now - checkinDate) / (1000 * 60 * 60) >= 12) {
                        warningCount++;
                    }
                } else if (log.checkOutTime.startsWith(todayStr)) {
                    completedTodayCount++;
                    totalHoursToday += log.actualHours;
                }
            });

            document.getElementById('tk-stat-active').innerText = activeCount;
            document.getElementById('tk-stat-completed').innerText = completedTodayCount;
            document.getElementById('tk-stat-hours').innerText = totalHoursToday.toFixed(1);
            document.getElementById('tk-stat-warnings').innerText = warningCount;
        }

        function updateEmpStatusIndicator() {
            const empId = document.getElementById('terminal-emp-select').value;
            const indicator = document.getElementById('emp-status-indicator');
            const dailyCard = document.getElementById('daily-info-card');
            
            if (!indicator) return;
            if (!empId) { 
                indicator.classList.add('hidden'); 
                if(dailyCard) dailyCard.classList.add('hidden');
                return; 
            }

            const isActive = timekeepingLogs.some(log => log.employeeId == empId && !log.checkOutTime);
            indicator.classList.remove('hidden', 'bg-emerald-500/10', 'text-emerald-400', 'border-emerald-500/20', 'bg-amber-500/10', 'text-amber-400', 'border-amber-500/20', 'border');
            if (isActive) {
                indicator.className = 'px-3 py-2 rounded-lg text-xs font-semibold flex items-center gap-2 bg-emerald-500/10 border border-emerald-500/20 text-emerald-400';
                indicator.innerHTML = '<i class="fa-solid fa-circle-dot animate-pulse"></i> Nhân viên đang trong ca &mdash; nhấn <strong>RA CA</strong> khi kết thúc';
            } else {
                indicator.className = 'px-3 py-2 rounded-lg text-xs font-semibold flex items-center gap-2 bg-slate-800 text-slate-400';
                indicator.innerHTML = '<i class="fa-solid fa-circle-minus"></i> Nhân viên chưa vào ca &mdash; nhấn <strong>VÀO CA</strong> để bắt đầu';
            }
            
            if (dailyCard) {
                const todayStr = new Date().toISOString().split('T')[0];
                const todaysLogs = timekeepingLogs.filter(log => log.employeeId == empId && log.checkOutTime && log.checkOutTime.startsWith(todayStr));
                if (todaysLogs.length > 0) {
                    const totalHours = todaysLogs.reduce((sum, log) => sum + (log.actualHours || 0), 0);
                    const hourlyWage = todaysLogs[0].hourlyWage || 0;
                    const tempSalary = totalHours * hourlyWage;
                    
                    dailyCard.classList.remove('hidden');
                    dailyCard.innerHTML = `
                        <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-3 flex items-center gap-2"><i class="fa-solid fa-receipt text-slate-400"></i> Báo cáo ca làm hôm nay</div>
                        <div class="flex justify-between items-center mb-1.5">
                            <span class="text-xs text-slate-300">Tổng thời gian:</span>
                            <span class="text-xs font-mono font-bold text-violet-400">${formatHours(totalHours)}</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-xs text-slate-300">Tạm tính lương:</span>
                            <span class="text-sm font-mono font-bold text-amber-400">${tempSalary.toLocaleString('vi-VN')} đ</span>
                        </div>
                    `;
                } else {
                    dailyCard.classList.add('hidden');
                }
            }
        }

        // Attendance Execution API Handlers
        async function handleAttendance(employeeId, action, notes) {
            if (!employeeId) {
                showToast("Bạn phải chọn một nhân viên để ghi nhận điểm danh!", "error");
                return;
            }
            if (action === 'checkout') {
                if (!confirm("Bạn có chắc chắn muốn xác nhận RA CA cho nhân viên này? Lương ca làm sẽ được chốt.")) {
                    return;
                }
            }

            const url = `/api/timekeeping/${action}`;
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

                showToast(`${action === 'checkin' ? 'Vào ca thành công! Bắt đầu ghi giờ.' : 'Ra ca hoàn tất! Lương ca trực đã được tính lũy.'}`, "success");

                // Removed clear notes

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
            handleAttendance(empId, action, '');
        }

        function handleTerminalAttendance(action) {
            const empId = document.getElementById('terminal-emp-select').value;
            handleAttendance(empId, action, '');
        }

        // Update date display in clock
        function updateClockDateDisplay() {
            const el = document.getElementById('terminal-date-display');
            if (el) {
                const now = new Date();
                el.textContent = now.toLocaleDateString('vi-VN', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
            }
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

            tbody.innerHTML = `
                <tr>
                    <td colspan="7" class="p-8 text-center text-slate-500">Đang tổng hợp dữ liệu và tính lương...</td>
                </tr>
            `;

            try {
                const res = await fetch(`/api/payroll?year=${year}&month=${month}`);
                const data = await res.json();

                renderPayrollStats(data.report);

                tbody.innerHTML = '';
                if (data.report.length === 0) {
                    tbody.innerHTML = `
                        <tr>
                            <td colspan="7" class="p-8 text-center text-slate-500">Tháng này chưa ghi nhận ca làm hay chấm công thành công nào.</td>
                        </tr>
                    `;
                    return;
                }

                data.report.forEach(p => {
                    const tr = document.createElement('tr');
                    tr.className = "hover:bg-slate-900/20 border-b border-slate-800/40 text-slate-350";

                    let actionBtns = '';
                    if (p.paymentStatus === 'unpaid') {
                        actionBtns = `
                            <div class="flex items-center justify-center gap-2">
                                <button onclick='openPayrollAdjustmentModal(${JSON.stringify(p)})' class="px-2 py-1 bg-blue-500/10 text-blue-400 rounded hover:bg-blue-500/20 text-[11px]"><i class="fa-solid fa-pen"></i></button>
                                <button onclick='paySalary("${p.employeeId}")' class="px-2 py-1 bg-emerald-500/10 text-emerald-400 rounded hover:bg-emerald-500/20 text-[11px]"><i class="fa-solid fa-check"></i> Thanh toán</button>
                            </div>
                        `;
                    } else {
                        actionBtns = `
                            <div class="flex items-center justify-center gap-2">
                                <button onclick='openPayslipModal(${JSON.stringify(p)})' class="px-2 py-1 bg-amber-500/10 text-amber-400 rounded hover:bg-amber-500/20 text-[11px]"><i class="fa-solid fa-file-invoice"></i> Xem phiếu lương</button>
                            </div>
                        `;
                    }
                    
                    let statusBadge = p.paymentStatus === 'paid' 
                        ? '<span class="px-2 py-0.5 rounded text-[10px] bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">Đã thanh toán</span>' 
                        : '<span class="px-2 py-0.5 rounded text-[10px] bg-slate-500/20 text-slate-400 border border-slate-500/30">Chưa thanh toán</span>';

                    tr.innerHTML = `
                        <td class="p-4">
                            <div class="font-semibold text-white text-[12px]">${p.name}</div>
                            <div class="text-[10px] text-slate-500 font-mono">${p.employeeId} | ${p.role}</div>
                        </td>
                        <td class="p-4">
                            <div class="text-slate-300 font-mono text-[12px]">${p.hourlyWage.toLocaleString('vi-VN')} đ/h</div>
                        </td>
                        <td class="p-4 font-mono text-slate-300 text-[12px]">${p.totalHours} h</td>
                        <td class="p-4 font-mono text-emerald-400 text-[12px]">${p.bonus > 0 ? '+' : ''}${p.bonus.toLocaleString('vi-VN')} đ</td>
                        <td class="p-4 font-mono text-rose-400 text-[12px]">${p.penalty > 0 ? '-' : ''}${p.penalty.toLocaleString('vi-VN')} đ</td>
                        <td class="p-4 font-mono text-rose-400 text-[12px]">${p.advance > 0 ? '-' : ''}${p.advance.toLocaleString('vi-VN')} đ</td>
                        <td class="p-4 text-right font-mono font-bold text-amber-400 text-[14px]">${p.totalWage.toLocaleString('vi-VN')} đ</td>
                        <td class="p-4 text-center">${statusBadge}</td>
                        <td class="p-4 text-center">${actionBtns}</td>
                    `;
                    tbody.appendChild(tr);
                });
            } catch (err) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="7" class="p-8 text-center text-rose-500">Không thể kết nối đến máy chủ tính lương!</td>
                    </tr>
                `;
            }
        }

        let payrollChartInstance = null;

        function renderPayrollStats(reportData) {
            if (!reportData || reportData.length === 0) {
                document.getElementById('stat-total-budget').innerText = '0 đ';
                document.getElementById('stat-avg-salary').innerText = '0 đ';
                document.getElementById('stat-highest-salary').innerText = '0 đ';
                document.getElementById('stat-highest-emp').innerText = '-';
                document.getElementById('stat-most-hours').innerText = '0 giờ';
                document.getElementById('stat-most-hours-emp').innerText = '-';
                if(payrollChartInstance) payrollChartInstance.destroy();
                return;
            }

            let totalBudget = 0;
            let highestSalary = 0;
            let highestEmp = '';
            let mostHours = 0;
            let mostHoursEmp = '';

            reportData.forEach(p => {
                totalBudget += p.totalWage;
                if (p.totalWage > highestSalary) {
                    highestSalary = p.totalWage;
                    highestEmp = p.name;
                }
                if (p.totalHours > mostHours) {
                    mostHours = p.totalHours;
                    mostHoursEmp = p.name;
                }
            });

            const avgSalary = totalBudget / reportData.length;

            document.getElementById('stat-total-budget').innerText = totalBudget.toLocaleString('vi-VN') + ' đ';
            document.getElementById('stat-avg-salary').innerText = Math.round(avgSalary).toLocaleString('vi-VN') + ' đ';
            document.getElementById('stat-highest-salary').innerText = highestSalary.toLocaleString('vi-VN') + ' đ';
            document.getElementById('stat-highest-emp').innerText = highestEmp;
            document.getElementById('stat-most-hours').innerText = mostHours + ' giờ';
            document.getElementById('stat-most-hours-emp').innerText = mostHoursEmp;

            // Chart
            const sortedBySalary = [...reportData].sort((a, b) => b.totalWage - a.totalWage).slice(0, 10);
            const labels = sortedBySalary.map(p => p.name);
            const wages = sortedBySalary.map(p => p.totalWage);

            const ctx = document.getElementById('payrollChart').getContext('2d');
            
            if (payrollChartInstance) {
                payrollChartInstance.destroy();
            }

            payrollChartInstance = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Tổng thực nhận (VNĐ)',
                        data: wages,
                        backgroundColor: 'rgba(139, 92, 246, 0.5)', // brand-500 with opacity
                        borderColor: 'rgba(139, 92, 246, 1)',
                        borderWidth: 1,
                        borderRadius: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: 'rgba(255, 255, 255, 0.05)' },
                            ticks: { color: '#94a3b8' }
                        },
                        x: {
                            grid: { display: false },
                            ticks: { color: '#94a3b8' }
                        }
                    },
                    plugins: {
                        legend: { labels: { color: '#cbd5e1' } }
                    }
                }
            });
        }

        // PAYROLL MODALS & ACTIONS
        function openPayrollAdjustmentModal(p) {
            document.getElementById('adj-emp-id').value = p.employeeId;
            document.getElementById('adj-bonus').value = p.bonus || 0;
            document.getElementById('adj-penalty').value = p.penalty || 0;
            const modal = document.getElementById('modal-payroll-adjustment');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            setTimeout(() => { modal.firstElementChild.classList.remove('scale-95'); modal.firstElementChild.classList.add('scale-100'); }, 10);
        }

        function closePayrollAdjustmentModal() {
            const modal = document.getElementById('modal-payroll-adjustment');
            modal.firstElementChild.classList.remove('scale-100');
            modal.firstElementChild.classList.add('scale-95');
            setTimeout(() => { modal.classList.add('hidden'); modal.classList.remove('flex'); }, 200);
        }

        async function savePayrollAdjustment(e) {
            e.preventDefault();
            const year = document.getElementById('payroll-year').value;
            const month = document.getElementById('payroll-month').value;
            const empId = document.getElementById('adj-emp-id').value;
            
            const payload = {
                employeeId: empId,
                month: parseInt(month),
                year: parseInt(year),
                bonus: parseFloat(document.getElementById('adj-bonus').value) || 0,
                penalty: parseFloat(document.getElementById('adj-penalty').value) || 0,
            };

            try {
                const res = await fetch('/api/payroll/adjustment', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                
                if(res.ok) {
                    showToast("Đã lưu các điều chỉnh lương", "success");
                    closePayrollAdjustmentModal();
                    calculatePayroll();
                } else {
                    const data = await res.json();
                    showToast(data.error || "Lỗi lưu điều chỉnh", "error");
                }
            } catch(e) {
                showToast("Lỗi kết nối", "error");
            }
        }

        async function paySalary(empId) {
            if(!confirm("Xác nhận thanh toán lương cho nhân viên này? (Sau khi thanh toán sẽ không thể sửa lương)")) return;
            
            const year = document.getElementById('payroll-year').value;
            const month = document.getElementById('payroll-month').value;
            
            try {
                const res = await fetch('/api/payroll/pay', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ employeeId: empId, month: parseInt(month), year: parseInt(year) })
                });
                
                if(res.ok) {
                    showToast("Thanh toán thành công!", "success");
                    calculatePayroll();
                } else {
                    const data = await res.json();
                    showToast(data.error || "Lỗi thanh toán", "error");
                }
            } catch(e) {
                showToast("Lỗi kết nối", "error");
            }
        }

        function openPayslipModal(p) {
            const year = document.getElementById('payroll-year').value;
            const month = document.getElementById('payroll-month').value;
            
            const content = `
<div>Chi tiết bảng lương <span class="font-bold">${p.name}</span></div>
<div>Tháng: ${month.toString().padStart(2, '0')}/${year}</div>
<div class="border-t border-dashed border-slate-300 my-2"></div>
<div class="flex justify-between"><span>Ca hoàn thành:</span> <span>${p.shiftsCount}</span></div>
<div class="flex justify-between"><span>Tổng giờ:</span> <span>${p.totalHours}</span></div>
<div class="flex justify-between"><span>Lương giờ:</span> <span>${p.hourlyWage.toLocaleString('vi-VN')} đ</span></div>
<div class="border-t border-dashed border-slate-300 my-2"></div>
<div class="flex justify-between font-bold"><span>Tổng lương cơ bản:</span> <span>${p.basicSalary.toLocaleString('vi-VN')} đ</span></div>
<div class="flex justify-between text-rose-400"><span>Đã ứng:</span> <span>${p.advance > 0 ? '-' : ''}${p.advance.toLocaleString('vi-VN')} đ</span></div>
<div class="flex justify-between"><span>Thưởng:</span> <span>${p.bonus.toLocaleString('vi-VN')} đ</span></div>
<div class="flex justify-between"><span>Phạt:</span> <span>${p.penalty > 0 ? '-' : ''}${p.penalty.toLocaleString('vi-VN')} đ</span></div>
<div class="border-t-2 border-black my-2"></div>
<div class="flex justify-between font-bold text-base"><span>Tổng thực nhận:</span> <span>${p.totalWage.toLocaleString('vi-VN')} đ</span></div>
            `;
            
            document.getElementById('payslip-content').innerHTML = content;
            const modal = document.getElementById('modal-payslip');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            setTimeout(() => { modal.firstElementChild.classList.remove('scale-95'); modal.firstElementChild.classList.add('scale-100'); }, 10);
        }
        
        function closePayslipModal() {
            const modal = document.getElementById('modal-payslip');
            modal.firstElementChild.classList.remove('scale-100');
            modal.firstElementChild.classList.add('scale-95');
            setTimeout(() => { modal.classList.add('hidden'); modal.classList.remove('flex'); }, 200);
        }

        // ============================
        // SALARY ADVANCE FUNCTIONS
        // ============================
        function openAdvanceModal() {
            const modal = document.getElementById('modal-salary-advance');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            setTimeout(() => { modal.firstElementChild.classList.remove('scale-95'); modal.firstElementChild.classList.add('scale-100'); }, 10);

            // Populate employees select
            const empSelect = document.getElementById('adv-employee-id');
            empSelect.innerHTML = '<option value="">-- Chọn nhân viên --</option>';
            if (typeof employees !== 'undefined' && employees.length > 0) {
                employees.forEach(emp => {
                    if (emp.status === 'active') {
                        empSelect.innerHTML += `<option value="${emp.id}">${emp.name} (${emp.id})</option>`;
                    }
                });
            }

            document.getElementById('adv-date').value = new Date().toISOString().split('T')[0];
            fetchAdvances();
        }

        function closeAdvanceModal() {
            const modal = document.getElementById('modal-salary-advance');
            modal.firstElementChild.classList.remove('scale-100');
            modal.firstElementChild.classList.add('scale-95');
            setTimeout(() => { modal.classList.add('hidden'); modal.classList.remove('flex'); }, 200);
        }

        // Tải thông tin hạn mức ứng lương của 1 nhân viên (để hiển thị panel)
        async function loadAdvanceInfo(employeeId) {
            const infoPanel = document.getElementById('adv-salary-info');
            if (!employeeId) { infoPanel.classList.add('hidden'); return; }

            const year  = document.getElementById('payroll-year').value;
            const month = document.getElementById('payroll-month').value;

            try {
                const [payrollRes, advRes] = await Promise.all([
                    fetch(`/api/payroll?month=${month}&year=${year}`),
                    fetch(`/api/salary-advances?month=${month}&year=${year}`)
                ]);
                const payrollData = await payrollRes.json();
                const advData = await advRes.json();

                const empPayroll = (payrollData.report || []).find(r => r.employeeId === employeeId);
                const earned = empPayroll ? empPayroll.basicSalary : 0;
                const maxAllowed = earned * 0.5;

                const advCount = advData.filter(a => a.employee_id === employeeId && ['pending','approved'].includes(a.status)).length;

                document.getElementById('adv-info-earned').textContent  = Number(earned).toLocaleString('vi-VN') + ' đ';
                document.getElementById('adv-info-max').textContent      = Number(maxAllowed).toLocaleString('vi-VN') + ' đ';
                document.getElementById('adv-info-count').textContent    = advCount + ' / 2 lần';
                document.getElementById('adv-info-count').className      = advCount >= 2
                    ? 'font-bold text-rose-600'
                    : 'font-bold text-emerald-600';

                infoPanel.classList.remove('hidden');

                // Gợi ý max cho trường số tiền
                if (maxAllowed > 0) {
                    document.getElementById('adv-amount').max = maxAllowed;
                    document.getElementById('adv-amount').placeholder = `Tối đa ${Number(maxAllowed).toLocaleString('vi-VN')} đ`;
                }
            } catch(_) {
                infoPanel.classList.add('hidden');
            }
        }

        function onAdvEmployeeChange() {
            const empId = document.getElementById('adv-employee-id').value;
            loadAdvanceInfo(empId);
        }

        async function fetchAdvances() {
            const tbody = document.getElementById('advances-tbody');
            tbody.innerHTML = `<tr><td colspan="7" class="p-4 text-center text-orange-400"><i class="fa-solid fa-spinner fa-spin mr-2"></i>Đang tải...</td></tr>`;

            const year = document.getElementById('payroll-year').value;
            const month = document.getElementById('payroll-month').value;

            try {
                const res = await fetch(`/api/salary-advances?month=${month}&year=${year}`);
                if (!res.ok) throw new Error('Server error');
                const data = await res.json();

                if (data.length === 0) {
                    tbody.innerHTML = `<tr><td colspan="7" class="p-6 text-center text-orange-300">Không có dữ liệu ứng lương trong tháng này.</td></tr>`;
                    return;
                }

                tbody.innerHTML = '';
                data.forEach(adv => {
                    let statusBadge = '';
                    let actionBtns  = '';
                    let managerNote = '';

                    if (adv.status === 'pending') {
                        statusBadge = `<span class="px-2 py-1 bg-amber-100 text-amber-600 rounded-full text-[10px] font-semibold border border-amber-200">Chờ duyệt</span>`;
                        actionBtns  = `
                            <button onclick="updateAdvanceStatus(${adv.id}, 'approved')" class="text-emerald-600 hover:text-emerald-700 mr-2 w-7 h-7 rounded-full bg-emerald-100 hover:bg-emerald-200 inline-flex items-center justify-center transition" title="Duyệt"><i class="fa-solid fa-check text-[10px]"></i></button>
                            <button onclick="updateAdvanceStatus(${adv.id}, 'rejected')" class="text-rose-500 hover:text-rose-700 w-7 h-7 rounded-full bg-rose-100 hover:bg-rose-200 inline-flex items-center justify-center transition" title="Từ chối"><i class="fa-solid fa-xmark text-[10px]"></i></button>
                        `;
                        managerNote = `<span class="text-gray-300 italic text-[10px]">—</span>`;
                    } else if (adv.status === 'approved') {
                        statusBadge = `<span class="px-2 py-1 bg-emerald-100 text-emerald-600 rounded-full text-[10px] font-semibold border border-emerald-200">Đã duyệt</span>`;
                        actionBtns  = `<span class="text-gray-400 text-[10px]">Đã xử lý</span>`;
                        managerNote = adv.manager_note
                            ? `<span class="text-emerald-600 text-[10px]" title="${adv.manager_note}"><i class="fa-solid fa-comment-dots mr-1"></i>${adv.manager_note.length > 30 ? adv.manager_note.substring(0,30)+'…' : adv.manager_note}</span>`
                            : `<span class="text-gray-300 italic text-[10px]">—</span>`;
                    } else {
                        statusBadge = `<span class="px-2 py-1 bg-rose-100 text-rose-500 rounded-full text-[10px] font-semibold border border-rose-200">Từ chối</span>`;
                        actionBtns  = `<span class="text-gray-400 text-[10px]">Đã xử lý</span>`;
                        managerNote = adv.manager_note
                            ? `<span class="text-rose-400 text-[10px]" title="${adv.manager_note}"><i class="fa-solid fa-comment-dots mr-1"></i>${adv.manager_note.length > 30 ? adv.manager_note.substring(0,30)+'…' : adv.manager_note}</span>`
                            : `<span class="text-gray-300 italic text-[10px]">—</span>`;
                    }

                    const dateStr = new Date(adv.date).toLocaleDateString('vi-VN');
                    const empName = adv.employee ? adv.employee.name : 'N/A';
                    const empCode = adv.employee ? adv.employee.id : '';

                    tbody.innerHTML += `
                        <tr class="hover:bg-orange-50/60 transition border-b border-orange-50">
                            <td class="p-3 font-mono text-[10px] text-gray-500">${dateStr}</td>
                            <td class="p-3">
                                <div class="font-semibold text-gray-700 text-[11px]">${empName}</div>
                                <div class="text-[9px] text-gray-400">${empCode}</div>
                            </td>
                            <td class="p-3 font-mono text-orange-500 font-bold">${Number(adv.amount).toLocaleString('vi-VN')} đ</td>
                            <td class="p-3 text-[10px] text-gray-500 max-w-[120px] truncate" title="${adv.reason || ''}">${adv.reason || '-'}</td>
                            <td class="p-3 text-center">${statusBadge}</td>
                            <td class="p-3 max-w-[160px]">${managerNote}</td>
                            <td class="p-3 text-center">${actionBtns}</td>
                        </tr>
                    `;
                });
            } catch (e) {
                tbody.innerHTML = `<tr><td colspan="7" class="p-4 text-center text-rose-500"><i class="fa-solid fa-triangle-exclamation mr-1"></i>Lỗi tải dữ liệu.</td></tr>`;
            }
        }

        async function createSalaryAdvance(e) {
            e.preventDefault();
            const btn = e.target.querySelector('button[type="submit"]');
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang xử lý...';

            const payload = {
                employee_id: document.getElementById('adv-employee-id').value,
                amount: document.getElementById('adv-amount').value,
                date: document.getElementById('adv-date').value,
                reason: document.getElementById('adv-reason').value
            };

            try {
                const res = await fetch('/api/salary-advances', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    },
                    body: JSON.stringify(payload)
                });

                if (res.ok) {
                    showToast("Tạo yêu cầu ứng lương thành công!", "success");
                    document.getElementById('form-salary-advance').reset();
                    document.getElementById('adv-date').value = new Date().toISOString().split('T')[0];
                    fetchAdvances();
                    calculatePayroll();
                } else {
                    const data = await res.json();
                    showToast(data.message || "Lỗi tạo ứng lương", "error");
                }
            } catch (err) {
                showToast("Lỗi kết nối", "error");
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-plus"></i> Tạo mới';
            }
        }

        // Biến lưu trạng thái modal phê duyệt
        let _pendingApproveId = null;
        let _pendingApproveStatus = null;

        function updateAdvanceStatus(id, status) {
            _pendingApproveId     = id;
            _pendingApproveStatus = status;

            const isApprove = status === 'approved';
            const modal     = document.getElementById('modal-approve-note');
            const title     = document.getElementById('approve-note-title');
            const confirmBtn = document.getElementById('approve-note-confirm-btn');

            title.textContent = isApprove ? '✅ Xác nhận DUYỆT yêu cầu ứng lương' : '❌ Xác nhận TỪ CHỐI yêu cầu ứng lương';
            title.className   = isApprove ? 'text-base font-bold text-emerald-700' : 'text-base font-bold text-rose-600';
            confirmBtn.textContent = isApprove ? 'Duyệt' : 'Từ chối';
            confirmBtn.className   = isApprove
                ? 'px-4 py-2 text-xs font-semibold text-white bg-emerald-500 hover:bg-emerald-600 rounded-lg transition'
                : 'px-4 py-2 text-xs font-semibold text-white bg-rose-500 hover:bg-rose-600 rounded-lg transition';

            document.getElementById('approve-note-input').value = '';
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            setTimeout(() => document.getElementById('approve-note-input').focus(), 50);
        }

        function cancelApproveNote() {
            const modal = document.getElementById('modal-approve-note');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            _pendingApproveId = null;
            _pendingApproveStatus = null;
        }

        async function confirmApproveNote() {
            if (!_pendingApproveId || !_pendingApproveStatus) return;

            const note   = document.getElementById('approve-note-input').value.trim();
            const id     = _pendingApproveId;
            const status = _pendingApproveStatus;
            cancelApproveNote();

            try {
                const res = await fetch(`/api/salary-advances/${id}/status`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    },
                    body: JSON.stringify({ status, manager_note: note })
                });

                const data = await res.json();
                if (res.ok) {
                    showToast(data.message || 'Cập nhật thành công!', 'success');
                    fetchAdvances();
                    calculatePayroll();

                    // Sau khi duyệt/từ chối: xoá nhân viên đó khỏi dropdown tạo mới
                    const processedEmpId = data.data?.employee_id;
                    if (processedEmpId) {
                        const empSelect = document.getElementById('adv-employee-id');
                        const optionToRemove = empSelect.querySelector(`option[value="${processedEmpId}"]`);
                        if (optionToRemove) optionToRemove.remove();

                        // Nếu nhân viên đang được chọn trong form là người vừa xử lý → reset form & ẩn panel
                        if (empSelect.value === processedEmpId || empSelect.value === '') {
                            empSelect.value = '';
                            document.getElementById('form-salary-advance').reset();
                            document.getElementById('adv-date').value = new Date().toISOString().split('T')[0];
                            document.getElementById('adv-salary-info').classList.add('hidden');
                            document.getElementById('adv-amount').placeholder = 'VD: 500000';
                            document.getElementById('adv-amount').removeAttribute('max');
                        }
                    }
                } else {
                    showToast(data.message || 'Lỗi cập nhật trạng thái', 'error');
                }
            } catch (err) {
                showToast('Lỗi kết nối', 'error');
            }
        }

        function simulateExportCSV() {
            const year = document.getElementById('payroll-year').value;
            const month = document.getElementById('payroll-month').value;
            showToast(`Đã chuẩn bị tệp báo cáo lương tháng ${month}/${year}. Trình duyệt đang đóng gói Excel... `, "info");

            setTimeout(() => {
                showToast("Xuất Excel mô phỏng thành công! (Dữ liệu sẵn sàng tải xuống)", "success");
            }, 1500);
        }

        // 7. Shift Registration & Scheduling
        // 7. Shift Registration & Scheduling
        let timetableStatsList = [];
        let registrationsList = [];
        const shiftTypes = [
            { name: 'Ca Sáng', start: '08:00', end: '12:00' },
            { name: 'Ca Chiều', start: '13:00', end: '17:00' },
            { name: 'Ca Tối', start: '18:00', end: '22:00' }
        ];

        function getWeekDates(currDate = new Date()) {
            let curr = new Date(currDate);
            let day = curr.getDay();
            let diff = curr.getDate() - day + (day == 0 ? -6 : 1);
            let mon = new Date(curr.setDate(diff));
            let dates = [];
            for (let i = 0; i < 7; i++) {
                let d = new Date(mon);
                d.setDate(mon.getDate() + i);
                dates.push({
                    dateStr: d.toLocaleDateString('en-CA'),
                    label: d.toLocaleDateString('vi-VN', { weekday: 'short', day: 'numeric', month: 'numeric' }),
                    isWeekend: (i === 5 || i === 6)
                });
            }
            return dates;
        }

        let weekDates = getWeekDates();
        let isViewAll = false;

        function isSlotAvailable(shiftId, dateStr) {
            if (!timetableStatsList) return true;
            let parts = shiftId.split('-');
            if (parts.length < 2) return true;
            let start = parts[0];
            let end = parts[1];
            
            let dObj = new Date(dateStr);
            let dayOfWeek = dObj.getDay();
            let maxSlots = (dayOfWeek === 0 || dayOfWeek === 6) ? 7 : 5;
            
            let stat = timetableStatsList.find(s => s.date === dateStr && s.startTime === start && s.endTime === end);
            let count = stat ? parseInt(stat.count) : 0;
            return count < maxSlots;
        }

        function updateWeekPickerUI() {
            const picker = document.getElementById('week-picker');
            if (picker) picker.value = weekDates[0].dateStr;
        }

        function setWeek(dateStr) {
            isViewAll = false;
            weekDates = getWeekDates(new Date(dateStr));
            updateWeekPickerUI();
            reloadAllShiftData();
        }

        function prevWeek() {
            let d = new Date(weekDates[0].dateStr);
            d.setDate(d.getDate() - 7);
            setWeek(d);
        }

        function nextWeek() {
            let d = new Date(weekDates[0].dateStr);
            d.setDate(d.getDate() + 7);
            setWeek(d);
        }

        function loadAllWeeks() {
            isViewAll = true;
            document.getElementById('week-picker').value = '';
            reloadAllShiftData();
        }

        function reloadAllShiftData() {
            fetchShifts();
        }

        async function fetchTimetableStats() {
            let url = '/api/shifts/timetable-stats';
            if (!isViewAll) {
                url += `?startDate=${weekDates[0].dateStr}&endDate=${weekDates[6].dateStr}`;
            }
            try {
                const res = await fetch(url);
                timetableStatsList = await res.json();
                renderTimetable();
                updateFullShiftsNotification();
            } catch (err) { console.error(err); }
        }

        function updateFullShiftsNotification() {
            if (!timetableStatsList) return;
            let fullShifts = [];
            timetableStatsList.forEach(stat => {
                let dObj = new Date(stat.date);
                let dayOfWeek = dObj.getDay();
                let maxSlots = (dayOfWeek === 0 || dayOfWeek === 6) ? 7 : 5;
                if (parseInt(stat.count) >= maxSlots) {
                    let formattedDate = dObj.toLocaleDateString('vi-VN', { day: '2-digit', month: '2-digit' });
                    let shiftName = stat.startTime.startsWith('08') ? 'Ca Sáng' : (stat.startTime.startsWith('13') ? 'Ca Chiều' : 'Ca Tối');
                    fullShifts.push(`${shiftName} (${formattedDate})`);
                }
            });

            const alertContainer = document.getElementById('global-shift-alert');
            const alertText = document.getElementById('global-shift-alert-text');
            const sysNoticeContainer = document.getElementById('system-notifications-content');
            
            if (fullShifts.length > 0) {
                let msg = `CẢNH BÁO: Đã đủ số lượng đăng ký cho các ca: <strong>${fullShifts.join(', ')}</strong>. Vui lòng không đăng ký thêm!`;
                
                if (alertContainer && alertText) {
                    alertContainer.classList.remove('hidden');
                    alertText.innerHTML = msg;
                }

                if (sysNoticeContainer) {
                    let existingWarning = document.getElementById('sys-notice-full-shifts');
                    if (existingWarning) {
                        existingWarning.innerHTML = `<i class="fa-solid fa-triangle-exclamation mr-1"></i> ${msg}`;
                    } else {
                        sysNoticeContainer.innerHTML += `<p id="sys-notice-full-shifts" class="text-xs text-rose-400 font-semibold leading-relaxed mt-2 p-2 bg-rose-500/10 border border-rose-500/20 rounded-lg">
                            <i class="fa-solid fa-triangle-exclamation mr-1"></i> ${msg}
                        </p>`;
                    }
                }
            } else {
                if (alertContainer) {
                    alertContainer.classList.add('hidden');
                }
                if (sysNoticeContainer) {
                    let existingWarning = document.getElementById('sys-notice-full-shifts');
                    if (existingWarning) {
                        existingWarning.remove();
                    }
                }
            }
        }

        function renderTimetable() {
            const thead = document.getElementById('timetable-header');
            const tbody = document.getElementById('timetable-body');
            if (!thead || !tbody) return;

            let headHtml = '<th class="py-3 px-2 w-32 border-r border-b border-slate-800 text-left text-white">Khung giờ</th>';
            weekDates.forEach(d => {
                let color = d.isWeekend ? 'text-amber-400' : 'text-slate-300';
                headHtml += `<th class="py-3 px-2 border-r border-b border-slate-800 ${color} font-semibold">${d.label}</th>`;
            });
            thead.innerHTML = headHtml;

            tbody.innerHTML = '';
            shiftTypes.forEach(shift => {
                let row = `<tr><td class="py-4 px-2 border-r border-b border-slate-800 text-left bg-slate-900/40">
                    <p class="font-bold text-white text-[13px]">${shift.name}</p>
                    <p class="font-mono text-slate-400 text-[10px]">${shift.start} - ${shift.end}</p>
                </td>`;

                weekDates.forEach(d => {
                    let stat = timetableStatsList.find(s => s.date === d.dateStr && s.startTime === shift.start && s.endTime === shift.end);
                    let count = stat ? parseInt(stat.count) : 0;
                    let maxSlots = d.isWeekend ? 7 : 5;
                    let remaining = maxSlots - count;
                    let isFull = remaining <= 0;

                    let innerContent = '';
                    if (isFull) {
                        statusColor = 'text-rose-500';
                        bgColor = 'bg-rose-500/10 hover:bg-rose-500/20';
                        innerContent = `
                            <i class="fa-solid fa-xmark text-rose-500 text-xl"></i>
                            <div class="text-[11px] ${statusColor} mt-1.5 font-semibold">Đã đầy</div>
                        `;
                    } else if (count === 0) {
                        statusColor = 'text-slate-400 group-hover:text-emerald-400 transition-colors';
                        bgColor = 'bg-slate-800/20 hover:bg-emerald-500/10 border-dashed border-slate-700/50 hover:border-emerald-500/30 border-2';
                        innerContent = `
                            <div class="px-3 py-1.5 rounded bg-slate-700/50 text-slate-300 text-[11px] font-semibold group-hover:bg-emerald-500/20 group-hover:text-emerald-400 transition-colors shadow-sm">
                                Đăng ký
                            </div>
                        `;
                    } else {
                        statusColor = remaining <= 2 ? 'text-amber-500' : 'text-emerald-500';
                        let iconColor = remaining <= 2 ? 'text-amber-500' : 'text-emerald-500';
                        bgColor = remaining <= 2 ? 'bg-amber-500/10 hover:bg-amber-500/20' : 'bg-emerald-500/10 hover:bg-emerald-500/20';
                        innerContent = `
                            <i class="fa-solid fa-circle-plus ${iconColor} text-xl group-hover:scale-110 transition-transform"></i>
                            <div class="text-[11px] ${statusColor} mt-1.5 font-semibold">Còn ${remaining} slot</div>
                        `;
                    }

                    let cursorClass = isFull ? 'cursor-not-allowed' : 'cursor-pointer';
                    let clickHandler = isFull ? '' : `onclick="registerForShift('${d.dateStr}', '${shift.start}', '${shift.end}')"`;

                    row += `<td class="border-r border-b border-slate-800 p-0 h-[80px] align-middle ${cursorClass} group" ${clickHandler} title="${isFull ? 'Đã đầy' : 'Bấm để đăng ký'}">
                        <div class="w-full h-full flex flex-col items-center justify-center ${bgColor} transition ${count === 0 ? '' : 'border border-transparent hover:border-slate-700'}">
                            ${innerContent}
                        </div>
                    </td>`;
                });
                row += '</tr>';
                tbody.innerHTML += row;
            });
        }

        function registerForShift(dateStr, startTime = '08:00', endTime = '12:00', defaultEmpId = '') {
            document.getElementById('reg-shift-date').value = dateStr;
            document.getElementById('reg-shift-start').value = startTime;
            document.getElementById('reg-shift-end').value = endTime;

            let selectedEmpId = defaultEmpId;
            if (!selectedEmpId && CURRENT_USER && employees.length > 0) {
                let emp = employees.find(e => e.phone === CURRENT_USER.phone || e.name === CURRENT_USER.name);
                if (emp) selectedEmpId = emp.id;
            }

            const empSelect = document.getElementById('reg-shift-emp-field');
            if (empSelect) {
                empSelect.value = selectedEmpId;
                if (selectedEmpId && !CAN_MANAGE_SHIFTS) {
                    // User can only register for themselves
                    empSelect.disabled = true;
                }
            }

            document.getElementById('register-shift-modal').classList.remove('hidden');
        }

        function openRegisterModal() {
            registerForShift(new Date().toISOString().split('T')[0]);
        }

        function openScheduleModalFor(empId, dateStr) {
            document.getElementById('shift-emp-field').value = empId || "";
            document.getElementById('shift-date-field').value = dateStr || new Date().toISOString().split('T')[0];
            document.getElementById('shift-start-field').value = "08:00";
            document.getElementById('shift-end-field').value = "12:00";
            document.getElementById('shift-modal').classList.remove('hidden');
        }

        function handleCellClick(event, shiftId, dateStr, force = false) {
            // Ignore clicks if the slot is full and not forced
            if (!force && !isSlotAvailable(shiftId, dateStr)) {
                return;
            }
            // Ignore clicks on inner elements (buttons, drag handles) unless force=true
            if (!force && (event.target.closest('button') || event.target.closest('[draggable]'))) return;

            // Populate the right sidebar form directly
            document.getElementById('sidebar-shift-date').value = dateStr;

            if (shiftId && shiftId.includes('-')) {
                const parts = shiftId.split('-');
                if (parts.length === 2) {
                    document.getElementById('sidebar-shift-start').value = parts[0];
                    document.getElementById('sidebar-shift-end').value = parts[1];
                }
            }

            const empSelect = document.getElementById('sidebar-shift-emp');
            if (empSelect) {
                empSelect.value = ''; // Reset selection
                // Scroll sidebar into view on smaller screens if needed
                document.getElementById('sidebar-shift-form').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        }

        function populateSidebarEmpSelect() {
            const select = document.getElementById('sidebar-shift-emp');
            if (!select) return;

            select.innerHTML = '<option value="">-- Chọn nhân viên --</option>';
            employees.forEach(e => {
                select.innerHTML += `<option value="${e.id}">${e.name} (${e.role})</option>`;
            });

            if (!CAN_MANAGE_SHIFTS && CURRENT_USER) {
                let emp = employees.find(e => e.phone === CURRENT_USER.phone || e.name === CURRENT_USER.name);
                if (emp) {
                    select.value = emp.id;
                    select.disabled = true; // Lock it to themselves
                }
            }
        }

        async function submitSidebarShift(event) {
            event.preventDefault();
            const empId = document.getElementById('sidebar-shift-emp').value;
            const dateStr = document.getElementById('sidebar-shift-date').value;
            const startTime = document.getElementById('sidebar-shift-start').value;
            const endTime = document.getElementById('sidebar-shift-end').value;

            if (!empId) {
                showToast("Vui lòng chọn nhân viên!", "error");
                return;
            }

            const shiftId = `${startTime}-${endTime}`;
            if (!isSlotAvailable(shiftId, dateStr)) {
                showToast("Ca đã đầy, không thể đăng ký thêm!", "error");
                return;
            }

            try {
                let url = `/api/shifts/register`;
                let bodyData = { employee_id: empId, date: dateStr, startTime: startTime, endTime: endTime };

                const res = await fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(bodyData)
                });
                const data = await res.json();
                if (!res.ok) { showToast(data.error || "Lỗi thao tác", "error"); return; }
                showToast("Đã gửi yêu cầu đăng ký ca!", "success");
                
                // Optimistic UI update
                let stat = timetableStatsList.find(s => s.date === dateStr && s.startTime === startTime && s.endTime === endTime);
                if (stat) stat.count = parseInt(stat.count) + 1;
                else timetableStatsList.push({ date: dateStr, startTime: startTime, endTime: endTime, count: 1 });
                renderTimetable(); // Local update instantly
                
                fetchShifts();
            } catch (e) { showToast("Lỗi kết nối", "error"); }
        }

        function closeRegisterShiftModal() {
            const empSelect = document.getElementById('reg-shift-emp-field');
            if (empSelect) empSelect.disabled = false;
            document.getElementById('register-shift-modal').classList.add('hidden');
        }

        async function submitRegisterShift(event) {
            event.preventDefault();
            const empId = document.getElementById('reg-shift-emp-field').value;
            const dateStr = document.getElementById('reg-shift-date').value;
            const startTime = document.getElementById('reg-shift-start').value;
            const endTime = document.getElementById('reg-shift-end').value;

            if (!empId) return;

            const shiftId = `${startTime}-${endTime}`;
            if (!isSlotAvailable(shiftId, dateStr)) {
                showToast("Ca đã đầy, không thể đăng ký thêm!", "error");
                return;
            }

            try {
                const res = await fetch(`/api/shifts/register`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ employee_id: empId, date: dateStr, startTime: startTime, endTime: endTime })
                });
                const data = await res.json();
                if (!res.ok) { showToast(data.error || "Lỗi đăng ký", "error"); return; }
                showToast("Đã gửi yêu cầu đăng ký ca!", "success");
                closeRegisterShiftModal();
                
                // Optimistic UI update for instant feedback
                let stat = timetableStatsList.find(s => s.date === dateStr && s.startTime === startTime && s.endTime === endTime);
                if (stat) stat.count = parseInt(stat.count) + 1;
                else timetableStatsList.push({ date: dateStr, startTime: startTime, endTime: endTime, count: 1 });
                renderTimetable();
                
                // Sync with server in background
                fetchTimetableStats();
                fetchRegistrations();
            } catch (e) { showToast("Lỗi kết nối", "error"); }
        }

        async function fetchRegistrations() {
            let url = '/api/shifts/registrations';
            if (!isViewAll) {
                url += `?startDate=${weekDates[0].dateStr}&endDate=${weekDates[6].dateStr}`;
            }
            try {
                const res = await fetch(url);
                registrationsList = await res.json();
                renderRegistrations();
            } catch (err) { console.error(err); }
        }

        let regCurrentPage = 1;
        const REG_PER_PAGE = 5;

        function renderRegistrations(page) {
            const list = document.getElementById('sidebar-registrations-list');
            const title = document.getElementById('sidebar-registrations-title');
            if (!list) return;

            if (page !== undefined) regCurrentPage = page;

            const pendingCount = registrationsList.filter(r => r.status === 'pending').length;
            if (title) title.innerText = pendingCount;
            list.innerHTML = '';

            if (registrationsList.length === 0) {
                list.innerHTML = '<div class="text-center text-slate-500 py-6 text-[11px]">Không có yêu cầu nào.</div>';
                return;
            }

            const totalPages = Math.ceil(registrationsList.length / REG_PER_PAGE);
            if (regCurrentPage > totalPages) regCurrentPage = totalPages;
            const start = (regCurrentPage - 1) * REG_PER_PAGE;
            const pageItems = registrationsList.slice(start, start + REG_PER_PAGE);

            pageItems.forEach(r => {
                const formattedDate = new Date(r.date).toLocaleDateString('vi-VN', { weekday: 'short', month: 'numeric', day: 'numeric' });
                let hour = parseInt(r.startTime.split(':')[0]);
                let shiftName = '';
                let badgeColor = '';
                if (hour < 12) {
                    shiftName = 'Ca Sáng';
                    badgeColor = 'text-blue-400 border-blue-500/30 bg-blue-500/10';
                } else if (hour < 18) {
                    shiftName = 'Ca Chiều';
                    badgeColor = 'text-amber-400 border-amber-500/30 bg-amber-500/10';
                } else {
                    shiftName = 'Ca Tối';
                    badgeColor = 'text-purple-400 border-purple-500/30 bg-purple-500/10';
                }

                const empName = r.employee ? r.employee.name : r.employee_id;
                const isRejected = r.status === 'rejected';

                const cardBorder = isRejected ? 'border-rose-500/40 bg-rose-900/20' : 'border-slate-700/50';
                const actionButtons = (!isRejected && CAN_MANAGE_SHIFTS) ? `
                    <div class="grid grid-cols-2 border-t border-slate-800 divide-x divide-slate-800">
                        <button onclick="approveRegistration(${r.id})" class="py-2 bg-slate-900/30 hover:bg-emerald-500/15 text-slate-400 hover:text-emerald-400 text-[10px] font-semibold transition group">
                            <i class="fa-solid fa-check mr-1 group-hover:scale-110 transition-transform"></i> Duyệt
                        </button>
                        <button onclick="rejectRegistration(${r.id})" class="py-2 bg-slate-900/30 hover:bg-rose-500/15 text-slate-400 hover:text-rose-400 text-[10px] font-semibold transition group">
                            <i class="fa-solid fa-xmark mr-1 group-hover:scale-110 transition-transform"></i> Từ chối
                        </button>
                    </div>` : (isRejected ? `
                    <div class="px-3 py-2 border-t border-rose-500/20 flex items-center justify-between gap-1.5">
                        <div class="flex items-center gap-1.5">
                            <i class="fa-solid fa-ban text-rose-500 text-[10px]"></i>
                            <span class="text-rose-400 text-[10px] font-semibold">Quản lý đã từ chối ca này</span>
                        </div>
                        <button onclick="restoreRegistration(${r.id})" class="text-blue-400 hover:text-blue-300 text-[10px] font-semibold bg-blue-500/10 hover:bg-blue-500/20 px-2 py-1 rounded transition-colors" title="Khôi phục thành Chờ duyệt"><i class="fa-solid fa-rotate-left mr-1"></i> Khôi phục</button>
                    </div>` : '');

                list.innerHTML += `
                    <div class="bg-slate-900/60 border ${cardBorder} rounded-xl overflow-hidden flex flex-col transition-colors hover:border-slate-600/80">
                        <div class="px-3 py-2 border-b ${isRejected ? 'border-rose-500/20' : 'border-slate-800'} flex justify-between items-center">
                            <div class="flex items-center gap-2">
                                <img src="https://ui-avatars.com/api/?name=${encodeURIComponent(empName)}&background=${isRejected ? '7f1d1d' : '334155'}&color=${isRejected ? 'fca5a5' : '94a3b8'}" class="w-6 h-6 rounded-full shadow-sm" alt="Avatar">
                                <h4 class="font-bold ${isRejected ? 'text-rose-300' : 'text-slate-200'} text-xs">${empName}</h4>
                            </div>
                            <span class="text-[9px] px-1.5 py-0.5 rounded border ${isRejected ? 'text-rose-400 border-rose-500/30 bg-rose-500/10' : badgeColor}">${isRejected ? '❌ Từ chối' : shiftName}</span>
                        </div>
                        <div class="p-3 text-xs ${isRejected ? 'text-rose-400/70' : 'text-slate-400'} flex flex-col gap-1.5">
                            <p><i class="fa-regular fa-calendar w-4 text-center"></i> ${formattedDate}</p>
                            <p><i class="fa-regular fa-clock w-4 text-center"></i> <span class="${isRejected ? 'line-through opacity-60' : ''}">${r.startTime.substring(0, 5)} - ${r.endTime.substring(0, 5)}</span></p>
                        </div>
                        ${actionButtons}
                    </div>
                `;
            });

            // Render pagination controls
            if (totalPages > 1) {
                let paginationHtml = `<div class="flex items-center justify-between mt-3 pt-2 border-t border-slate-800">
                    <span class="text-[10px] text-slate-500">${start + 1}–${Math.min(start + REG_PER_PAGE, registrationsList.length)} / ${registrationsList.length} yêu cầu</span>
                    <div class="flex items-center gap-1">
                        <button onclick="renderRegistrations(${regCurrentPage - 1})" ${regCurrentPage <= 1 ? 'disabled' : ''} class="w-7 h-7 flex items-center justify-center rounded-lg text-slate-400 hover:text-white hover:bg-slate-700 disabled:opacity-30 disabled:cursor-not-allowed transition-colors text-xs">
                            <i class="fa-solid fa-chevron-left"></i>
                        </button>`;
                for (let p = 1; p <= totalPages; p++) {
                    paginationHtml += `<button onclick="renderRegistrations(${p})" class="w-7 h-7 flex items-center justify-center rounded-lg text-[11px] font-semibold transition-colors ${p === regCurrentPage ? 'bg-brand-600 text-white shadow-lg' : 'text-slate-400 hover:text-white hover:bg-slate-700'}">${p}</button>`;
                }
                paginationHtml += `<button onclick="renderRegistrations(${regCurrentPage + 1})" ${regCurrentPage >= totalPages ? 'disabled' : ''} class="w-7 h-7 flex items-center justify-center rounded-lg text-slate-400 hover:text-white hover:bg-slate-700 disabled:opacity-30 disabled:cursor-not-allowed transition-colors text-xs">
                            <i class="fa-solid fa-chevron-right"></i>
                        </button>
                    </div>
                </div>`;
                list.innerHTML += paginationHtml;
            }
        }



        async function approveRegistration(id) {
            try {
                const res = await fetch(`/api/shift-registrations/${id}/approve`, { method: 'POST' });
                if (res.ok) {
                    showToast("Đã duyệt ca và thêm vào Lịch làm chính thức!", "success");
                    fetchRegistrations();
                    fetchTimetableStats();
                    fetchShifts();
                } else {
                    const data = await res.json();
                    showToast(data.error || "Lỗi", "error");
                }
            } catch (e) { }
        }

        async function rejectRegistration(id) {
            try {
                const res = await fetch(`/api/shift-registrations/${id}/reject`, { method: 'POST' });
                if (res.ok) {
                    showToast("Đã từ chối đăng ký!", "info");
                    fetchRegistrations();
                    fetchTimetableStats();
                }
            } catch (e) { }
        }

        async function restoreRegistration(id) {
            try {
                const res = await fetch(`/api/shift-registrations/${id}`, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ status: 'pending' })
                });
                if (res.ok) {
                    showToast("Đã khôi phục ca làm về trạng thái chờ duyệt!", "success");
                    fetchRegistrations();
                    fetchTimetableStats();
                }
            } catch (e) { }
        }// Drag and Drop Grid
        function renderScheduleGrid() {
            const thead = document.getElementById('schedule-grid-header');
            const tbody = document.getElementById('schedule-grid-body');
            if (!thead || !tbody) return;

            let dates = [];
            if (typeof isViewAll !== 'undefined' && isViewAll) {
                dates = [...new Set(shifts.filter(s => s.date).map(s => s.date))].sort();
                if (dates.length === 0) dates.push(new Date().toISOString().split('T')[0]);
            } else {
                dates = weekDates.map(d => d.dateStr);
            }

            let headHtml = '<th class="py-4 px-4 w-56 border-r border-b border-slate-700 text-left text-slate-300 font-medium tracking-wide">Ca làm</th>';
            dates.forEach(d => {
                const dateObj = new Date(d);
                const dayName = dateObj.toLocaleDateString('vi-VN', { weekday: 'short' });
                const dayDate = dateObj.toLocaleDateString('vi-VN', { month: 'numeric', day: 'numeric' });
                headHtml += `<th class="py-4 px-2 border-r border-b border-slate-700 text-center font-medium min-w-[140px]">
                                <div class="text-slate-300 text-sm">${dayName} <span class="text-slate-400 font-normal ml-1">${dayDate}</span></div>
                            </th>`;
            });
            thead.innerHTML = headHtml;
            tbody.innerHTML = '';

            const shiftTypes = [
                { id: '08:00-12:00', name: 'Ca Sáng', time: '08:00 - 12:00', startHour: 8, bg: 'blue' },
                { id: '13:00-17:00', name: 'Ca Chiều', time: '13:00 - 17:00', startHour: 13, bg: 'amber' },
                { id: '18:00-22:00', name: 'Ca Tối', time: '18:00 - 22:00', startHour: 18, bg: 'purple' }
            ];

            shiftTypes.forEach(shiftType => {
                let row = `<tr>
                            <td class="py-4 px-4 border-r border-b border-slate-700 bg-slate-900/40 text-left align-top">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-${shiftType.bg}-500/10 border border-${shiftType.bg}-500/20 flex items-center justify-center text-${shiftType.bg}-400">
                                        <i class="fa-solid fa-clock"></i>
                                    </div>
                                    <div class="flex flex-col">
                                        <span class="text-slate-200 font-semibold text-sm">${shiftType.name}</span>
                                        <span class="text-[10px] text-slate-500 font-mono mt-0.5">${shiftType.time}</span>
                                    </div>
                                </div>
                            </td>`;
                
                dates.forEach(d => {
                    let dObj = new Date(d);
                    let dayOfWeek = dObj.getDay();
                    let maxSlots = (dayOfWeek === 0 || dayOfWeek === 6) ? 7 : 5;

                    let cellShifts = shifts.filter(s => s.date === d && (
                        (shiftType.startHour === 8 && parseInt(s.startTime) < 12) ||
                        (shiftType.startHour === 13 && parseInt(s.startTime) >= 12 && parseInt(s.startTime) < 18) ||
                        (shiftType.startHour === 18 && parseInt(s.startTime) >= 18)
                    ));

                    let cellRegs = registrationsList.filter(r => r.date === d && (
                        (shiftType.startHour === 8 && parseInt(r.startTime) < 12) ||
                        (shiftType.startHour === 13 && parseInt(r.startTime) >= 12 && parseInt(r.startTime) < 18) ||
                        (shiftType.startHour === 18 && parseInt(r.startTime) >= 18)
                    ));

                    let cellContent = '';

                    // Render Pending & Rejected Registrations
                    cellRegs.forEach(r => {
                        let isRejected = r.status === 'rejected';
                        let shiftClasses = '';
                        let statusBadge = '';
                        
                        let empName = r.employee ? r.employee.name : (employees.find(e => e.id == r.employee_id)?.name || 'Unknown');

                        if (isRejected) {
                            shiftClasses = 'bg-rose-500/15 text-rose-300 border-l-2 border-rose-500';
                            statusBadge = `<span class="text-[9px] px-1.5 py-0.5 bg-rose-500/20 text-rose-400 border border-rose-500/30 rounded font-semibold"><i class="fa-solid fa-ban text-[8px] mr-0.5"></i>Từ chối</span>`;
                        } else {
                            shiftClasses = `bg-${shiftType.bg}-500/10 text-${shiftType.bg}-300 border-l-2 border-dashed border-${shiftType.bg}-500`;
                            statusBadge = `<span class="text-[9px] px-1 bg-amber-500/20 text-amber-400 border border-amber-500/30 rounded">Chờ duyệt</span>`;
                        }

                        let actionButtons = '';
                        if (CAN_MANAGE_SHIFTS) {
                            if (isRejected) {
                                actionButtons = `
                                    <div class="flex gap-1 mt-1">
                                        <button onclick="restoreRegistration(${r.id})" class="px-2 py-1 bg-blue-500/20 hover:bg-blue-500/40 text-blue-400 rounded text-[10px] transition-colors" title="Khôi phục lại thành Chờ duyệt"><i class="fa-solid fa-rotate-left"></i> Khôi phục</button>
                                    </div>`;
                            } else {
                                actionButtons = `
                                    <div class="flex gap-1 mt-1">
                                        <button onclick="approveRegistration(${r.id})" class="px-2 py-1 bg-emerald-500/20 hover:bg-emerald-500/40 text-emerald-400 rounded text-[10px] transition-colors" title="Duyệt"><i class="fa-solid fa-check"></i></button>
                                        <button onclick="rejectRegistration(${r.id})" class="px-2 py-1 bg-rose-500/20 hover:bg-rose-500/40 text-rose-400 rounded text-[10px] transition-colors" title="Từ chối"><i class="fa-solid fa-xmark"></i></button>
                                    </div>`;
                            }
                        }

                        cellContent += `
                            <div class="${shiftClasses} rounded-r-md p-2 mb-2 transition flex flex-col gap-1 w-full text-left overflow-hidden">
                                <div class="flex justify-between items-start gap-1">
                                    <span class="font-extrabold text-[13px] uppercase tracking-wide whitespace-nowrap ${isRejected ? 'text-rose-200 line-through opacity-70' : 'text-slate-200'}"><i class="fa-solid fa-user text-[11px] mr-1.5 opacity-70"></i>${empName}</span>
                                    ${statusBadge}
                                </div>
                                ${actionButtons}
                            </div>
                            `;
                    });

                    // Render Scheduled Shifts
                    cellShifts.forEach(s => {
                        let empName = employees.find(e => e.id == s.employeeId)?.name || 'Unknown';
                        
                        let shiftClasses = `bg-${shiftType.bg}-500/20 text-${shiftType.bg}-300 border-l-4 border-${shiftType.bg}-500 hover:bg-${shiftType.bg}-500/30`;
                        
                        let draggableAttr = CAN_MANAGE_SHIFTS ? `draggable="true" ondragstart="dragStart(event, '${s.id}')"` : '';
                        let cursorClass = CAN_MANAGE_SHIFTS ? 'cursor-grab' : '';

                        cellContent += `
                            <div ${draggableAttr} 
                                class="${shiftClasses} rounded-lg p-2.5 mb-2 ${cursorClass} shadow-md border border-slate-700/30 hover:border-slate-500/50 backdrop-blur-sm transition-all duration-300 flex flex-col gap-1 w-full text-left overflow-hidden">
                                <div class="flex justify-between items-start gap-1">
                                    <span class="font-extrabold text-[13px] uppercase tracking-wide whitespace-nowrap text-white"><i class="fa-solid fa-user-check text-[11px] mr-1.5 text-emerald-400"></i>${empName}</span>
                                    <div class="flex items-center gap-1">
                                        ${CAN_MANAGE_SHIFTS ? `
                                        <button onclick="updateShiftStatus('${s.id}', 'Cancelled')" class="text-rose-400 hover:text-rose-300 bg-rose-500/10 hover:bg-rose-500/20 rounded-md px-1.5 py-0.5 transition-colors" title="Hủy ca">
                                            <i class="fa-solid fa-trash text-[10px]"></i>
                                        </button>
                                        ` : ''}
                                    </div>
                                </div>
                            </div>
                            `;
                    });

                    let currentCount = cellShifts.length;
                    let isFull = !isSlotAvailable(shiftType.id, d);
                    let stat = timetableStatsList.find(s => s.date === d && s.startTime === shiftType.id.split('-')[0] && s.endTime === shiftType.id.split('-')[1]);
                    let actualTotalCount = stat ? parseInt(stat.count) : currentCount;
                    let fullBadge = isFull ? `<span class="text-[9px] px-1.5 py-0.5 bg-rose-500/20 text-rose-400 border border-rose-500/30 rounded-full font-semibold mb-2 inline-block"><i class="fa-solid fa-lock text-[8px]"></i> Đã đầy (${actualTotalCount}/${maxSlots})</span>` : `<span class="text-[9px] px-1.5 py-0.5 bg-emerald-500/15 text-emerald-400 border border-emerald-500/20 rounded-full mb-2 inline-block"><i class="fa-solid fa-check text-[8px]"></i> ${actualTotalCount}/${maxSlots} slot</span>`;
                    
                    if (cellContent !== '') {
                        cellContent = fullBadge + cellContent;
                    }

                    if (isFull && cellContent === '') {
                        row += `<td class="p-2 border-r border-b border-slate-700 h-[120px] align-top bg-rose-900/10 relative cursor-not-allowed">
                                <div class="h-full min-h-[90px] w-full flex flex-col items-center justify-center gap-2 rounded-xl border border-dashed border-rose-500/30">
                                    <i class="fa-solid fa-lock text-rose-500/60 text-lg"></i>
                                    <span class="text-rose-400/70 text-[11px] font-semibold">Đã đầy</span>
                                    <span class="text-slate-500 text-[10px]">${maxSlots}/${maxSlots} người</span>
                                </div>
                        </td>`;
                    } else {
                        let innerHtml = '';
                        if (cellContent === '') {
                            innerHtml = `
                                <div class="h-full min-h-[90px] w-full flex flex-col items-center justify-center gap-2 group-hover:bg-slate-800/40 rounded-xl transition-all duration-300 border border-dashed border-transparent group-hover:border-brand-500/30">
                                    <span class="text-slate-600/40 text-[11px] font-medium italic group-hover:opacity-0 transition-opacity duration-300">Trống (0/${maxSlots})</span>
                                    <div class="absolute opacity-0 group-hover:opacity-100 scale-90 group-hover:scale-100 flex items-center gap-1.5 px-3 py-1.5 bg-gradient-to-r from-brand-600 to-brand-500 text-white rounded-lg text-[10px] font-bold transition-all duration-300 shadow-lg shadow-brand-500/25 pointer-events-none">
                                        <i class="fa-solid fa-plus text-[10px]"></i> Đăng ký
                                    </div>
                                </div>
                            `;
                        } else {
                            let addBtn = '';
                            if (!isFull) {
                                addBtn = `
                                <div class="absolute top-2 right-2 w-7 h-7 flex items-center justify-center bg-brand-500 text-white rounded-full opacity-0 group-hover:opacity-100 shadow-lg transform scale-90 group-hover:scale-100 transition-all duration-300 hover:bg-brand-400 hover:shadow-brand-500/50 z-10 cursor-pointer" title="Đăng ký ca làm" onclick="event.stopPropagation(); handleCellClick(event, '${shiftType.id}', '${d}', true)">
                                    <i class="fa-solid fa-plus text-xs"></i>
                                </div>`;
                            }
                            innerHtml = `
                                ${cellContent}
                                ${addBtn}
                            `;
                        }

                        let clickHandler = isFull ? '' : `onclick="handleCellClick(event, '${shiftType.id}', '${d}')"`;
                        let cursorClass = isFull ? 'cursor-not-allowed' : 'cursor-pointer';
                        let pointerEvents = (isFull && !CAN_MANAGE_SHIFTS) ? 'pointer-events-none' : '';
                        let bgClass = isFull ? 'bg-rose-900/10' : 'bg-slate-900/20';

                        row += `<td class="p-2 border-r border-b border-slate-700 h-[120px] align-top ${bgClass} transition-all duration-300 ${!isFull ? 'hover:bg-slate-800/60' : ''} ${cursorClass} ${pointerEvents} relative group" 
                                ondragover="allowDrop(event)" 
                                ondrop="dropShift(event, '${shiftType.id}', '${d}')"
                                ${clickHandler}>
                                ${innerHtml}
                        </td>`;
                    }
                });
                row += '</tr>';
                tbody.innerHTML += row;
            });
        }

        function dragStart(event, shiftId) {
            event.dataTransfer.setData("shiftId", shiftId);
        }

        function allowDrop(event) {
            event.preventDefault();
        }

        function toggleShiftSidebar() {
            const sidebar = document.getElementById('shift-sidebar');
            const icon = document.getElementById('sidebar-toggle-icon');
            if (sidebar.style.display === 'none') {
                sidebar.style.display = '';
                icon.classList.remove('fa-arrow-left');
                icon.classList.add('fa-arrow-right-to-bracket');
            } else {
                sidebar.style.display = 'none';
                icon.classList.remove('fa-arrow-right-to-bracket');
                icon.classList.add('fa-arrow-left');
            }
        }

        async function dropShift(event, targetShiftTime, targetDate) {
            event.preventDefault();
            const shiftId = event.dataTransfer.getData("shiftId");
            if (!shiftId) return;
            
            if (!targetShiftTime) return;
            
            if (!isSlotAvailable(targetShiftTime, targetDate)) {
                showToast("Ca đã đầy, không thể thả nhân viên vào đây.", "error");
                return;
            }

            let startTime = targetShiftTime.split('-')[0];
            let endTime = targetShiftTime.split('-')[1];

            try {
                const res = await fetch(`/api/shifts/${shiftId}/drag-drop`, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ startTime: startTime, endTime: endTime, date: targetDate })
                });

                if (res.ok) {
                    showToast("Xếp lịch thành công!", "success");
                    fetchShifts();
                } else {
                    const data = await res.json();
                    showToast(data.error || "Lỗi kéo thả", "error");
                }
            } catch (e) { console.error(e); }
        }

        function handleCellClick(event, targetShiftTime, dateStr) {
            if (event.target.closest('button') || event.target.closest('[draggable]')) return;

            document.getElementById('sidebar-shift-date').value = dateStr;
            const presetSelect = document.getElementById('sidebar-shift-preset');
            if (presetSelect && targetShiftTime) {
                presetSelect.value = targetShiftTime;
                presetSelect.dispatchEvent(new Event('change'));
            }
            if (window.innerWidth < 1280) {
                document.getElementById('shift-sidebar').scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        function openEditShiftEmployeeModal(shiftId, currentEmpId, isRegistration = false) {
            document.getElementById('edit-shift-id').value = shiftId;
            document.getElementById('edit-shift-is-reg').value = isRegistration ? '1' : '0';
            const selectEl = document.getElementById('edit-shift-emp-field');
            selectEl.innerHTML = '<option value="">-- Chọn nhân viên --</option>';
            
            const activeEmps = employees.filter(e => (e.workStatus || 'active') === 'active');
            activeEmps.forEach(e => {
                const selected = (e.id == currentEmpId) ? 'selected' : '';
                selectEl.innerHTML += `<option value="${e.id}" ${selected}>${e.name} (${e.phone})</option>`;
            });

            document.getElementById('edit-shift-employee-modal').classList.remove('hidden');
        }

        function closeEditShiftEmployeeModal() {
            document.getElementById('edit-shift-employee-modal').classList.add('hidden');
        }

        async function submitEditShiftEmployee(event) {
            event.preventDefault();
            const shiftId = document.getElementById('edit-shift-id').value;
            const newEmpId = document.getElementById('edit-shift-emp-field').value;
            const isReg = document.getElementById('edit-shift-is-reg').value === '1';

            if (!shiftId || !newEmpId) return;

            try {
                const url = isReg ? `/api/shift-registrations/${shiftId}` : `/api/shifts/${shiftId}`;
                const res = await fetch(url, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ employeeId: newEmpId })
                });

                if (res.ok) {
                    showToast('Đã đổi nhân viên cho ca làm thành công!', 'success');
                    closeEditShiftEmployeeModal();
                    if (isReg) fetchRegistrations();
                    fetchShifts();
                } else {
                    const data = await res.json();
                    showToast(data.error || 'Lỗi khi cập nhật ca', 'error');
                }
            } catch (err) {
                console.error(err);
                showToast('Lỗi mạng', 'error');
            }
        }

        // Extend fetchShifts
        const originalFetchShifts = fetchShifts;
        fetchShifts = async function () {
            await originalFetchShifts();
            await fetchTimetableStats();
            await fetchRegistrations();
            renderScheduleGrid();
        };

        // Initial fetch
        setTimeout(() => {
            updateWeekPickerUI();
            fetchShifts();
        }, 800);

        // 6. Settings
        async function loadSettings() {
            try {
                const res = await fetch('/api/settings');
                if (!res.ok) return;
                const data = await res.json();
                
                const elDefaultSalary = document.getElementById('setting-default-salary');
                const elLateMinutes = document.getElementById('setting-allowed-late-minutes');
                const elShiftStart = document.getElementById('setting-shift-start');
                const elShiftEnd = document.getElementById('setting-shift-end');
                const elThemeColor = document.getElementById('setting-theme-color');
                
                if (elDefaultSalary) elDefaultSalary.value = data.default_salary;
                if (elLateMinutes) elLateMinutes.value = data.allowed_late_minutes;
                if (elShiftStart && data.shift_start_time) elShiftStart.value = data.shift_start_time.substring(0, 5);
                if (elShiftEnd && data.shift_end_time) elShiftEnd.value = data.shift_end_time.substring(0, 5);
                if (elThemeColor) elThemeColor.value = data.theme_color;
            } catch (err) {
                console.error("Error loading settings:", err);
            }
        }

        async function saveSettings(event) {
            event.preventDefault();
            const payload = {
                default_salary: document.getElementById('setting-default-salary').value,
                allowed_late_minutes: document.getElementById('setting-allowed-late-minutes').value,
                shift_start_time: document.getElementById('setting-shift-start').value,
                shift_end_time: document.getElementById('setting-shift-end').value,
                theme_color: document.getElementById('setting-theme-color').value,
            };

            try {
                const res = await fetch('/api/settings', {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                
                const data = await res.json();
                if (res.ok) {
                    showToast(data.message || 'Cập nhật thành công', 'success');
                } else {
                    showToast(data.message || 'Lỗi cập nhật cài đặt', 'error');
                }
            } catch (err) {
                showToast('Lỗi kết nối máy chủ', 'error');
            }
        }
    </script>
