<?php

namespace App\Http\Controllers;

use App\Models\Messages;
use App\Models\SeoPages;
use App\Services\Notifier;
use Illuminate\Http\Request;

class PagesController extends Controller
{
    /** İçeriği panelden düzenlenen sayfalar: vizyon, misyon, SSS, sözleşmeler ve eklenen diğer sayfalar. */
    public function page(string $slug)
    {
        $page = SeoPages::where('slug', $slug)->firstOrFail();
        [$contracts, $others] = SeoPages::where('slug', '!=', 'contact')->orderBy('id')->get(['slug', 'title'])
            ->partition(fn ($p) => in_array($p->slug, SeoPages::CONTRACTS));

        return view('pages.seo.index', [
            'title' => $page->title,
            'page' => $page,
            'groups' => [__('Kurumsal') => $others, __('Sözleşmeler') => $contracts],
            'meta_description' => $page->description,
            'breadcrumbs' => $this->breadcrumbs([$page->title => url()->current()]),
        ]);
    }

    public function contact()
    {
        $page = SeoPages::where('slug', 'contact')->first();

        return view('pages.contact.index', [
            'title' => __('İletişim'),
            'text' => $page?->rendered_text,
            'meta_description' => $page?->description,
            'breadcrumbs' => $this->breadcrumbs([__('İletişim') => route('contact')]),
        ]);
    }

    public function partner()
    {
        return view('pages.partner.form', [
            'title' => __('Başvuru Formu'),
            'breadcrumbs' => $this->breadcrumbs([__('Başvuru Formu') => route('partner')]),
        ]);
    }

    public function sendMessage(Request $request, Notifier $notifier, string $type)
    {
        // Botların doldurduğu gizli alan; doluysa kaydedilmeden başarılı gibi dönülür.
        if ($request->filled('website')) {
            return back()->with('success_message', __('Mesajınız alındı.'));
        }

        $input = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150',
            'phone' => ($type === 'partner' ? 'required' : 'nullable').'|string|max:20',
            'message' => ($type === 'partner' ? 'nullable' : 'required').'|string|max:3000',
        ]);

        $notifier->message(Messages::create($input + ['type' => $type]));

        return back()->with('success_message', $type === 'partner' ? __('Başvurunuz alındı, sizinle iletişime geçeceğiz.') : __('Mesajınız alındı, en kısa sürede dönüş yapacağız.'));
    }
}
