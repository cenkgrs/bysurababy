<?php

namespace App\Http\Controllers;

use App\Models\Addresses;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    public function addresses()
    {
        return view('user.addresses.index', ['title' => __('Adreslerim'), 'addresses' => Addresses::where('user_id', Auth::id())->get()]);
    }

    public function addAddress(Request $request)
    {
        $input = $request->validateWithBag('address', [
            'address_name' => 'required|string|max:50',
            'name' => 'required|string|max:50',
            'surname' => 'required|string|max:50',
            'phone' => ['required', 'regex:/^[\d\s()+\-]{10,20}$/'],
            'city' => 'required|string|max:50',
            'district' => 'required|string|max:50',
            'zip_no' => 'nullable|string|max:11',
            'address' => 'required|string|max:500',
        ]);

        Addresses::create($input + ['user_id' => Auth::id()]);

        return redirect()->route('addresses')->with('success_message', __('Adres Eklendi'));
    }

    public function deleteAddress(int $address_id)
    {
        Addresses::where('user_id', Auth::id())->findOrFail($address_id)->delete();

        return redirect()->route('addresses')->with('success_message', __('Adres Silindi'));
    }

    public function preferences()
    {
        return view('user.preferences.index', ['title' => __('Ayarlarım'), 'user' => Auth::user()]);
    }

    public function updateProfile(Request $request)
    {
        Auth::user()->update($request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore(Auth::id())],
            'phone' => ['nullable', 'regex:/^[\d\s()+\-]{10,20}$/'],
        ]));

        return back()->with('success_message', __('Bilgileriniz güncellendi.'));
    }

    public function changePassword(Request $request)
    {
        $input = $request->validate([
            'current_password' => 'required|current_password',
            'password' => 'required|string|min:8|confirmed',
        ]);

        Auth::user()->update(['password' => $input['password']]);
        $request->session()->regenerate();

        return back()->with('success_message', __('Şifreniz başarılı bir şekilde değiştirildi.'));
    }
}
