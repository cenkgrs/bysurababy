<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banners;
use App\Support\Uploads;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BannerController extends Controller
{
    public function index()
    {
        $order = array_keys(Banners::SLOTS);

        return view('admin.banners.index', [
            'banners' => Banners::orderBy('sort')->orderBy('id')->get()->sortBy(fn ($b) => array_search($b->slug, $order))->values(),
        ]);
    }

    public function save(Request $request)
    {
        $banner = $request->filled('id') ? Banners::findOrFail($request->integer('id')) : new Banners;
        $input = $request->validate([
            'slug' => ['required', Rule::in(array_keys(Banners::SLOTS))],
            'title' => 'nullable|string|max:191',
            'subtitle' => 'nullable|string|max:191',
            'button' => 'nullable|string|max:40',
            'text_style' => ['required', Rule::in(array_keys(Banners::TEXT_STYLES))],
            // Site içi (/kategori/...) veya tam adres.
            'link' => ['nullable', 'string', 'max:500', 'regex:~^(/(?!/)|https?://)~'],
            'sort' => 'nullable|integer',
            'image' => ($banner->exists ? 'nullable' : 'required').'|'.Uploads::RULES,
        ], ['link.regex' => 'Bağlantı / veya https:// ile başlamalı.', 'image.required' => 'Banner görselini seçin.']);

        $banner->fill(['slug' => $input['slug'], 'title' => $input['title'] ?? null, 'subtitle' => $input['subtitle'] ?? null, 'button' => $input['button'] ?? null, 'text_style' => $input['text_style'], 'link' => $input['link'] ?? null, 'sort' => $input['sort'] ?? 0, 'status' => $request->boolean('status')]);
        if ($file = $request->file('image')) {
            Uploads::delete($banner->photo);
            $banner->photo = Uploads::store($file, 'banners');
        }
        $banner->save();

        return back()->with('success_message', 'Banner kaydedildi');
    }

    public function destroy(int $id)
    {
        $banner = Banners::findOrFail($id);
        Uploads::delete($banner->photo);
        $banner->delete();

        return back()->with('success_message', 'Banner silindi');
    }
}
