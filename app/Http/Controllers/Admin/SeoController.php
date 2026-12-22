<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SeoPages;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SeoController extends Controller
{
    /** Sitede sabit bağlantısı olan sayfalar; içerikleri değişir ama silinemez. */
    public const FIXED = ['vision', 'mission', 'sss', 'contact', 'mesafeli-satis-sozlesmesi', 'on-bilgilendirme-formu', 'iptal-ve-iade', 'gizlilik-ve-kvkk', 'cerez-politikasi'];

    public function index()
    {
        return view('admin.seo.index', ['seo_pages' => SeoPages::orderBy('id')->get(), 'fixed' => self::FIXED]);
    }

    public function form(?int $id = null)
    {
        return view('admin.seo.form', ['page' => $id ? SeoPages::findOrFail($id) : new SeoPages, 'fixed' => self::FIXED]);
    }

    public function save(Request $request)
    {
        $page = $request->filled('id') ? SeoPages::findOrFail($request->integer('id')) : new SeoPages;
        $locked = in_array($page->slug, self::FIXED);
        $request->merge(['slug' => $locked ? $page->slug : Str::slug($request->input('slug') ?: $request->input('title', ''), language: 'tr')]);
        $input = $request->validate([
            'title' => 'required|string|max:191',
            'slug' => ['required', 'max:150', Rule::unique('seo_pages')->ignore($page->id)],
            'description' => 'nullable|string|max:300',
            'text' => 'nullable|string|max:200000',
        ], ['slug.unique' => 'Bu adres başka bir sayfada kullanılıyor.']);
        $page->fill($input)->save();

        return redirect()->route('admin.seo.texts')->with('success_message', 'Sayfa kaydedildi');
    }

    public function destroy(int $id)
    {
        $page = SeoPages::findOrFail($id);

        if (in_array($page->slug, self::FIXED)) {
            return back()->with('error_message', 'Bu sayfaya siteden bağlantı var, silinemez. İçeriğini düzenleyebilirsiniz.');
        }

        $page->delete();

        return back()->with('success_message', 'Sayfa silindi');
    }
}
