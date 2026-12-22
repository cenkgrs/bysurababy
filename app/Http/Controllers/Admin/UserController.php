<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{
    public function users(Request $request)
    {
        $users = User::when($request->filled('q'), function ($q) use ($request) {
            $like = '%'.addcslashes($request->string('q'), '%_\\').'%';
            $q->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like));
        })->latest('id')->paginate(30)->withQueryString();

        return view('admin.users.site-users.index', ['users' => $users]);
    }

    public function panelUsers()
    {
        return view('admin.users.panel-users.index', ['panel_users' => Admin::get()]);
    }

    public function addPanelUser(Request $request)
    {
        Admin::create($request->validate([
            'name' => 'required|string|max:50',
            'email' => 'required|email|max:150|unique:admins',
            'password' => 'required|string|min:8',
        ]));

        return back()->with('success_message', 'Kullanıcı oluşturuldu');
    }

    public function changePassword(Request $request)
    {
        $input = $request->validate(['current_password' => 'required|current_password:admin', 'password' => 'required|string|min:8|confirmed']);
        Auth::guard('admin')->user()->update(['password' => $input['password']]);

        return back()->with('success_message', 'Şifreniz değiştirildi');
    }

    public function deletePanelUser(int $id)
    {
        if ($id === Auth::guard('admin')->id()) {
            return back()->with('error_message', 'Kendi hesabınızı silemezsiniz');
        }

        Admin::findOrFail($id)->delete();

        return back()->with('success_message', 'Kullanıcı kaldırıldı');
    }
}
