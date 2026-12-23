<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\BookingItems;
use App\Models\Bookings;
use App\Models\Reviews;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReviewController extends Controller
{
    public function index()
    {
        $reviews = Reviews::with('product')->where('user_id', Auth::id())->whereHas('product')->latest('id')->get();

        return view('user.reviews.index', ['title' => __('Değerlendirmelerim'), 'reviews' => [
            'products' => $this->reviewable(),
            'verified' => $reviews->where('st_verified', 1),
            'waiting' => $reviews->where('st_waiting', 1),
            'denied' => $reviews->where('st_denied', 1),
        ]]);
    }

    /** Teslim alınmış ve henüz değerlendirilmemiş ürünler; ana ürün kimliği => ['product', 'request_id']. */
    private function reviewable(): array
    {
        $reviewed = Reviews::where('user_id', Auth::id())->pluck('product_id')->all();
        $items = BookingItems::with('product.parent')->whereHas('product')
            ->whereIn('request_id', Bookings::where('user_id', Auth::id())->whereNotNull('delivered_at')->select('request_id'))->get();
        $list = [];

        foreach ($items as $item) {
            $product = $item->product->parent ?? $item->product;
            if (! in_array($product->id, $reviewed)) {
                $list[$product->id] = ['product' => $product, 'request_id' => $item->request_id];
            }
        }

        return $list;
    }

    public function create(int $product_id)
    {
        $entry = $this->reviewable()[$product_id] ?? null;

        if (! $entry) {
            return redirect()->route('reviews');
        }

        return view('user.reviews.form', ['product' => $entry['product'], 'review' => null, 'action' => route('addReviewPost', $product_id)]);
    }

    public function store(Request $request, int $product_id)
    {
        $entry = $this->reviewable()[$product_id] ?? null;
        abort_unless((bool) $entry, 404);

        Reviews::create($this->validated($request) + [
            'user_id' => Auth::id(), 'product_id' => $product_id, 'request_id' => $entry['request_id'],
            'status' => 1, 'st_waiting' => 1, 'st_verified' => 0, 'st_denied' => 0,
        ]);

        return $this->thanks();
    }

    public function edit(int $id)
    {
        $review = $this->find($id);

        return view('user.reviews.form', ['product' => $review->product, 'review' => $review, 'action' => route('editReviewPost', $id)]);
    }

    public function update(Request $request, int $id)
    {
        $review = $this->find($id);
        $review->update($this->validated($request));
        // Değişen yorum yeniden onaya düşer.
        $review->setState('waiting');

        return $this->thanks();
    }

    public function destroy(int $id)
    {
        $this->find($id)->delete();

        return redirect()->route('reviews')->with('success_message', __('Değerlendirmeniz kaldırıldı.'));
    }

    private function find(int $id): Reviews
    {
        return Reviews::with('product')->where('user_id', Auth::id())->findOrFail($id);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'rating' => 'required|integer|between:1,5',
            'comment' => 'required|string|min:3|max:1000',
        ], ['rating.required' => __('Lütfen puan verin.')]);
    }

    private function thanks()
    {
        return redirect()->route('reviews')->with('success_message', __('Değerlendirmeniz alındı. Kısa süre içerisinde onaylandıktan sonra ürün sayfasında yayınlanacaktır'));
    }
}
