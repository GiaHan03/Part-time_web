<!-- ----------------- SALARY ADVANCE MODAL ----------------- -->
<div id="modal-salary-advance" class="fixed inset-0 z-[100] hidden items-center justify-center bg-black/40 backdrop-blur-sm transition-opacity">
    <div class="bg-white border border-orange-100 rounded-2xl w-full max-w-5xl mx-4 shadow-2xl shadow-orange-200/40 overflow-hidden transform scale-95 transition-transform flex flex-col max-h-[90vh]">
        <!-- Header -->
        <div class="px-6 py-4 border-b border-orange-100 flex justify-between items-center bg-gradient-to-r from-orange-50 to-amber-50">
            <h3 class="text-lg font-bold text-orange-700 tracking-tight">
                <i class="fa-solid fa-hand-holding-dollar text-orange-500 mr-2"></i> Quản lý Ứng lương
            </h3>
            <button type="button" onclick="closeAdvanceModal()" class="text-orange-400 hover:text-orange-600 transition bg-orange-100 hover:bg-orange-200 w-8 h-8 rounded-full flex items-center justify-center">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- Body -->
        <div class="p-6 flex-1 overflow-y-auto custom-scrollbar space-y-6 bg-orange-50/30">

            <!-- Salary Info Panel (hiện khi chọn NV) -->
            <div id="adv-salary-info" class="hidden bg-amber-50 border border-amber-200 rounded-xl px-4 py-3 flex flex-wrap gap-4 items-center text-xs">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-coins text-amber-500"></i>
                    <span class="text-gray-500">Đã làm được:</span>
                    <span id="adv-info-earned" class="font-bold text-amber-600">--</span>
                </div>
                <div class="w-px h-4 bg-amber-200"></div>
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-up-right-and-down-left-from-center text-orange-400"></i>
                    <span class="text-gray-500">Có thể ứng tối đa (50%):</span>
                    <span id="adv-info-max" class="font-bold text-orange-600">--</span>
                </div>
                <div class="w-px h-4 bg-amber-200"></div>
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-list-check text-rose-400"></i>
                    <span class="text-gray-500">Đã ứng tháng này:</span>
                    <span id="adv-info-count" class="font-bold text-rose-600">-- / 2 lần</span>
                </div>
            </div>

            <!-- Add new advance form -->
            <div class="bg-white p-5 rounded-xl border border-orange-100 shadow-sm">
                <h4 class="text-sm font-semibold text-orange-600 mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-circle-plus text-orange-400"></i> Tạo yêu cầu ứng lương mới
                </h4>
                <form id="form-salary-advance" onsubmit="createSalaryAdvance(event)" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                    <div>
                        <label class="block text-[10px] font-semibold text-orange-500 mb-1.5 uppercase tracking-wider">Nhân viên <span class="text-rose-500">*</span></label>
                        <select id="adv-employee-id" required onchange="onAdvEmployeeChange()"
                            class="w-full bg-orange-50 border border-orange-200 rounded-lg px-3 py-2 text-xs text-gray-700 outline-none focus:border-orange-400 focus:ring-2 focus:ring-orange-100 appearance-none custom-select-arrow transition">
                            <option value="">-- Chọn nhân viên --</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-semibold text-orange-500 mb-1.5 uppercase tracking-wider">Số tiền (VNĐ) <span class="text-rose-500">*</span></label>
                        <input type="number" id="adv-amount" required min="10000" step="10000"
                            class="w-full bg-orange-50 border border-orange-200 rounded-lg px-3 py-2 text-xs text-gray-700 outline-none focus:border-orange-400 focus:ring-2 focus:ring-orange-100 placeholder:text-orange-300 transition"
                            placeholder="VD: 500000">
                    </div>
                    <div>
                        <label class="block text-[10px] font-semibold text-orange-500 mb-1.5 uppercase tracking-wider">Ngày ứng <span class="text-rose-500">*</span></label>
                        <input type="date" id="adv-date" required
                            class="w-full bg-orange-50 border border-orange-200 rounded-lg px-3 py-2 text-xs text-gray-700 outline-none focus:border-orange-400 focus:ring-2 focus:ring-orange-100 transition">
                    </div>
                    <div>
                        <label class="block text-[10px] font-semibold text-orange-500 mb-1.5 uppercase tracking-wider">Lý do / Ghi chú</label>
                        <input type="text" id="adv-reason"
                            class="w-full bg-orange-50 border border-orange-200 rounded-lg px-3 py-2 text-xs text-gray-700 outline-none focus:border-orange-400 focus:ring-2 focus:ring-orange-100 placeholder:text-orange-300 transition"
                            placeholder="VD: Ứng lương tháng...">
                    </div>
                    <div class="md:col-span-4 flex justify-end">
                        <button type="submit" class="px-5 py-2 text-xs font-semibold text-white bg-orange-500 hover:bg-orange-600 rounded-lg shadow-md shadow-orange-300/40 transition flex items-center gap-2">
                            <i class="fa-solid fa-plus"></i> Tạo yêu cầu
                        </button>
                    </div>
                </form>
            </div>

            <!-- List of advances -->
            <div>
                <h4 class="text-sm font-semibold text-orange-700 mb-3 flex items-center justify-between">
                    <span class="flex items-center gap-2">
                        <i class="fa-solid fa-clock-rotate-left text-orange-400"></i>
                        Lịch sử ứng lương trong tháng
                    </span>
                    <button onclick="fetchAdvances()" class="text-[10px] bg-orange-100 px-3 py-1 rounded-lg text-orange-500 hover:bg-orange-200 hover:text-orange-700 transition flex items-center gap-1">
                        <i class="fa-solid fa-rotate-right"></i> Làm mới
                    </button>
                </h4>
                <div class="overflow-x-auto custom-scrollbar border border-orange-100 rounded-xl shadow-sm">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-orange-50 border-b border-orange-100 text-orange-500 font-semibold uppercase tracking-wider text-[9px]">
                                <th class="p-3">Ngày</th>
                                <th class="p-3">Nhân viên</th>
                                <th class="p-3">Số tiền</th>
                                <th class="p-3">Lý do</th>
                                <th class="p-3 text-center">Trạng thái</th>
                                <th class="p-3">Ghi chú quản lý</th>
                                <th class="p-3 text-center">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody id="advances-tbody" class="divide-y divide-orange-50 bg-white">
                            <tr>
                                <td colspan="7" class="p-6 text-center text-orange-300">Đang tải dữ liệu...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal nhập ghi chú phê duyệt -->
<div id="modal-approve-note" class="fixed inset-0 z-[200] hidden items-center justify-center bg-black/50 backdrop-blur-sm">
    <div class="bg-white rounded-2xl w-full max-w-md mx-4 shadow-2xl p-6 space-y-4">
        <h4 id="approve-note-title" class="text-base font-bold text-gray-700"></h4>
        <p class="text-xs text-gray-500">Nhập ghi chú / lý do (không bắt buộc):</p>
        <textarea id="approve-note-input" rows="3"
            class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm text-gray-700 outline-none focus:border-orange-400 focus:ring-2 focus:ring-orange-100 resize-none"
            placeholder="VD: Đã kiểm tra, hợp lệ..."></textarea>
        <div class="flex justify-end gap-3 pt-1">
            <button onclick="cancelApproveNote()" class="px-4 py-2 text-xs font-semibold text-gray-500 bg-gray-100 hover:bg-gray-200 rounded-lg transition">Hủy</button>
            <button id="approve-note-confirm-btn" onclick="confirmApproveNote()" class="px-4 py-2 text-xs font-semibold text-white rounded-lg transition"></button>
        </div>
    </div>
</div>
