<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class AuthController extends Controller
{
    /**
     * Show the login & registration form.
     */
    public function showAuthForm()
    {
        if (Auth::check()) {
            return redirect('/');
        }
        return view('auth');
    }

    /**
     * Handle login request.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'login_field' => 'required|string',
            'password' => 'required|string',
        ]);

        $loginField = $credentials['login_field'];
        $password = $credentials['password'];

        // Check if login field is email or phone
        $fieldType = filter_var($loginField, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

        if (Auth::attempt([$fieldType => $loginField, 'password' => $password])) {
            $request->session()->regenerate();

            return redirect()->intended('/')
                ->with('success', 'Chào mừng bạn quay trở lại!');
        }

        return back()->withErrors([
            'login_field' => 'Thông tin đăng nhập hoặc mật khẩu không chính xác.',
        ])->withInput($request->only('login_field'));
    }

    /**
     * Handle registration request.
     */
    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|min:2|max:255',
            'phone' => 'required|string|regex:/^([0-9\s\-\+\(\)]*)$/|min:10|max:20|unique:users,phone',
            'email' => 'required|string|email|max:255|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
            'role' => 'required|in:manager,staff',
        ], [
            'name.required' => 'Họ tên không được để trống.',
            'phone.required' => 'Số điện thoại không được để trống.',
            'phone.regex' => 'Số điện thoại không hợp lệ.',
            'phone.unique' => 'Số điện thoại đã được đăng ký.',
            'email.required' => 'Email không được để trống.',
            'email.email' => 'Email không đúng định dạng.',
            'email.unique' => 'Email đã được sử dụng.',
            'password.required' => 'Mật khẩu không được để trống.',
            'password.min' => 'Mật khẩu phải từ 6 ký tự trở lên.',
            'password.confirmed' => 'Xác nhận mật khẩu không khớp.',
            'role.required' => 'Vui lòng chọn một vai trò.',
            'role.in' => 'Vai trò không hợp lệ.',
        ]);

        $isFirstUser = User::count() === 0;

        $user = User::create([
            'name' => $request->name,
            'phone' => $request->phone,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        // Ensure roles are seeded
        if (!Role::where('name', 'admin')->exists()) {
            Role::create(['name' => 'admin']);
        }
        if (!Role::where('name', 'manager')->exists()) {
            Role::create(['name' => 'manager']);
        }
        if (!Role::where('name', 'staff')->exists()) {
            Role::create(['name' => 'staff']);
        }

        // Assign 'admin' to first user, otherwise assign the selected role
        $assignedRole = $isFirstUser ? 'admin' : $request->role;
        $user->assignRole($assignedRole);

        // Automatically create an Employee record so they appear in the system
        \App\Models\Employee::create([
            'id' => 'emp-' . round(microtime(true) * 1000) . rand(10, 99),
            'name' => $user->name,
            'phone' => $user->phone ?? '',
            'role' => $assignedRole === 'manager' ? 'Quản lý' : 'Nhân viên mới',
            'hourlyWage' => 20000, // Default wage
            'status' => 'active',
        ]);

        return redirect('/login')
            ->with('success', 'Đăng ký tài khoản thành công! Vui lòng đăng nhập bằng tài khoản vừa tạo.');
    }

    /**
     * Log the user out.
     */
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')
            ->with('info', 'Bạn đã đăng xuất khỏi hệ thống.');
    }
}
