<!-- ----------------- 9. SETTINGS VIEW ----------------- -->
            <section id="view-settings" class="tab-view hidden space-y-6">
                <div>
                    <h2 class="text-2xl font-bold tracking-tight text-white">Cài đặt hệ thống</h2>
                    <p class="text-slate-400 text-sm">Cấu hình chung và tùy chọn dự án cho toàn bộ hệ thống.</p>
                </div>
                
                @if(auth()->user()->can('manage_settings'))
                <div class="glass-panel p-8 rounded-2xl">
                    <form id="settings-form" onsubmit="saveSettings(event)" class="space-y-6 max-w-3xl mx-auto">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Mức lương mặc định -->
                            <div class="space-y-2">
                                <label class="text-sm font-semibold text-slate-300">Mức lương mặc định (VNĐ/giờ)</label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <i class="fa-solid fa-money-bill text-slate-500"></i>
                                    </div>
                                    <input type="number" id="setting-default-salary" class="w-full bg-slate-900/50 border border-slate-700/50 rounded-xl pl-10 pr-4 py-3 text-sm text-slate-200 focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition" required>
                                </div>
                                <p class="text-[11px] text-slate-500">Áp dụng cho nhân viên mới.</p>
                            </div>

                            <!-- Số phút đi muộn -->
                            <div class="space-y-2">
                                <label class="text-sm font-semibold text-slate-300">Số phút đi muộn tối đa cho phép</label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <i class="fa-solid fa-clock text-slate-500"></i>
                                    </div>
                                    <input type="number" id="setting-allowed-late-minutes" class="w-full bg-slate-900/50 border border-slate-700/50 rounded-xl pl-10 pr-4 py-3 text-sm text-slate-200 focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition" required>
                                </div>
                                <p class="text-[11px] text-slate-500">Số phút trễ giới hạn trước khi bị tính vi phạm.</p>
                            </div>

                            <!-- Giờ bắt đầu ca mặc định -->
                            <div class="space-y-2">
                                <label class="text-sm font-semibold text-slate-300">Giờ bắt đầu ca mặc định</label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <i class="fa-solid fa-hourglass-start text-slate-500"></i>
                                    </div>
                                    <input type="time" id="setting-shift-start" class="w-full bg-slate-900/50 border border-slate-700/50 rounded-xl pl-10 pr-4 py-3 text-sm text-slate-200 focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition" required>
                                </div>
                            </div>

                            <!-- Giờ kết thúc ca mặc định -->
                            <div class="space-y-2">
                                <label class="text-sm font-semibold text-slate-300">Giờ kết thúc ca mặc định</label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <i class="fa-solid fa-hourglass-end text-slate-500"></i>
                                    </div>
                                    <input type="time" id="setting-shift-end" class="w-full bg-slate-900/50 border border-slate-700/50 rounded-xl pl-10 pr-4 py-3 text-sm text-slate-200 focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition" required>
                                </div>
                            </div>

                            <!-- Màu sắc chủ đạo (Theme color) -->
                            <div class="space-y-2 md:col-span-2">
                                <label class="text-sm font-semibold text-slate-300">Màu sắc giao diện chủ đạo</label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <i class="fa-solid fa-palette text-slate-500"></i>
                                    </div>
                                    <select id="setting-theme-color" class="w-full bg-slate-900/50 border border-slate-700/50 rounded-xl pl-10 pr-4 py-3 text-sm text-slate-200 focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition appearance-none">
                                        <option value="brand-600">Xanh lam đậm (Mặc định)</option>
                                        <option value="emerald-600">Xanh lá (Emerald)</option>
                                        <option value="rose-600">Hồng đỏ (Rose)</option>
                                        <option value="amber-600">Vàng cam (Amber)</option>
                                        <option value="purple-600">Tím (Purple)</option>
                                    </select>
                                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-slate-500">
                                        <i class="fa-solid fa-chevron-down text-xs"></i>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="pt-6 border-t border-slate-800 flex justify-end">
                            <button type="submit" class="px-6 py-2.5 bg-gradient-to-r from-brand-600 to-brand-500 hover:from-brand-500 hover:to-brand-400 text-white rounded-xl text-sm font-semibold shadow-lg shadow-brand-500/25 flex items-center gap-2 transition-all">
                                <i class="fa-solid fa-floppy-disk"></i> Lưu Cài Đặt
                            </button>
                        </div>
                    </form>
                </div>
                @else
                <div class="glass-panel p-8 rounded-2xl flex flex-col items-center justify-center text-center">
                    <div class="w-16 h-16 bg-slate-900/60 rounded-full flex items-center justify-center mb-4 border border-slate-800">
                        <i class="fa-solid fa-lock text-2xl text-slate-400"></i>
                    </div>
                    <h3 class="text-lg font-bold text-slate-200 mb-2">Không có quyền truy cập</h3>
                    <p class="text-slate-400 text-sm max-w-md">Bạn cần quyền quản trị viên (manage_settings) để có thể xem và chỉnh sửa cài đặt hệ thống.</p>
                </div>
                @endif
            </section>
