<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = Category::query()
            ->active()
            ->ordered()
            ->withCount(['products' => fn (Builder $query) => $query->where('is_active', true)])
            ->get();

        return view('public.categories.index', [
            'categories' => $categories,
        ]);
    }

    public function show(Request $request, string $slug): View
    {
        $category = Category::query()
            ->active()
            ->where('slug', $slug)
            ->firstOrFail();

        $products = $category->products()
            ->where('is_active', true)
            ->with('primaryImage:id,product_id,image_path,alt_text,is_primary')
            ->ordered()
            ->paginate(9)
            ->withQueryString();

        $products->getCollection()->each(fn ($product) => $product->setRelation('category', $category));

        return view('public.categories.show', [
            'category' => $category,
            'products' => $products,
        ]);
    }
}
