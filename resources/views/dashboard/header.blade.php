<!-- Top Navigation Header -->
    <header class="glass-panel sticky top-0 z-40 px-6 py-4 flex items-center justify-between shadow-lg">
        <div class="flex items-center gap-3">
            <div
                class="bg-gradient-to-tr from-brand-600 to-indigo-500 w-10 h-10 rounded-xl flex items-center justify-center shadow-lg shadow-brand-500/20">
                <i class="fa-solid fa-business-time text-lg text-white"></i>
            </div>
            <div>
                <h1
                    class="text-lg font-bold tracking-tight bg-gradient-to-r from-white via-slate-100 to-brand-100 bg-clip-text text-transparent">
                    PARTTIME-MANAGER</h1>
                <p class="text-xs text-slate-400 font-medium">Hệ thống quản lý nhân viên làm thêm</p>
            </div>
        </div>

        <div class="flex items-center gap-4 sm:gap-6">
            <div
                class="hidden md:flex items-center gap-2 px-3 py-1.5 rounded-lg bg-slate-900/60 border border-slate-800 text-xs">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                <span class="text-slate-300 font-mono" id="live-time">Đang tải thời gian...</span>
            </div>

            <div class="flex items-center gap-3">
                <div class="flex items-center gap-2.5">
                    <div class="text-right">
                        <p class="text-xs font-semibold text-slate-200">{{ auth()->user()->name }}</p>
                        <p class="text-[10px] text-brand-300 font-medium">
                            @php
                                $roleName = auth()->user()->roles->first()?->name;
                                if ($roleName === 'admin')
                                    echo 'Quản trị viên';
                                elseif ($roleName === 'manager')
                                    echo 'Quản lý';
                                elseif ($roleName === 'staff')
                                    echo 'Nhân viên';
                                else
                                    echo 'Chưa phân quyền';
                            @endphp
                        </p>
                    </div>
                    <div class="w-9 h-9 rounded-full bg-brand-500/20 border border-brand-500/40 flex items-center justify-center text-brand-300 font-bold uppercase"
                        title="{{ auth()->user()->email }}">
                        {{ substr(auth()->user()->name, 0, 2) }}
                    </div>
                </div>

                <!-- Logout Button -->
                <form action="{{ route('logout') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit"
                        class="w-9 h-9 rounded-xl bg-rose-500/10 border border-rose-500/20 hover:bg-rose-500 hover:text-white text-rose-400 transition flex items-center justify-center shadow-lg hover:shadow-rose-500/10"
                        title="Đăng xuất">
                        <i class="fa-solid fa-right-from-bracket"></i>
                    </button>
                </form>
            </div>
        </div>
    </header>
