<?php

namespace App\Http\Controllers;

use App\Models\Blogs;
use App\Models\Categories;
use App\Models\Products;
use App\Models\SeoPages;

class SitemapController extends Controller
{
    private const NAMED = ['vision', 'mission', 'sss', 'contact'];

    public function index()
    {
        $urls = collect([route('index'), route('products'), route('categories'), route('blogs')])
            ->concat(Categories::listed()->map(fn ($c) => route('category', $c->slug)))
            ->concat(Products::where('status', 1)->whereNull('parent_id')->whereNotNull('price_id')->pluck('id')->map(fn ($id) => route('product', $id)))
            ->concat(Blogs::where('status', 1)->pluck('slug')->map(fn ($slug) => route('blog', $slug)))
            ->concat(SeoPages::pluck('slug')->map(fn ($slug) => in_array($slug, self::NAMED) ? route($slug) : route('seo', $slug)));

        $xml = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
            .$urls->map(fn ($url) => '<url><loc>'.e($url).'</loc></url>')->implode('').'</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }

    public function robots()
    {
        return response("User-agent: *\nDisallow: /panel\nDisallow: /cart\nDisallow: /booking\nDisallow: /siparis\nSitemap: ".route('sitemap')."\n", 200, ['Content-Type' => 'text/plain']);
    }
}
