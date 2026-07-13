
        const CURRENT_USER = {
            id: "{{ auth()->check() ? auth()->user()->id : '' }}",
            name: "{{ auth()->check() ? auth()->user()->name : '' }}",
            phone: "{{ auth()->check() ? auth()->user()->phone : '' }}"
        };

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

                renderEmployeesTable();
                updateEmployeeSelectors();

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

                    const status = emp.workStatus || 'active';
                    const statusConfig = {
                        active: { label: 'Đang làm việc', dot: 'bg-emerald-400', badge: 'bg-emerald-500/10 border border-emerald-500/20 text-emerald-400' },
                        leave: { label: 'Nghỉ phép', dot: 'bg-amber-400', badge: 'bg-amber-500/10 border border-amber-500/20 text-amber-400' },
                        inactive: { label: 'Đã nghỉ', dot: 'bg-rose-400', badge: 'bg-rose-500/10 border border-rose-500/20 text-rose-400' }
                    };
                    const sc = statusConfig[status] || statusConfig.active;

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

            // Close menus when clicking outside
            document.addEventListener('click', e => {
                if (!e.target.closest('[id^="emp-menu-"]') && !e.target.closest('button[onclick*="toggleEmpMenu"]')) {
                    document.querySelectorAll('[id^="emp-menu-"]').forEach(m => m.classList.add('hidden'));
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
                document.getElementById('emp-profile-schedule-btn').onclick = () => { switchTab('shifts-schedule'); };
                document.getElementById('emp-profile-checkin-btn').onclick = () => quickCheckinEmp(empId);
                panel.classList.remove('hidden');
                panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }

            function closeEmpProfile() {
                const panel = document.getElementById('emp-profile-panel');
                if (panel) panel.classList.add('hidden');
            }

            function quickScheduleEmp(empId) {
                switchTab('shifts-schedule');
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
                    const res = await fetch('/api/shifts', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ employeeId, date, startTime, endTime })
                    });

                    const data = await res.json();
                    if (!res.ok) {
                        const msg = data.message || (data.errors ? Object.values(data.errors).flat().join(' ') : null) || data.error || 'Có lỗi xảy ra!';
                        showToast(msg, 'error');
                        return;
                    }

                    showToast("Đã lập lịch phân ca làm việc mới cho nhân viên!", "success");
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
            async function fetchTimekeepingHistory() {
                try {
                    const res = await fetch('/api/timekeeping/history');
                    timekeepingLogs = await res.json();

                    renderTimekeepingLogs();
                    renderDashboardAttendance();
                    renderActiveShiftsBar();
                    updateEmpStatusIndicator();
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
                        hourBadge = `<span class="px-2 py-0.5 bg-violet-500/10 border border-violet-500/20 text-violet-300 rounded font-mono font-bold text-[10px]">${log.actualHours} h</span>`;
                        statusBadge = `<span class="px-2 py-0.5 bg-slate-700/60 text-slate-400 rounded text-[10px] font-medium"><i class="fa-solid fa-check text-emerald-400 text-[8px] mr-1"></i>Đã xong ca</span>`;
                    } else {
                        hourBadge = `<span class="text-slate-500 font-mono text-[11px]">-</span>`;
                        statusBadge = `<span class="px-2 py-0.5 bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 rounded text-[10px] font-semibold animate-pulse"><i class="fa-solid fa-spinner animate-spin text-[8px] mr-1"></i>Đang trực</span>`;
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
                    <td class="py-3 px-3 text-slate-400 max-w-[160px] truncate" title="${log.notes || ''}">${log.notes || '-'}</td>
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
                    <td class="py-3 font-mono font-bold text-slate-200">${log.checkOutTime ? log.actualHours + ' h' : '-'}</td>
                    <td class="py-3 text-right">${statusBadge}</td>
                `;
                    tbody.appendChild(tr);
                });
            }

            function renderActiveShiftsBar() {
                const bar = document.getElementById('active-shifts-bar');
                const badge = document.getElementById('active-count-badge');
                if (!bar) return;

                const activeList = timekeepingLogs.filter(log => !log.checkOutTime);
                badge.textContent = activeList.length + ' người';

                if (activeList.length === 0) {
                    bar.innerHTML = '<p class="text-slate-500 text-xs italic">Chưa có nhân viên nào vào ca hiện tại.</p>';
                    return;
                }

                bar.innerHTML = '';
                activeList.forEach(log => {
                    const checkinTime = new Date(log.checkInTime).toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' });
                    bar.innerHTML += `
                    <div class="flex items-center gap-2 px-3 py-1.5 bg-emerald-500/10 border border-emerald-500/20 rounded-full">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span class="text-emerald-300 text-[11px] font-semibold">${log.employeeName}</span>
                        <span class="text-slate-500 text-[10px]">từ ${checkinTime}</span>
                    </div>`;
                });
            }

            function updateEmpStatusIndicator() {
                const empId = document.getElementById('terminal-emp-select').value;
                const indicator = document.getElementById('emp-status-indicator');
                if (!indicator) return;
                if (!empId) { indicator.classList.add('hidden'); return; }

                const isActive = timekeepingLogs.some(log => log.employeeId == empId && !log.checkOutTime);
                indicator.classList.remove('hidden', 'bg-emerald-500/10', 'text-emerald-400', 'border-emerald-500/20', 'bg-amber-500/10', 'text-amber-400', 'border-amber-500/20', 'border');
                if (isActive) {
                    indicator.className = 'px-3 py-2 rounded-lg text-xs font-semibold flex items-center gap-2 bg-emerald-500/10 border border-emerald-500/20 text-emerald-400';
                    indicator.innerHTML = '<i class="fa-solid fa-circle-dot animate-pulse"></i> Nhân viên đang trong ca &mdash; nhấn <strong>RA CA</strong> khi kết thúc';
                } else {
                    indicator.className = 'px-3 py-2 rounded-lg text-xs font-semibold flex items-center gap-2 bg-slate-800 text-slate-400';
                    indicator.innerHTML = '<i class="fa-solid fa-circle-minus"></i> Nhân viên chưa vào ca &mdash; nhấn <strong>VÀO CA</strong> để bắt đầu';
                }
            }

            // Attendance Execution API Handlers
            async function handleAttendance(employeeId, action, notes) {
                if (!employeeId) {
                    showToast("Bạn phải chọn một nhân viên để ghi nhận điểm danh!", "error");
                    return;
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

                    // Clear notes field if present
                    const quickNotes = document.getElementById('quick-att-notes');
                    const termNotes = document.getElementById('terminal-notes');
                    if (quickNotes) quickNotes.value = '';
                    if (termNotes) termNotes.value = '';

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

                        tr.innerHTML = `
                        <td class="p-4 font-mono text-slate-400 font-semibold">${p.employeeId}</td>
                        <td class="p-4 font-semibold text-white text-[12px]">${p.name}</td>
                        <td class="p-4 text-slate-400">${p.role}</td>
                        <td class="p-4 font-mono text-slate-300">${p.hourlyWage.toLocaleString('vi-VN')} đ</td>
                        <td class="p-4 font-mono text-slate-300 font-semibold">${p.shiftsCount} ca</td>
                        <td class="p-4 font-mono text-violet-300 font-bold">${p.totalHours} giờ</td>
                        <td class="p-4 text-right font-mono font-bold text-amber-400 text-[13px]">${p.totalWage.toLocaleString('vi-VN')} đ</td>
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
                } catch (err) { console.error(err); }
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

                        let statusColor = '';
                        let bgColor = '';
                        let icon = '';
                        if (isFull) {
                            statusColor = 'text-rose-500';
                            bgColor = 'bg-rose-500/10 hover:bg-rose-500/20';
                            icon = '<i class="fa-solid fa-xmark text-rose-500 text-xl"></i>';
                        } else if (remaining <= 2) {
                            statusColor = 'text-amber-500';
                            bgColor = 'bg-amber-500/10 hover:bg-amber-500/20';
                            icon = '<i class="fa-solid fa-circle-plus text-amber-500 text-xl group-hover:scale-110 transition-transform"></i>';
                        } else {
                            statusColor = 'text-emerald-500';
                            bgColor = 'bg-emerald-500/10 hover:bg-emerald-500/20';
                            icon = '<i class="fa-solid fa-circle-plus text-emerald-500 text-xl group-hover:scale-110 transition-transform"></i>';
                        }

                        let cursorClass = isFull ? 'cursor-not-allowed' : 'cursor-pointer';
                        let clickHandler = isFull ? '' : `onclick="registerForShift('${d.dateStr}', '${shift.start}', '${shift.end}')"`;

                        row += `<td class="border-r border-b border-slate-800 p-0 h-[80px] align-middle ${cursorClass} group" ${clickHandler} title="${isFull ? 'Đã đầy' : 'Bấm để đăng ký'}">
                        <div class="w-full h-full flex flex-col items-center justify-center ${bgColor} transition border border-transparent hover:border-slate-700">
                            ${icon}
                            <div class="text-[11px] ${statusColor} mt-1.5 font-semibold">${isFull ? 'Đã đầy' : `Còn ${remaining} slot`}</div>
                        </div>
                    </td>`;
                    });
                    row += '</tr>';
                    tbody.innerHTML += row;
                });
            }

            function registerForShift(dateStr, startTime, endTime) {
                document.getElementById('reg-shift-date').value = dateStr;
                document.getElementById('reg-shift-start').value = startTime;
                document.getElementById('reg-shift-end').value = endTime;

                let defaultId = '';
                if (CURRENT_USER && employees.length > 0) {
                    let emp = employees.find(e => e.phone === CURRENT_USER.phone || e.name === CURRENT_USER.name);
                    if (emp) defaultId = emp.id;
                }

                const empSelect = document.getElementById('reg-shift-emp-field');
                if (empSelect) empSelect.value = defaultId;

                document.getElementById('register-shift-modal').classList.remove('hidden');
            }

            function closeRegisterShiftModal() {
                document.getElementById('register-shift-modal').classList.add('hidden');
            }

            async function submitRegisterShift(event) {
                event.preventDefault();
                const empId = document.getElementById('reg-shift-emp-field').value;
                const dateStr = document.getElementById('reg-shift-date').value;
                const startTime = document.getElementById('reg-shift-start').value;
                const endTime = document.getElementById('reg-shift-end').value;

                if (!empId) return;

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

            function renderRegistrations() {
                const list = document.getElementById('registrations-list');
                const title = document.getElementById('registrations-title');
                if (!list) return;

                if (title) title.innerText = `Yêu cầu chờ duyệt (${registrationsList.length})`;
                list.innerHTML = '';

                if (registrationsList.length === 0) {
                    list.innerHTML = '<div class="text-center text-slate-500 py-6 text-sm col-span-full">Không có yêu cầu chờ duyệt.</div>';
                    return;
                }
                registrationsList.forEach(r => {
                    const formattedDate = new Date(r.date).toLocaleDateString('vi-VN', { weekday: 'short', month: 'numeric', day: 'numeric' });
                    let hour = parseInt(r.startTime.split(':')[0]);
                    let shiftName = '';
                    let badgeColor = '';
                    if (hour < 12) {
                        shiftName = 'Ca Sáng';
                        badgeColor = 'bg-blue-500/20 text-blue-300 border-blue-500/50';
                    } else if (hour < 18) {
                        shiftName = 'Ca Chiều';
                        badgeColor = 'bg-amber-500/20 text-amber-300 border-amber-500/50';
                    } else {
                        shiftName = 'Ca Tối';
                        badgeColor = 'bg-purple-500/20 text-purple-300 border-purple-500/50';
                    }

                    const empName = r.employee ? r.employee.name : r.employee_id;

                    list.innerHTML += `
                    <div class="bg-slate-900/60 border border-slate-700/50 rounded-xl overflow-hidden flex flex-col shadow-lg transition-transform hover:-translate-y-1 hover:border-slate-600/80">
                        <div class="px-4 py-3 border-b border-slate-700/50 flex justify-between items-center bg-slate-800/30">
                            <span class="text-xs font-semibold px-2.5 py-1 rounded-md border ${badgeColor}">${shiftName}</span>
                            <span class="text-[10px] text-slate-400 font-mono">${r.startTime.substring(0, 5)} - ${r.endTime.substring(0, 5)}</span>
                        </div>
                        <div class="p-4 flex-1 flex flex-col gap-3">
                            <div class="flex items-center gap-3">
                                <img src="https://ui-avatars.com/api/?name=${encodeURIComponent(empName)}&background=334155&color=94a3b8" class="w-10 h-10 rounded-full border border-slate-600 shadow-sm" alt="Avatar">
                                <div>
                                    <h4 class="font-bold text-slate-200 text-sm">${empName}</h4>
                                    <p class="text-xs text-slate-400 mt-0.5"><i class="fa-regular fa-calendar mr-1"></i> ${formattedDate}</p>
                                </div>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 border-t border-slate-700/50 divide-x divide-slate-700/50">
                            <button onclick="approveRegistration(${r.id})" class="py-3 bg-slate-800/20 hover:bg-emerald-500/10 text-slate-300 hover:text-emerald-400 text-xs font-semibold transition group">
                                <i class="fa-solid fa-check mr-1.5 group-hover:scale-110 transition-transform"></i> Duyệt
                            </button>
                            <button onclick="rejectRegistration(${r.id})" class="py-3 bg-slate-800/20 hover:bg-rose-500/10 text-slate-300 hover:text-rose-400 text-xs font-semibold transition group">
                                <i class="fa-solid fa-xmark mr-1.5 group-hover:scale-110 transition-transform"></i> Từ chối
                            </button>
                        </div>
                    </div>
                `;
                });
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

            // Drag and Drop Grid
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

                let headHtml = '<th class="py-4 px-4 w-56 border-r border-b border-slate-700 text-left text-slate-300 font-medium tracking-wide">Nhân viên</th>';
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
                employees.forEach(emp => {
                    let row = `<tr>
                            <td class="py-4 px-4 border-r border-b border-slate-700 bg-slate-900/40 text-left align-top">
                                <div class="flex items-center gap-3">
                                    <img src="https://ui-avatars.com/api/?name=${encodeURIComponent(emp.name)}&background=334155&color=94a3b8" class="w-8 h-8 rounded-full border border-slate-600 shadow-sm" alt="Avatar">
                                    <div class="flex flex-col">
                                        <span class="text-slate-200 font-semibold text-sm">${emp.name}</span>
                                        <span class="text-[10px] text-slate-500 font-mono mt-0.5">ID: ${emp.id}</span>
                                    </div>
                                </div>
                            </td>`;
                    dates.forEach(d => {
                        let empShifts = shifts.filter(s => s.employeeId == emp.id && s.date == d);
                        let cellContent = '';
                        empShifts.forEach(s => {
                            let hour = parseInt(s.startTime.split(':')[0]);
                            let shiftClasses = '';
                            let shiftLabel = '';
                            if (hour < 12) {
                                shiftClasses = 'bg-blue-500/20 text-blue-300 border-l-4 border-blue-500 hover:bg-blue-500/30';
                                shiftLabel = 'Ca Sáng';
                            } else if (hour < 18) {
                                shiftClasses = 'bg-amber-500/20 text-amber-300 border-l-4 border-amber-500 hover:bg-amber-500/30';
                                shiftLabel = 'Ca Chiều';
                            } else {
                                shiftClasses = 'bg-purple-500/20 text-purple-300 border-l-4 border-purple-500 hover:bg-purple-500/30';
                                shiftLabel = 'Ca Tối';
                            }

                            cellContent += `
                            <div draggable="true" ondragstart="dragStart(event, '${s.id}')" 
                                class="${shiftClasses} rounded-r-md p-3 mb-2 cursor-grab shadow-sm transition flex flex-col gap-1 w-full text-left overflow-hidden">
                                <span class="font-bold text-[13px] tracking-tight whitespace-nowrap">${s.startTime.substring(0, 5)} - ${s.endTime.substring(0, 5)}</span>
                                <span class="text-[10px] opacity-75 font-normal flex items-center gap-1"><i class="fa-solid fa-clock text-[9px]"></i> ${shiftLabel}</span>
                            </div>
                        `;
                        });

                        row += `<td class="p-2 border-r border-b border-slate-700 h-[120px] align-top bg-slate-900/10 transition-colors hover:bg-slate-800/40" ondragover="allowDrop(event)" ondrop="dropShift(event, '${emp.id}', '${d}')">
                        ${cellContent || '<div class="text-slate-600/30 text-[11px] h-full min-h-[80px] w-full flex items-center justify-center font-medium italic select-none">Trống</div>'}
                    </td>`;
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

            async function dropShift(event, targetEmployeeId, targetDate) {
                event.preventDefault();
                const shiftId = event.dataTransfer.getData("shiftId");
                if (!shiftId) return;

                let empId = targetEmployeeId === 'null' ? null : targetEmployeeId;
                if (!empId) return; // Cannot drag to nowhere in this new logic

                try {
                    const res = await fetch(`/api/shifts/${shiftId}/drag-drop`, {
                        method: 'PUT',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ employeeId: empId, date: targetDate })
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