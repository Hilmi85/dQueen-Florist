<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Catalog;
use App\Models\Category;
use App\Models\Faq;
use App\Models\GalleryItem;
use App\Models\Partner;
use App\Models\Product;
use App\Support\WhatsApp;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $banners = Banner::query()->active()->ordered()->limit(5)->get();

        $categories = Category::query()
            ->active()
            ->ordered()
            ->withCount(['products' => fn (Builder $query) => $query->where('is_active', true)])
            ->limit(8)
            ->get();

        $featuredProducts = $this->productSection('is_featured');
        $popularProducts = $this->productSection('is_popular');
        $bestsellerProducts = $this->productSection('is_bestseller');

        $catalogs = Catalog::query()->active()->ordered()->limit(3)->get();
        $galleryItems = GalleryItem::query()->active()->ordered()->limit(6)->get();
        $partners = Partner::query()->active()->ordered()->limit(8)->get();
        $faqs = Faq::query()->active()->ordered()->limit(5)->get();

        return view('public.home', [
            'banners' => $banners,
            'categories' => $categories,
            'featuredProducts' => $featuredProducts,
            'popularProducts' => $popularProducts,
            'bestsellerProducts' => $bestsellerProducts,
            'catalogs' => $catalogs,
            'galleryItems' => $galleryItems,
            'partners' => $partners,
            'faqs' => $faqs,
            'whatsappUrl' => WhatsApp::generalLink(),
        ]);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, Product>
     */
    private function productSection(string $flagColumn)
    {
        return Product::query()
            ->publiclyVisible()
            ->where($flagColumn, true)
            ->with([
                'category:id,name,slug',
                'primaryImage:id,product_id,image_path,alt_text,is_primary',
            ])
            ->ordered()
            ->limit(4)
            ->get();
    }
}
