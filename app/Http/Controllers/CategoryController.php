<?php

namespace App\Http\Controllers;

use App\Models\Categories;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index()
    {
        return view('categories.index', [
            'list' => Categories::listed(),
            'title' => __('Kategoriler'),
            'breadcrumbs' => $this->breadcrumbs([__('Kategoriler') => route('categories')]),
        ]);
    }

    public function category(Request $request, string $slug)
    {
        $category = Categories::with('subCategories')->where('slug', $slug)->firstOrFail();

        return app(ProductsController::class)->listing($request, $category);
    }
}
