<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reviews;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index()
    {
        return view('admin.reviews.index', ['reviews' => Reviews::with('product', 'user')->orderByDesc('st_waiting')->latest('id')->paginate(30)]);
    }

    public function operate(Request $request, int $id)
    {
        $review = Reviews::findOrFail($id);

        match ($request->input('operation')) {
            'verified', 'denied' => $review->setState($request->input('operation')),
            'delete' => $review->delete(),
            default => abort(422),
        };

        return back()->with('success_message', 'Değerlendirme güncellendi');
    }
}
