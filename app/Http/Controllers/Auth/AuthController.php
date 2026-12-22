<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function loginForm()
    {
        return view('auth.login', ['title' => __('Üye Girişi')]);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);

        if (! Auth::attempt($credentials, true)) {
            return redirect()->route('login')->withInput($request->only('email'))->with('error_message', __('E-posta adresi veya şifre hatalı'));
        }

        $request->session()->regenerate();

        return redirect()->intended(route('products'))->with('success_message', __('Giriş Yapıldı'));
    }

    public function registerForm()
    {
        return view('auth.register', ['title' => __('Üye Ol')]);
    }

    public function register(Request $request)
    {
        $input = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users',
            'password' => 'required|string|min:8',
        ], [
            'password.min' => __('Şifreniz en az 8 haneli olmalıdır'),
            'email.unique' => __('Bu e-posta adresi kullanılmaktadır'),
        ]);

        Auth::login(User::create($input), true);
        $request->session()->regenerate();

        return redirect()->intended(route('products'))->with('success_message', __('Başarılı bir şekilde üye oldunuz'));
    }

    public function signOut(Request $request)
    {
        Auth::guard('web')->logout();
        // Aynı tarayıcıda açık panel oturumu etkilenmesin diye oturum tümden silinmez.
        $request->session()->forget(['cart', 'pending_order']);
        $request->session()->regenerate(true);

        return redirect()->route('index');
    }
}
