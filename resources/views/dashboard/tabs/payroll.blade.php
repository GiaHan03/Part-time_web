<!-- ----------------- 5. PAYROLL VIEW ----------------- -->
            <section id="view-payroll" class="tab-view hidden space-y-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-2xl font-bold tracking-tight text-white">Bảng tính lương tháng</h2>
                        <p class="text-slate-400 text-sm">Tính toán và tổng hợp lương thực nhận cho nhân viên dựa trên
                            tổng số giờ làm tích lũy.</p>
                    </div>
                </div>

                <div class="glass-panel p-5 rounded-2xl space-y-5">
                    <div
                        class="flex flex-col sm:flex-row gap-4 items-end bg-slate-900/40 p-4 rounded-xl border border-slate-800/50">
                        <div class="space-y-1.5">
                            <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Chọn
                                năm</label>
                            <select id="payroll-year" onchange="calculatePayroll()"
                                class="bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-xs text-slate-200 outline-none focus:border-brand-500">
                                <option value="2026" selected>2026</option>
                                <option value="2027">2027</option>
                            </select>
                        </div>
                        <div class="space-y-1.5">
                            <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Chọn
                                tháng</label>
                            <select id="payroll-month" onchange="calculatePayroll()"
                                class="bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-xs text-slate-200 outline-none focus:border-brand-500">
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
                        <button onclick="openAdvanceModal()"
                            class="px-5 py-2 bg-rose-600/20 hover:bg-rose-600/40 border border-rose-500/30 rounded-lg text-xs font-semibold text-rose-400 transition flex items-center gap-2">
                            <i class="fa-solid fa-hand-holding-dollar"></i> Quản lý Ứng lương
                        </button>
                    </div>

                    <div class="overflow-x-auto custom-scrollbar">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr
                                    class="bg-slate-900/30 border-b border-slate-800 text-slate-400 font-semibold uppercase tracking-wider text-[10px]">
                                    <th class="p-4">Nhân viên</th>
                                    <th class="p-4">Lương theo giờ</th>
                                    <th class="p-4">Tổng giờ</th>
                                    <th class="p-4 text-emerald-400">Thưởng</th>
                                    <th class="p-4 text-rose-400">Phạt</th>
                                    <th class="p-4 text-rose-400">Đã ứng</th>
                                    <th class="p-4 text-right text-amber-400">Tổng thực nhận</th>
                                    <th class="p-4 text-center">Trạng thái</th>
                                    <th class="p-4 text-center">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody id="payroll-tbody" class="divide-y divide-slate-800/50">
                                <tr>
                                    <td colspan="9" class="p-8 text-center text-slate-500">Chọn cấu hình lọc tháng ở
                                        trên để bắt đầu tính lương.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="flex justify-end gap-3 pt-3 border-t border-slate-800/40">
                        <button onclick="simulateExportCSV()"
                            class="px-4 py-2 bg-slate-900 hover:bg-slate-850 border border-slate-800 rounded-lg text-xs font-semibold text-slate-300 transition flex items-center gap-2">
                            <i class="fa-solid fa-file-csv text-emerald-500"></i> Xuất Báo Cáo Excel
                        </button>
                    </div>
                </div>
            </section>
