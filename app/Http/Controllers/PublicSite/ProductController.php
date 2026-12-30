<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Support\WhatsApp;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'category' => trim((string) $request->query('category', '')),
            'availability' => (string) $request->query('availability', ''),
            'flag' => (string) $request->query('flag', ''),
            'sort' => (string) $request->query('sort', 'default'),
        ];

        if (! in_array($filters['availability'], ['available', 'unavailable'], true)) {
            $filters['availability'] = '';
        }

        if (! in_array($filters['flag'], ['featured', 'popular', 'bestseller'], true)) {
            $filters['flag'] = '';
        }

        $allowedSorts = ['default', 'newest', 'name_asc', 'name_desc', 'price_asc', 'price_desc'];

        if (! in_array($filters['sort'], $allowedSorts, true)) {
            $filters['sort'] = 'default';
        }

        $categories = Category::query()->active()->ordered()->get(['id', 'name', 'slug']);

        $products = Product::query()
            ->publiclyVisible()
            ->with([
                'category:id,name,slug',
                'primaryImage:id,product_id,image_path,alt_text,is_primary',
            ])
            ->when($filters['search'] !== '', function ($query) use ($filters) {
                $search = $filters['search'];

                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('name', 'like', '%'.$search.'%')
                        ->orWhere('description', 'like', '%'.$search.'%');
                });
            })
            ->when(ctype_digit($filters['category']), function ($query) use ($filters) {
                $query->where('category_id', (int) $filters['category']);
            })
            ->when($filters['availability'] !== '', function ($query) use ($filters) {
                $query->where('is_available', $filters['availability'] === 'available');
            })
            ->when($filters['flag'] !== '', function ($query) use ($filters) {
                $query->where('is_'.$filters['flag'], true);
            })
            ->when($filters['sort'] === 'default', fn ($query) => $query->ordered())
            ->when($filters['sort'] === 'newest', fn ($query) => $query->orderByDesc('created_at')->orderByDesc('id'))
            ->when($filters['sort'] === 'name_asc', fn ($query) => $query->orderBy('name'))
            ->when($filters['sort'] === 'name_desc', fn ($query) => $query->orderByDesc('name'))
            ->when($filters['sort'] === 'price_asc', fn ($query) => $query->orderByRaw('price IS NULL')->orderBy('price'))
            ->when($filters['sort'] === 'price_desc', fn ($query) => $query->orderByRaw('price IS NULL')->orderByDesc('price'))
            ->paginate(9)
            ->withQueryString();

        return view('public.products.index', [
            'products' => $products,
            'categories' => $categories,
            'filters' => $filters,
        ]);
    }

    public function show(string $slug): View
    {
        $product = Product::query()
            ->publiclyVisible()
            ->where('slug', $slug)
            ->with([
                'category:id,name,slug',
                'images:id,product_id,image_path,alt_text,is_primary,sort_order',
            ])
            ->firstOrFail();

        $images = $product->images
            ->sortBy([
                ['is_primary', 'desc'],
                ['sort_order', 'asc'],
                ['id', 'asc'],
            ])
            ->values();

        return view('public.products.show', [
            'product' => $product,
            'images' => $images,
            'whatsappUrl' => WhatsApp::productLink($product),
        ]);
    }
}
