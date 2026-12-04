<?php

namespace App\Http\Controllers\Agency;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login()
    {
        return view('admin.auth.login');
    }

    public function authenticate(LoginRequest $request)
    {
        $user = (new User)->getInfoEmail($request->input('email'));
        if (!$user || !Hash::check($request->input('password'), $user->password)) {
            return redirect()->route('agency.login')->with('danger', 'Email hoặc mật khẩu không đúng.')->withInput($request->only('email'));
        }
        if (!\App\Support\PortalContext::allowsUser($user, 'agencies')) {
            return redirect()->route('agency.login')->with('danger', 'Tài khoản không có quyền truy cập cổng đại lý.')->withInput($request->only('email'));
        }
        Auth::guard('agencies')->login($user);

        return redirect()->intended(route('agency.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::guard('agencies')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('agency.login');
    }
}
