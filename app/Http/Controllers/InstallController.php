<?php

namespace App\Http\Controllers;

use App\Support\Installer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

class InstallController extends Controller
{
    public function form()
    {
        abort_if(Installer::installed(), 404);

        return view('install.index', ['requirements' => Installer::requirements()]);
    }

    public function run(Request $request)
    {
        abort_if(Installer::installed(), 404);

        $input = $request->validate([
            'host' => 'required|string|max:150',
            'port' => 'required|integer|between:1,65535',
            'database' => 'required|string|max:100',
            'username' => 'required|string|max:100',
            'password' => 'nullable|string|max:200',
            'store_name' => 'required|string|max:60',
            'admin_name' => 'required|string|max:50',
            'admin_email' => 'required|email|max:150',
            'admin_password' => 'required|string|min:8|confirmed',
        ]);

        try {
            Installer::connect($input);
        } catch (Throwable $e) {
            return back()->withInput($request->except('password', 'admin_password', 'admin_password_confirmation'))
                ->withErrors(['database' => 'Veritabanına bağlanılamadı: '.Str::limit($e->getMessage(), 200)]);
        }

        try {
            Installer::writeEnv([
                'APP_NAME' => $input['store_name'], 'APP_URL' => $request->getSchemeAndHttpHost(), 'DB_CONNECTION' => 'mysql',
                'DB_HOST' => $input['host'], 'DB_PORT' => $input['port'], 'DB_DATABASE' => $input['database'],
                'DB_USERNAME' => $input['username'], 'DB_PASSWORD' => $input['password'] ?? '',
            ]);
            Installer::run($input + ['demo' => $request->boolean('demo')]);
        } catch (Throwable $e) {
            report($e);

            return back()->withInput($request->except('password', 'admin_password', 'admin_password_confirmation'))
                ->withErrors(['database' => 'Kurulum tamamlanamadı: '.Str::limit($e->getMessage(), 300)]);
        }

        return redirect()->route('admin.login')->with('success_message', 'Kurulum tamamlandı. Panel bilgilerinizle giriş yapın.');
    }
}
