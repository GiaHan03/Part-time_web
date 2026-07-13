<!-- ----------------- REGISTER SHIFT MODAL ----------------- -->
    <div id="register-shift-modal"
        class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
        <div
            class="bg-slate-900 border border-slate-800 rounded-2xl w-full max-w-sm overflow-hidden shadow-2xl flex flex-col">
            <div class="px-5 py-4 border-b border-slate-800 flex items-center justify-between">
                <h4 class="font-bold text-white text-base">Xác nhận đăng ký ca</h4>
                <button onclick="closeRegisterShiftModal()"
                    class="w-6 h-6 rounded-md hover:bg-slate-800 flex items-center justify-center text-slate-400 hover:text-white transition">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            </div>

            <form onsubmit="submitRegisterShift(event)" class="p-5 space-y-4 flex-1">
                <input type="hidden" id="reg-shift-date">
                <input type="hidden" id="reg-shift-start">
                <input type="hidden" id="reg-shift-end">

                <div>
                    <label class="block text-xs font-semibold text-slate-400 mb-1.5">Nhân viên <span
                            class="text-rose-500">*</span></label>
                    <select id="reg-shift-emp-field" required
                        class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2.5 text-xs focus:border-brand-500 outline-none text-slate-200">
                        <option value="">-- Chọn nhân viên --</option>
                    </select>
                </div>

                <div class="flex justify-end gap-3 pt-3 border-t border-slate-850 mt-6">
                    <button type="button" onclick="closeRegisterShiftModal()"
                        class="px-4 py-2 bg-slate-800 hover:bg-slate-750 text-slate-300 font-semibold rounded-lg text-xs transition">Hủy</button>
                    <button type="submit"
                        class="px-4 py-2 bg-brand-600 hover:bg-brand-500 text-white font-semibold rounded-lg text-xs transition">Xác
                        nhận đăng ký</button>
                </div>
            </form>
        </div>
    </div>
