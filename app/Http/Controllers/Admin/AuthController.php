<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function form()
    {
        return Auth::guard('admin')->check() ? redirect()->route('admin.index') : view('admin.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);

        if (! Auth::guard('admin')->attempt($credentials)) {
            return back()->withInput($request->only('email'))->with('error_message', 'E-posta adresi veya şifre hatalı');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('admin.index'));
    }

    public function signOut(Request $request)
    {
        Auth::guard('admin')->logout();
        $request->session()->regenerate(true);

        return redirect()->route('admin.login');
    }
}
