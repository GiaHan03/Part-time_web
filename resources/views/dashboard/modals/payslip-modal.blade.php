<!-- ----------------- PAYSLIP MODAL ----------------- -->
    <div id="modal-payslip"
        class="fixed inset-0 z-[100] hidden items-center justify-center bg-black/70 backdrop-blur-sm transition-opacity">
        <div
            class="bg-white border border-slate-300 rounded-xl w-full max-w-sm mx-4 shadow-2xl overflow-hidden transform scale-95 transition-transform text-slate-800 font-mono text-sm relative">
            <button type="button" onclick="closePayslipModal()"
                class="absolute top-3 right-3 text-slate-400 hover:text-slate-700 transition w-8 h-8 rounded-full flex items-center justify-center">
                <i class="fa-solid fa-xmark"></i>
            </button>
            <div class="p-6">
                <div class="text-center font-bold text-xl mb-4 border-b-2 border-dashed border-slate-300 pb-4">PHIẾU LƯƠNG</div>
                <div id="payslip-content" class="space-y-2">
                    <!-- Payslip content injected via JS -->
                </div>
                <div class="mt-6 text-center text-[10px] text-slate-500 italic">Chứng từ thanh toán lương Part-time</div>
            </div>
            <div class="bg-slate-100 p-4 border-t border-slate-200 flex justify-center">
                <button onclick="window.print()" class="px-4 py-2 bg-slate-800 text-white rounded text-xs font-sans hover:bg-slate-700 transition"><i class="fa-solid fa-print"></i> In phiếu lương</button>
            </div>
        </div>
    </div>
