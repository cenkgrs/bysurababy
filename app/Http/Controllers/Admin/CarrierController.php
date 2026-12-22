<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Carriers;
use Illuminate\Http\Request;

class CarrierController extends Controller
{
    public function index()
    {
        return view('admin.carriers.index', ['carriers' => Carriers::orderBy('name')->get()]);
    }

    public function save(Request $request)
    {
        $carrier = $request->filled('id') ? Carriers::findOrFail($request->integer('id')) : new Carriers;
        $input = $request->validate(['name' => 'required|string|max:100', 'tracking_url' => 'nullable|url:http,https|max:500']);
        $carrier->fill($input + ['status' => $request->boolean('status')])->save();

        return back()->with('success_message', 'Kargo firması kaydedildi');
    }
}
