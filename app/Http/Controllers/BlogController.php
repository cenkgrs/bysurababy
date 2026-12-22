<?php

namespace App\Http\Controllers;

use App\Models\Blogs;

class BlogController extends Controller
{
    public function index()
    {
        return view('blogs.index', [
            'blogs' => Blogs::where('status', 1)->latest('id')->paginate(12),
            'title' => __('Blog'),
            'breadcrumbs' => $this->breadcrumbs([__('Blog') => route('blogs')]),
        ]);
    }

    public function blog(string $slug)
    {
        $blog = Blogs::where('slug', $slug)->where('status', 1)->firstOrFail();

        return view('blogs.blog.index', [
            'blog' => $blog,
            'blogs' => Blogs::where('status', 1)->where('id', '!=', $blog->id)->latest('id')->take(3)->get(),
            'page_title' => $blog->title,
            'meta_description' => $blog->description,
            'share_image' => $blog->image_url,
            'breadcrumbs' => $this->breadcrumbs([__('Blog') => route('blogs'), $blog->title => route('blog', $blog->slug)]),
        ]);
    }
}
