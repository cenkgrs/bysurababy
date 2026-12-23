<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Messages;

class MessageController extends Controller
{
    public function index()
    {
        $messages = Messages::latest('id')->paginate(30);
        // Sayfa açıldığında "yeni" rozeti son kez görünür.
        Messages::whereIn('id', $messages->pluck('id'))->whereNull('read_at')->update(['read_at' => now()]);

        return view('admin.messages.index', ['messages' => $messages]);
    }

    public function destroy(int $id)
    {
        Messages::findOrFail($id)->delete();

        return back()->with('success_message', 'Mesaj silindi');
    }
}
