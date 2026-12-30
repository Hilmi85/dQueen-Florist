<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\GalleryItem;
use App\Models\Partner;
use App\Support\WhatsApp;
use Illuminate\View\View;

class PageController extends Controller
{
    public function gallery(): View
    {
        $galleryItems = GalleryItem::query()->active()->ordered()->get();

        return view('public.pages.gallery', [
            'galleryItems' => $galleryItems,
        ]);
    }

    public function partners(): View
    {
        $partners = Partner::query()->active()->ordered()->get();

        return view('public.pages.partners', [
            'partners' => $partners,
        ]);
    }

    public function faq(): View
    {
        $faqs = Faq::query()->active()->ordered()->get();

        return view('public.pages.faq', [
            'faqs' => $faqs,
        ]);
    }

    public function contact(): View
    {
        return view('public.pages.contact', [
            'whatsappUrl' => WhatsApp::generalLink(),
        ]);
    }
}
