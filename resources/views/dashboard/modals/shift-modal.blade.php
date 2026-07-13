<!-- ----------------- ADD SHIFT MODAL ----------------- -->
    <div id="shift-modal"
        class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
        <div
            class="bg-slate-900 border border-slate-800 rounded-2xl w-full max-w-md overflow-hidden shadow-2xl flex flex-col">
            <div class="px-5 py-4 border-b border-slate-800 flex items-center justify-between">
                <h4 class="font-bold text-white text-base">Phân ca trực cho nhân viên</h4>
                <button onclick="closeShiftModal()"
                    class="w-6 h-6 rounded-md hover:bg-slate-800 flex items-center justify-center text-slate-400 hover:text-white transition">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            </div>

            <form onsubmit="handleShiftSubmit(event)" class="p-5 space-y-4 flex-1">
                <div>
                    <label class="block text-xs font-semibold text-slate-400 mb-1.5">Nhân viên được chọn <span
                            class="text-rose-500">*</span></label>
                    <select id="shift-emp-field" required
                        class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2.5 text-xs focus:border-brand-500 outline-none text-slate-200">
                        <option value="">-- Chọn nhân viên --</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-400 mb-1.5">Ngày trực ca <span
                            class="text-rose-500">*</span></label>
                    <input type="date" id="shift-date-field" required
                        class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2 text-xs focus:border-brand-500 outline-none text-slate-200">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-400 mb-1.5">Khung giờ ca làm <span
                            class="text-rose-500">*</span></label>
                    <select id="shift-preset-field" required onchange="document.getElementById('shift-start-field').value = this.value.split('-')[0]; document.getElementById('shift-end-field').value = this.value.split('-')[1];"
                        class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2 text-xs focus:border-brand-500 outline-none text-slate-200 appearance-none custom-select-arrow">
                        <option value="08:00-12:00">Ca Sáng (08:00 - 12:00)</option>
                        <option value="13:00-17:00">Ca Chiều (13:00 - 17:00)</option>
                        <option value="18:00-22:00">Ca Tối (18:00 - 22:00)</option>
                    </select>
                </div>
                <input type="hidden" id="shift-start-field" value="08:00">
                <input type="hidden" id="shift-end-field" value="12:00">

                <div class="flex justify-end gap-3 pt-3 border-t border-slate-850 mt-6">
                    <button type="button" onclick="closeShiftModal()"
                        class="px-4 py-2 bg-slate-800 hover:bg-slate-750 text-slate-300 font-semibold rounded-lg text-xs transition">Hủy</button>
                    <button type="submit"
                        class="px-4 py-2 bg-brand-600 hover:bg-brand-500 text-white font-semibold rounded-lg text-xs transition">Đặt
                        lịch ngay</button>
                </div>
            </form>
        </div>
    </div>
