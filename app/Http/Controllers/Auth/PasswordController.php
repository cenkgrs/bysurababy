<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class PasswordController extends Controller
{
    public function requestForm()
    {
        return view('auth.forgot', ['title' => __('Şifremi Unuttum')]);
    }

    public function send(Request $request, Notifier $notifier)
    {
        $input = $request->validate(['email' => 'required|email']);

        Password::sendResetLink($input, function ($user, $token) use ($notifier) {
            $notifier->passwordReset($user->email, route('password.reset', ['token' => $token, 'email' => $user->email]));
        });

        // Adresin kayıtlı olup olmadığı belli edilmez.
        return back()->with('success_message', __('Bu adres kayıtlıysa şifre sıfırlama bağlantısı gönderildi.'));
    }

    public function resetForm(Request $request, string $token)
    {
        return view('auth.reset', ['title' => __('Yeni Şifre'), 'token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $input = $request->validate(['token' => 'required', 'email' => 'required|email', 'password' => 'required|string|min:8|confirmed']);

        $status = Password::reset($input, function ($user, $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('success_message', __('Şifreniz yenilendi, giriş yapabilirsiniz.'))
            : back()->withInput($request->only('email'))->with('error_message', __('Bağlantı geçersiz veya süresi dolmuş. Lütfen yeniden isteyin.'));
    }
}
