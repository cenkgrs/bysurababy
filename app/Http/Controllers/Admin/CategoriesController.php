<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Categories;
use App\Models\Products;
use App\Models\SubCategories;
use App\Support\Uploads;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoriesController extends Controller
{
    public function mainCategories(Request $request)
    {
        return view('admin.categories.index', [
            'sub' => false,
            'list' => Categories::orderBy('rating')->orderBy('id')->get(),
            'edit' => $request->filled('edit') ? Categories::find($request->integer('edit')) : null,
            'categories' => collect(),
        ]);
    }

    public function subCategories(Request $request)
    {
        return view('admin.categories.index', [
            'sub' => true,
            'list' => SubCategories::with('category')->orderBy('category_id')->orderBy('rating')->get(),
            'edit' => $request->filled('edit') ? SubCategories::find($request->integer('edit')) : null,
            'categories' => Categories::orderBy('rating')->get(),
        ]);
    }

    public function saveMain(Request $request)
    {
        $category = $request->filled('id') ? Categories::findOrFail($request->integer('id')) : new Categories;
        $input = $request->validate(['name' => 'required|string|max:100', 'rating' => 'nullable|integer', 'image' => 'nullable|'.Uploads::RULES]);

        $category->fill(['name' => $input['name'], 'rating' => $input['rating'] ?? 0, 'slug' => $this->slug($category, $input['name'])]);
        if ($file = $request->file('image')) {
            Uploads::delete($category->photo);
            $category->photo = Uploads::store($file, 'categories');
        }
        $category->save();

        return redirect()->route('admin.mainCategories')->with('success_message', 'Kategori kaydedildi');
    }

    public function saveSub(Request $request)
    {
        $category = $request->filled('id') ? SubCategories::findOrFail($request->integer('id')) : new SubCategories;
        $input = $request->validate(['name' => 'required|string|max:100', 'rating' => 'nullable|integer', 'main_category' => 'required|exists:categories,id']);

        $category->fill(['name' => $input['name'], 'rating' => $input['rating'] ?? 0, 'category_id' => $input['main_category'], 'slug' => $this->slug($category, $input['name'])])->save();
        // Ana kategori değiştiyse bağlı ürünler de taşınır.
        Products::where('sub_category_id', $category->id)->update(['category_id' => $category->category_id]);

        return redirect()->route('admin.subCategories')->with('success_message', 'Alt kategori kaydedildi');
    }

    public function deleteMain(int $id)
    {
        $category = Categories::findOrFail($id);

        if (Products::where('category_id', $id)->exists()) {
            return back()->with('error_message', 'Bu kategoride ürün var. Önce ürünleri başka kategoriye taşıyın.');
        }

        SubCategories::where('category_id', $id)->delete();
        Uploads::delete($category->photo);
        $category->delete();

        return back()->with('success_message', 'Kategori kaldırıldı');
    }

    public function deleteSub(int $id)
    {
        Products::where('sub_category_id', $id)->update(['sub_category_id' => null]);
        SubCategories::findOrFail($id)->delete();

        return back()->with('success_message', 'Alt kategori kaldırıldı');
    }

    /** Adres yalnızca ad değiştiğinde değişir ve benzersiz tutulur. */
    private function slug($model, string $name): string
    {
        if ($model->exists && $model->name === $name) {
            return $model->slug;
        }

        $base = Str::slug($name, language: 'tr') ?: 'kategori';
        $slug = $base;
        for ($i = 2; $model->newQuery()->where('slug', $slug)->when($model->exists, fn ($q) => $q->where('id', '!=', $model->id))->exists(); $i++) {
            $slug = "$base-$i";
        }

        return $slug;
    }
}
