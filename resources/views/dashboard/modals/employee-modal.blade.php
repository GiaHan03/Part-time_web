<!-- ----------------- ADD/EDIT EMPLOYEE MODAL ----------------- -->
    <div id="employee-modal"
        class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
        <div
            class="bg-slate-900 border border-slate-800 rounded-2xl w-full max-w-md max-h-[90vh] overflow-hidden shadow-2xl flex flex-col">
            <div class="px-5 py-4 border-b border-slate-800 flex items-center justify-between shrink-0">
                <h4 id="employee-modal-title" class="font-bold text-white text-base">Thêm nhân viên mới</h4>
                <button onclick="closeEmployeeModal()"
                    class="w-6 h-6 rounded-md hover:bg-slate-800 flex items-center justify-center text-slate-400 hover:text-white transition">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            </div>

            <form onsubmit="handleEmployeeSubmit(event)" class="p-5 space-y-4 flex-1 overflow-y-auto custom-scrollbar">
                <input type="hidden" id="emp-id-field">

                <div>
                    <label class="block text-xs font-semibold text-slate-400 mb-1.5">Họ và Tên <span
                            class="text-rose-500">*</span></label>
                    <input type="text" id="emp-name-field" required placeholder="VD: Nguyễn Văn An"
                        class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2 text-xs focus:border-brand-500 outline-none text-slate-200">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-400 mb-1.5">Số điện thoại</label>
                    <input type="text" id="emp-phone-field" placeholder="VD: 0912345678"
                        class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2 text-xs focus:border-brand-500 outline-none text-slate-200">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-400 mb-1.5">Vị trí trực / Phân vai <span class="text-rose-500">*</span></label>
                    <select id="emp-role-field" required
                         class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2.5 text-xs focus:border-brand-500 outline-none text-slate-200">
                         <option value="">-- Chọn vị trí --</option>
                         <option value="Thu ngân (Cashier)">Thu ngân (Cashier)</option>
                         <option value="Phục vụ (Waiter)">Phục vụ (Waiter)</option>
                         <option value="Nhân viên Bếp (Kitchen Staff)">Nhân viên Bếp (Kitchen Staff)</option>
                         <option value="Pha chế (Barista)">Pha chế (Barista)</option>
                         <option value="Bảo vệ (Security)">Bảo vệ (Security)</option>
                         <option value="Quản lý (Manager)">Quản lý (Manager)</option>
                    </select>
                </div>


                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-400 mb-1.5">Lương/giờ (VND) <span
                                class="text-rose-500">*</span></label>
                        <input type="number" id="emp-wage-field" required placeholder="VD: 25000" min="1000"
                            class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2 text-xs focus:border-brand-500 outline-none text-slate-200">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-400 mb-1.5">Trạng thái làm việc</label>
                        <select id="emp-status-field"
                            class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2.5 text-xs focus:border-brand-500 outline-none text-slate-200">
                            <option value="active">Đang làm việc</option>
                            <option value="leave">Nghỉ phép</option>
                            <option value="inactive">Đã nghỉ</option>
                        </select>
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-3 border-t border-slate-850 mt-6">
                    <button type="button" onclick="closeEmployeeModal()"
                        class="px-4 py-2 bg-slate-800 hover:bg-slate-750 text-slate-300 font-semibold rounded-lg text-xs transition">Hủy
                        bỏ</button>
                    <button type="submit"
                        class="px-4 py-2 bg-brand-600 hover:bg-brand-500 text-white font-semibold rounded-lg text-xs transition">Lưu
                        cấu hình</button>
                </div>
            </form>
        </div>
    </div>
