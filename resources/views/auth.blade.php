<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập / Đăng ký - PARTTIME-MANAGER</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50: '#f5f3ff',
                            100: '#ede9fe',
                            500: '#8b5cf6',
                            600: '#7c3aed',
                            700: '#6d28d9',
                            900: '#4c1d95',
                        },
                        darkBg: '#0f172a',
                        glassBg: 'rgba(255, 255, 255, 0.8)',
                    }
                }
            }
        }
    </script>

    <style>
        body {
            background-color: #fafbfc;
            background-image: 
                radial-gradient(at 0% 0%, rgba(234, 179, 8, 0.08) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(30, 41, 59, 0.04) 0px, transparent 50%);
            background-attachment: fixed;
        }
        .glass-panel {
            background: rgba(255, 255, 255, 0.82);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(234, 179, 8, 0.25);
            box-shadow: 0 10px 40px -10px rgba(15, 23, 42, 0.06);
        }
    </style>
</head>
<body class="text-slate-800 min-h-screen flex flex-col items-center justify-center p-4 font-sans relative overflow-x-hidden">

    <!-- Top Glow Effect -->
    <div class="absolute top-[-10%] left-[50%] translate-x-[-50%] w-[600px] h-[300px] bg-yellow-500/5 rounded-full blur-[120px] pointer-events-none"></div>

    <div class="w-full max-w-md z-10 space-y-6">
        <!-- Logo Header -->
        <div class="flex flex-col items-center gap-3 text-center">
            <div class="bg-gradient-to-tr from-brand-600 to-indigo-500 w-12 h-12 rounded-2xl flex items-center justify-center shadow-lg shadow-brand-500/20">
                <i class="fa-solid fa-business-time text-2xl text-white"></i>
            </div>
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 uppercase">PARTTIME-MANAGER</h1>
                <p class="text-xs text-slate-500 font-medium mt-1">Hệ thống quản lý nhân viên & chấm công chuyên nghiệp</p>
            </div>
        </div>

        <!-- Session Status / Alerts -->
        @if (session('success'))
            <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-700 text-xs flex items-center gap-3 shadow-sm">
                <i class="fa-solid fa-circle-check text-sm text-emerald-500"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('info'))
            <div class="p-4 bg-blue-50 border border-blue-200 rounded-xl text-blue-700 text-xs flex items-center gap-3 shadow-sm">
                <i class="fa-solid fa-circle-info text-sm text-blue-500"></i>
                <span>{{ session('info') }}</span>
            </div>
        @endif

        @if ($errors->any() && !$errors->has('login_field'))
            <div class="p-4 bg-rose-50 border border-rose-200 rounded-xl text-rose-700 text-xs space-y-1 shadow-sm">
                <div class="flex items-center gap-2 font-semibold mb-1 text-rose-800">
                    <i class="fa-solid fa-triangle-exclamation text-sm text-rose-500"></i>
                    <span>Có lỗi xảy ra:</span>
                </div>
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Card Container -->
        <div class="glass-panel rounded-2xl p-6 space-y-6">
            
            <!-- Tabs -->
            <div class="flex border border-slate-200 p-0.5 bg-slate-100/80 rounded-xl">
                <button id="tab-login" onclick="switchTab('login')" class="flex-1 py-2.5 text-xs font-semibold rounded-lg transition-all duration-200 text-slate-500 hover:text-slate-800">
                    <i class="fa-solid fa-unlock-keyhole mr-1.5"></i>Đăng nhập
                </button>
                <button id="tab-register" onclick="switchTab('register')" class="flex-1 py-2.5 text-xs font-semibold rounded-lg transition-all duration-200 text-slate-500 hover:text-slate-800">
                    <i class="fa-solid fa-user-plus mr-1.5"></i>Đăng ký
                </button>
            </div>

            <!-- 1. LOGIN FORM -->
            <form id="form-login" action="/login" method="POST" class="space-y-4">
                @csrf
                
                @if ($errors->has('login_field'))
                    <div class="p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-rose-700 text-xs flex items-center gap-2.5 shadow-sm">
                        <i class="fa-solid fa-circle-xmark text-rose-500"></i>
                        <span>{{ $errors->first('login_field') }}</span>
                    </div>
                @endif

                <div class="space-y-1">
                    <label for="login_field" class="block text-xs font-semibold text-slate-600">Email hoặc Số điện thoại</label>
                    <div class="relative mt-1">
                        <i class="fa-solid fa-user absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                        <input type="text" name="login_field" id="login_field" required 
                               value="{{ old('login_field') }}"
                               placeholder="admin@example.com hoặc 0987654321" 
                               class="w-full bg-white border border-slate-250 rounded-xl pl-10 pr-4 py-3 text-xs focus:border-yellow-500 focus:ring-1 focus:ring-yellow-500 outline-none text-slate-800 transition-all shadow-sm">
                    </div>
                </div>

                <div class="space-y-1">
                    <div class="flex items-center justify-between">
                        <label for="login_password" class="block text-xs font-semibold text-slate-600">Mật khẩu</label>
                    </div>
                    <div class="relative mt-1">
                        <i class="fa-solid fa-lock absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                        <input type="password" name="password" id="login_password" required
                               placeholder="••••••••" 
                               class="w-full bg-white border border-slate-250 rounded-xl pl-10 pr-10 py-3 text-xs focus:border-yellow-500 focus:ring-1 focus:ring-yellow-500 outline-none text-slate-800 transition-all shadow-sm">
                        <button type="button" onclick="togglePasswordVisibility('login_password', this)" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                            <i class="fa-solid fa-eye text-xs"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="w-full py-3 bg-brand-600 hover:bg-brand-500 active:bg-brand-700 text-white font-bold rounded-xl text-xs tracking-wider transition-all shadow-md shadow-brand-500/10 flex items-center justify-center gap-2 mt-6">
                    <i class="fa-solid fa-right-to-bracket"></i> ĐĂNG NHẬP HỆ THỐNG
                </button>
            </form>

            <!-- 2. REGISTER FORM -->
            <form id="form-register" action="/register" method="POST" class="space-y-4 hidden">
                @csrf
                
                <div class="space-y-1">
                    <label for="reg_name" class="block text-xs font-semibold text-slate-600">Họ và Tên <span class="text-rose-500">*</span></label>
                    <div class="relative mt-1">
                        <i class="fa-solid fa-user-tie absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                        <input type="text" name="name" id="reg_name" required 
                               value="{{ old('name') }}"
                               placeholder="VD: Nguyễn Văn An" 
                               class="w-full bg-white border border-slate-250 rounded-xl pl-10 pr-4 py-3 text-xs focus:border-yellow-500 focus:ring-1 focus:ring-yellow-500 outline-none text-slate-800 transition-all shadow-sm">
                    </div>
                </div>

                <div class="space-y-1">
                    <label for="reg_phone" class="block text-xs font-semibold text-slate-600">Số điện thoại <span class="text-rose-500">*</span></label>
                    <div class="relative mt-1">
                        <i class="fa-solid fa-phone absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                        <input type="text" name="phone" id="reg_phone" required 
                               value="{{ old('phone') }}"
                               placeholder="VD: 0912345678" 
                               class="w-full bg-white border border-slate-250 rounded-xl pl-10 pr-4 py-3 text-xs focus:border-yellow-500 focus:ring-1 focus:ring-yellow-500 outline-none text-slate-800 transition-all shadow-sm">
                    </div>
                </div>

                <div class="space-y-1">
                    <label for="reg_email" class="block text-xs font-semibold text-slate-600">Địa chỉ Email <span class="text-rose-500">*</span></label>
                    <div class="relative mt-1">
                        <i class="fa-solid fa-envelope absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                        <input type="email" name="email" id="reg_email" required 
                               value="{{ old('email') }}"
                               placeholder="VD: admin@example.com" 
                               class="w-full bg-white border border-slate-250 rounded-xl pl-10 pr-4 py-3 text-xs focus:border-yellow-500 focus:ring-1 focus:ring-yellow-500 outline-none text-slate-800 transition-all shadow-sm">
                    </div>
                </div>
                <div class="space-y-1">
                    <label class="block text-xs font-semibold text-slate-600 mb-2">Vai trò <span class="text-rose-500">*</span></label>
                    <div class="flex items-center gap-6 p-3 bg-white border border-slate-250 rounded-xl shadow-sm">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="role" value="manager" class="w-4 h-4 text-brand-600 border-slate-300 focus:ring-brand-500" {{ old('role') == 'manager' ? 'checked' : '' }} required>
                            <span class="text-xs text-slate-700 font-medium"><i class="fa-solid fa-user-tie text-brand-500 mr-1"></i> Quản lý</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="role" value="staff" class="w-4 h-4 text-brand-600 border-slate-300 focus:ring-brand-500" {{ old('role', 'staff') == 'staff' ? 'checked' : '' }} required>
                            <span class="text-xs text-slate-700 font-medium"><i class="fa-solid fa-user text-slate-500 mr-1"></i> Nhân viên</span>
                        </label>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1">
                        <label for="reg_password" class="block text-xs font-semibold text-slate-600">Mật khẩu <span class="text-rose-500">*</span></label>
                        <div class="relative mt-1">
                            <i class="fa-solid fa-lock absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                            <input type="password" name="password" id="reg_password" required
                                   placeholder="Tối thiểu 6 ký tự" 
                                   class="w-full bg-white border border-slate-250 rounded-xl pl-10 pr-4 py-3 text-xs focus:border-yellow-500 focus:ring-1 focus:ring-yellow-500 outline-none text-slate-800 transition-all shadow-sm">
                        </div>
                    </div>
                    <div class="space-y-1">
                        <label for="reg_password_confirmation" class="block text-xs font-semibold text-slate-600">Xác nhận mật khẩu <span class="text-rose-500">*</span></label>
                        <div class="relative mt-1">
                            <i class="fa-solid fa-shield-halved absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                            <input type="password" name="password_confirmation" id="reg_password_confirmation" required
                                   placeholder="Nhập lại mật khẩu" 
                                   class="w-full bg-white border border-slate-250 rounded-xl pl-10 pr-4 py-3 text-xs focus:border-yellow-500 focus:ring-1 focus:ring-yellow-500 outline-none text-slate-800 transition-all shadow-sm">
                        </div>
                    </div>
                </div>

                <button type="submit" class="w-full py-3 bg-slate-900 hover:bg-slate-800 active:bg-slate-950 text-white font-bold rounded-xl text-xs tracking-wider transition-all shadow-md flex items-center justify-center gap-2 mt-6">
                    <i class="fa-solid fa-user-plus text-yellow-400"></i> TẠO MỚI TÀI KHOẢN
                </button>
            </form>
        </div>
    </div>

    <!-- Footer Copyright -->
    <footer class="mt-8 text-center text-slate-500 text-[10px] z-10 pointer-events-none">
        <p>© 2026 Part-time Employee Management System. Tất cả bản quyền được bảo lưu.</p>
    </footer>

    <script>
        function switchTab(tab) {
            const tabLogin = document.getElementById('tab-login');
            const tabRegister = document.getElementById('tab-register');
            const formLogin = document.getElementById('form-login');
            const formRegister = document.getElementById('form-register');

            if (tab === 'login') {
                // Style tabs
                tabLogin.className = "flex-1 py-2.5 text-xs font-semibold rounded-lg transition-all duration-200 bg-brand-600 text-white shadow-md shadow-brand-600/10";
                tabRegister.className = "flex-1 py-2.5 text-xs font-semibold rounded-lg transition-all duration-200 text-slate-500 hover:text-slate-800";
                
                // Show/hide forms
                formLogin.classList.remove('hidden');
                formRegister.classList.add('hidden');
            } else {
                // Style tabs
                tabRegister.className = "flex-1 py-2.5 text-xs font-semibold rounded-lg transition-all duration-200 bg-brand-600 text-white shadow-md shadow-brand-600/10";
                tabLogin.className = "flex-1 py-2.5 text-xs font-semibold rounded-lg transition-all duration-200 text-slate-500 hover:text-slate-800";
                
                // Show/hide forms
                formLogin.classList.add('hidden');
                formRegister.classList.remove('hidden');
            }
        }

        function togglePasswordVisibility(fieldId, button) {
            const input = document.getElementById(fieldId);
            const icon = button.querySelector('i');
            if (input.type === 'password') {
                input.type = 'text';
                icon.className = 'fa-solid fa-eye-slash text-xs';
            } else {
                input.type = 'password';
                icon.className = 'fa-solid fa-eye text-xs';
            }
        }

        // Initialize based on validation errors or old input
        document.addEventListener("DOMContentLoaded", function() {
            @if ($errors->has('name') || $errors->has('phone') || $errors->has('email') || $errors->has('password_confirmation') || old('name'))
                switchTab('register');
            @else
                switchTab('login');
            @endif
        });
    </script>
</body>
</html>
