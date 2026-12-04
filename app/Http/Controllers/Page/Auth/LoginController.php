<?php

namespace App\Http\Controllers\Page\Auth;

use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use App\Http\Requests\LoginRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Models\User;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = RouteServiceProvider::HOME;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(User $user)
    {
        //$this->middleware('guest')->except('logout');
        $this->user = $user;
    }

    public function login()
    {
        if (Auth::guard('users')->check()) {
            return redirect()->intended(route('page.home'));
        }

        return view('page.auth.login');
    }

    public function postLogin(LoginRequest $request)
    {
        $data = $request->only(['email', 'password']);
        $user = $this->user->getInfoEmail($data['email']);

        if (!$user) {
            return redirect()->route('page.user.account')
                ->withErrors(['email' => __('Email hoặc mật khẩu không đúng.')])
                ->withInput($request->only('email'));
        }

        if (Auth::guard('users')->attempt($data)) {
            $request->session()->regenerate();

            return redirect()->intended(route('page.home'));
        }
        return redirect()->route('page.user.account')
            ->withErrors(['email' => __('Email hoặc mật khẩu không đúng.')])
            ->withInput($request->only('email'));
    }

    public function logout(Request $request)
    {
        Auth::guard('users')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('page.home');
    }
}
