<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Catalog;
use App\Models\Category;
use App\Models\Faq;
use App\Models\GalleryItem;
use App\Models\Partner;
use App\Models\Product;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $summaryCards = [
            [
                'label' => 'Kategori',
                'total' => Category::query()->count(),
                'active' => Category::query()->active()->count(),
                'icon' => 'tags',
                'route' => 'admin.categories.index',
                'unit' => 'kategori',
            ],
            [
                'label' => 'Produk',
                'total' => Product::query()->count(),
                'active' => Product::query()->active()->count(),
                'icon' => 'package',
                'route' => 'admin.products.index',
                'unit' => 'produk',
            ],
            [
                'label' => 'Katalog',
                'total' => Catalog::query()->count(),
                'active' => Catalog::query()->active()->count(),
                'icon' => 'book-open',
                'route' => 'admin.catalogs.index',
                'unit' => 'katalog',
            ],
            [
                'label' => 'Banner',
                'total' => Banner::query()->count(),
                'active' => Banner::query()->active()->count(),
                'icon' => 'image',
                'route' => 'admin.banners.index',
                'unit' => 'banner',
            ],
            [
                'label' => 'Galeri',
                'total' => GalleryItem::query()->count(),
                'active' => GalleryItem::query()->active()->count(),
                'icon' => 'images',
                'route' => 'admin.gallery.index',
                'unit' => 'foto',
            ],
            [
                'label' => 'Mitra',
                'total' => Partner::query()->count(),
                'active' => Partner::query()->active()->count(),
                'icon' => 'handshake',
                'route' => 'admin.partners.index',
                'unit' => 'mitra',
            ],
            [
                'label' => 'FAQ',
                'total' => Faq::query()->count(),
                'active' => Faq::query()->active()->count(),
                'icon' => 'circle-help',
                'route' => 'admin.faqs.index',
                'unit' => 'pertanyaan',
            ],
        ];

        $productSummary = [
            'available' => Product::query()->available()->count(),
            'unavailable' => Product::query()->where('is_available', false)->count(),
            'featured' => Product::query()->featured()->count(),
            'popular' => Product::query()->popular()->count(),
            'bestseller' => Product::query()->bestseller()->count(),
        ];

        $recentProducts = Product::query()
            ->with(['category:id,name', 'primaryImage:id,product_id,image_path,alt_text,is_primary'])
            ->latest()
            ->limit(5)
            ->get();

        return view('admin.dashboard.index', [
            'summaryCards' => $summaryCards,
            'productSummary' => $productSummary,
            'recentProducts' => $recentProducts,
        ]);
    }
}
