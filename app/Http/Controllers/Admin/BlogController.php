<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Blogs;
use App\Support\Uploads;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BlogController extends Controller
{
    public function index()
    {
        return view('admin.blogs.index', ['blogs' => Blogs::latest('id')->get()]);
    }

    public function form(?int $id = null)
    {
        return view('admin.blogs.form', ['blog' => $id ? Blogs::findOrFail($id) : new Blogs(['status' => 1])]);
    }

    public function save(Request $request)
    {
        $blog = $request->filled('id') ? Blogs::findOrFail($request->integer('id')) : new Blogs;
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('title', ''), language: 'tr')]);
        $input = $request->validate([
            'title' => 'required|string|max:191',
            'slug' => ['required', 'max:191', Rule::unique('blogs')->ignore($blog->id)],
            'description' => 'nullable|string|max:500',
            'text' => 'nullable|string|max:200000',
            'status' => 'required|boolean',
            'image' => 'nullable|'.Uploads::RULES,
        ], ['slug.unique' => 'Bu adres başka bir yazıda kullanılıyor.']);

        unset($input['image']);
        $blog->fill($input);
        if ($file = $request->file('image')) {
            Uploads::delete($blog->banner);
            $blog->banner = Uploads::store($file, 'blogs');
        }
        $blog->save();

        return redirect()->route('admin.blogs')->with('success_message', 'Blog yazısı kaydedildi');
    }

    public function destroy(int $id)
    {
        $blog = Blogs::findOrFail($id);
        Uploads::delete($blog->banner);
        $blog->delete();

        return back()->with('success_message', 'Blog yazısı silindi');
    }
}
