<?php

namespace App\Services;

use App\Models\Products;
use Illuminate\Support\Collection;

/** Oturumdaki sepet. Fiyat ve stok her okumada veritabanından alınır; oturumda yalnızca adet tutulur. */
class Cart
{
    private const KEY = 'cart';

    public const MAX = 99;

    private ?Collection $lines = null;

    /** @return Collection<int,array{product:Products,quantity:int,price:float,total:float}> */
    public function lines(): Collection
    {
        if ($this->lines !== null) {
            return $this->lines;
        }

        $quantities = $this->quantities();
        $products = Products::with('price', 'category', 'sub_category', 'colors')
            ->whereIn('id', array_keys($quantities))->where('status', 1)->whereNotNull('price_id')->get()->keyBy('id');

        $lines = collect();

        foreach ($quantities as $id => $quantity) {
            $product = $products->get($id);

            // Satıştan kalkan veya stoğu biten ürün sepetten düşer, azalan stok adedi sınırlar.
            $quantity = $product ? min($quantity, $product->stock) : 0;

            if ($quantity < 1) {
                continue;
            }

            $price = (float) $product->price->sale_price;
            $lines[$id] = ['product' => $product, 'quantity' => $quantity, 'price' => $price, 'total' => round($price * $quantity, 2)];
        }

        $clean = $lines->map(fn ($line) => $line['quantity'])->all();
        if ($clean != $quantities) {
            session()->put(self::KEY, $clean);
            session()->put('cart_changed', true);
        }

        return $this->lines = $lines;
    }

    public function count(): int
    {
        return array_sum($this->quantities());
    }

    public function isEmpty(): bool
    {
        return $this->lines()->isEmpty();
    }

    public function total(): float
    {
        return round($this->lines()->sum('total'), 2);
    }

    public function freeCargo(): bool
    {
        $limit = (float) setting('cargo_free_limit');

        return (float) setting('cargo_price') <= 0 || ($limit > 0 && $this->total() >= $limit);
    }

    public function cargoPrice(): float
    {
        return $this->freeCargo() ? 0.0 : (float) setting('cargo_price');
    }

    /** Adedi ayarlar ve gerçekleşen adedi döner; stok yetmezse mümkün olan en yüksek adet kullanılır. */
    public function set(int $productId, int $quantity): int
    {
        $product = Products::where('id', $productId)->where('status', 1)->whereNotNull('price_id')->first();
        $quantity = $product ? max(0, min($quantity, $product->stock, self::MAX)) : 0;

        $quantities = $this->quantities();
        unset($quantities[$productId]);

        if ($quantity > 0) {
            $quantities[$productId] = $quantity;
        }

        session()->put(self::KEY, $quantities);
        $this->lines = null;

        return $quantity;
    }

    public function add(int $productId, int $quantity): int
    {
        return $this->set($productId, ($this->quantities()[$productId] ?? 0) + max(1, $quantity));
    }

    public function clear(): void
    {
        session()->forget(self::KEY);
        $this->lines = null;
    }

    /** @return array<int,int> */
    public function quantities(): array
    {
        return array_filter((array) session(self::KEY, []), 'is_int');
    }
}
