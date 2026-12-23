<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Products;
use App\Models\User\Favorites;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FavoritesController extends Controller
{
    public function index()
    {
        $favorites = Favorites::with('product.colors', 'product.price')->where('user_id', Auth::id())
            ->whereHas('product', fn ($q) => $q->where('status', 1)->whereNotNull('price_id'))->latest('id')->get();

        return view('user.favorites.index', ['title' => __('Favorilerim'), 'favorites' => $favorites]);
    }

    public function addFavorite(Request $request)
    {
        $product = Products::where('status', 1)->findOrFail($request->integer('id'));
        $favorite = Favorites::firstOrCreate(['product_id' => $product->parent_id ?: $product->id, 'user_id' => Auth::id()]);

        return ['status' => true, 'id' => $favorite->id];
    }

    public function removeFavorite(Request $request)
    {
        $favorite = Favorites::where('user_id', Auth::id())->findOrFail($request->integer('id'));
        $favorite->delete();

        return ['status' => true, 'product_id' => $favorite->product_id];
    }
}
