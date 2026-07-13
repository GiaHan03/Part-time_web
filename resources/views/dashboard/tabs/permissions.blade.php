<!-- ----------------- 7. PERMISSIONS VIEW ----------------- -->
            <section id="view-permissions" class="tab-view hidden space-y-6">
                <div>
                    <h2 class="text-2xl font-bold tracking-tight text-white">Quản lý phân quyền</h2>
                    <p class="text-slate-400 text-sm">Kiểm soát truy cập và phân vai trò hệ thống. (Tính năng đang phát
                        triển)</p>
                </div>
                <div class="glass-panel p-8 rounded-2xl flex flex-col items-center justify-center text-center">
                    <div
                        class="w-20 h-20 bg-brand-500/20 rounded-full flex items-center justify-center mb-4 border border-brand-500/40">
                        <i class="fa-solid fa-user-shield text-3xl text-brand-400"></i>
                    </div>
                    <h3 class="text-xl font-bold text-slate-200 mb-2">Vai trò hiện tại của bạn</h3>
                    <div
                        class="inline-flex items-center gap-2 px-4 py-2 bg-slate-900/60 border border-brand-500/30 rounded-xl mb-4 shadow-lg shadow-brand-500/10">
                        <span
                            class="w-2 h-2 rounded-full {{ auth()->user()->roles->first()?->name === 'admin' ? 'bg-rose-500' : (auth()->user()->roles->first()?->name === 'manager' ? 'bg-amber-500' : 'bg-emerald-500') }} animate-pulse"></span>
                        <span class="text-sm font-semibold text-white tracking-wide uppercase">
                            @php
                                $roleName = auth()->user()->roles->first()?->name;
                                if ($roleName === 'admin')
                                    echo 'Quản trị viên hệ thống (Admin)';
                                elseif ($roleName === 'manager')
                                    echo 'Quản lý (Manager)';
                                elseif ($roleName === 'staff')
                                    echo 'Nhân viên (Staff)';
                                else
                                    echo 'Chưa phân quyền';
                            @endphp
                        </span>
                    </div>
                    @can('manage_permissions')
                        <p class="text-slate-400 text-sm max-w-md">Giao diện cấu hình phân quyền nâng cao cho các tài khoản
                            khác sẽ có mặt ở phiên bản tiếp theo.</p>
                    @else
                        <p class="text-slate-400 text-sm max-w-md">Bạn đang được gán quyền giới hạn theo chức vụ. Vui lòng
                            liên hệ Quản trị viên nếu cần cấp thêm quyền hạn.</p>
                    @endcan
                </div>
            </section>
