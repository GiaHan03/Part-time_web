<!-- ----------------- PAYROLL ADJUSTMENT MODAL ----------------- -->
    <div id="modal-payroll-adjustment"
        class="fixed inset-0 z-[100] hidden items-center justify-center bg-black/50 backdrop-blur-sm transition-opacity">
        <div
            class="bg-slate-900 border border-slate-800 rounded-2xl w-full max-w-md mx-4 shadow-2xl overflow-hidden transform scale-95 transition-transform">
            <div class="px-6 py-4 border-b border-slate-800 flex justify-between items-center bg-slate-900/50">
                <h3 class="text-lg font-bold text-white tracking-tight">Sửa phụ cấp & thưởng/phạt</h3>
                <button type="button" onclick="closePayrollAdjustmentModal()"
                    class="text-slate-400 hover:text-white transition bg-slate-800/50 hover:bg-slate-700/50 w-8 h-8 rounded-full flex items-center justify-center">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <form id="form-payroll-adjustment" onsubmit="savePayrollAdjustment(event)" class="p-6 space-y-5">
                <input type="hidden" id="adj-emp-id">
                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Phụ cấp (VNĐ)</label>
                        <input type="number" id="adj-allowance"
                            class="w-full bg-slate-950 border border-slate-800 rounded-lg px-4 py-2.5 text-sm text-slate-200 outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition placeholder:text-slate-600"
                            placeholder="VD: 300000">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider text-emerald-400">Thưởng (VNĐ)</label>
                        <input type="number" id="adj-bonus"
                            class="w-full bg-slate-950 border border-slate-800 rounded-lg px-4 py-2.5 text-sm text-slate-200 outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition placeholder:text-slate-600"
                            placeholder="VD: 200000">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider text-rose-400">Phạt (VNĐ)</label>
                        <input type="number" id="adj-penalty"
                            class="w-full bg-slate-950 border border-slate-800 rounded-lg px-4 py-2.5 text-sm text-slate-200 outline-none focus:border-rose-500 focus:ring-1 focus:ring-rose-500 transition placeholder:text-slate-600"
                            placeholder="VD: 0">
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-3">
                    <button type="button" onclick="closePayrollAdjustmentModal()"
                        class="px-5 py-2.5 text-sm font-medium text-slate-300 hover:text-white bg-slate-800 hover:bg-slate-700 rounded-lg transition">Hủy</button>
                    <button type="submit"
                        class="px-5 py-2.5 text-sm font-semibold text-white bg-brand-600 hover:bg-brand-500 rounded-lg shadow-lg shadow-brand-500/20 transition">
                        Lưu thông tin
                    </button>
                </div>
            </form>
        </div>
    </div>
