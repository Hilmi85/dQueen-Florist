<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Support\SafeStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'category_id' => trim((string) $request->query('category_id', '')),
            'status' => (string) $request->query('status', ''),
            'availability' => (string) $request->query('availability', ''),
            'flag' => (string) $request->query('flag', ''),
            'sort' => (string) $request->query('sort', 'sort_order'),
            'direction' => (string) $request->query('direction', 'asc'),
        ];

        $allowedSorts = ['name', 'price', 'sort_order', 'created_at'];
        $sort = in_array($filters['sort'], $allowedSorts, true) ? $filters['sort'] : 'sort_order';
        $direction = in_array($filters['direction'], ['asc', 'desc'], true) ? $filters['direction'] : 'asc';
        $filters['sort'] = $sort;
        $filters['direction'] = $direction;

        $flagColumns = [
            'featured' => 'is_featured',
            'popular' => 'is_popular',
            'bestseller' => 'is_bestseller',
            'available' => 'is_available',
        ];

        $products = Product::query()
            ->with(['category:id,name', 'primaryImage:id,product_id,image_path,alt_text,is_primary'])
            ->when($filters['search'] !== '', function ($query) use ($filters) {
                $search = $filters['search'];
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%");
                });
            })
            ->when(ctype_digit($filters['category_id']), function ($query) use ($filters) {
                $query->where('category_id', (int) $filters['category_id']);
            })
            ->when(in_array($filters['status'], ['active', 'inactive'], true), function ($query) use ($filters) {
                $query->where('is_active', $filters['status'] === 'active');
            })
            ->when(in_array($filters['availability'], ['available', 'unavailable'], true), function ($query) use ($filters) {
                $query->where('is_available', $filters['availability'] === 'available');
            })
            ->when(isset($flagColumns[$filters['flag']]), function ($query) use ($filters, $flagColumns) {
                $query->where($flagColumns[$filters['flag']], true);
            })
            ->when($sort === 'sort_order', function ($query) use ($direction) {
                $query->orderBy('sort_order', $direction)->orderBy('name');
            }, function ($query) use ($sort, $direction) {
                $query->orderBy($sort, $direction);
            })
            ->paginate(10)
            ->withQueryString();

        $categories = Category::query()->orderBy('name')->get(['id', 'name']);

        return view('admin.products.index', [
            'products' => $products,
            'categories' => $categories,
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        $categories = Category::query()->orderBy('name')->get(['id', 'name']);

        return view('admin.products.create', ['categories' => $categories]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $data = $this->productData($request);
        $files = $request->file('images', []);
        $storedPaths = [];

        try {
            DB::transaction(function () use ($data, $files, &$storedPaths) {
                $product = Product::query()->create($data);
                $this->attachImages($product, $files, $storedPaths);
            });
        } catch (Throwable $exception) {
            foreach ($storedPaths as $path) {
                SafeStorage::delete('public', $path, 'products');
            }

            throw $exception;
        }

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(Product $product): View
    {
        $product->load(['images', 'category:id,name']);
        $categories = Category::query()->orderBy('name')->get(['id', 'name']);

        return view('admin.products.edit', [
            'product' => $product,
            'categories' => $categories,
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $data = $this->productData($request);
        $files = $request->file('images', []);
        $storedPaths = [];

        try {
            DB::transaction(function () use ($product, $data, $files, &$storedPaths) {
                $product->update($data);
                $this->attachImages($product, $files, $storedPaths);
                $this->ensurePrimaryImage($product);
            });
        } catch (Throwable $exception) {
            foreach ($storedPaths as $path) {
                SafeStorage::delete('public', $path, 'products');
            }

            throw $exception;
        }

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Produk berhasil dihapus.');
    }

    public function updateImage(Request $request, Product $product, ProductImage $image): RedirectResponse
    {
        $this->ensureImageBelongsToProduct($product, $image);

        $validated = $request->validate([
            'alt_text' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999999'],
        ], [
            'alt_text.max' => 'Alt text maksimal 255 karakter.',
            'sort_order.integer' => 'Urutan harus berupa angka bulat.',
            'sort_order.min' => 'Urutan tidak boleh kurang dari 0.',
        ]);

        $image->update([
            'alt_text' => filled($validated['alt_text'] ?? null) ? trim((string) $validated['alt_text']) : null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('success', 'Detail gambar produk berhasil diperbarui.');
    }

    public function setPrimaryImage(Product $product, ProductImage $image): RedirectResponse
    {
        $this->ensureImageBelongsToProduct($product, $image);

        DB::transaction(function () use ($product, $image) {
            ProductImage::query()->where('product_id', $product->id)->update(['is_primary' => false]);
            $image->update(['is_primary' => true]);
        });

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('success', 'Gambar utama produk berhasil diperbarui.');
    }

    public function destroyImage(Product $product, ProductImage $image): RedirectResponse
    {
        $this->ensureImageBelongsToProduct($product, $image);

        $wasPrimary = $image->is_primary;
        $image->delete();

        if ($wasPrimary) {
            $next = ProductImage::query()
                ->where('product_id', $product->id)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->first();

            if ($next) {
                $next->update(['is_primary' => true]);
            }
        }

        $this->ensurePrimaryImage($product);

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('success', 'Gambar produk berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function productData(StoreProductRequest|UpdateProductRequest $request): array
    {
        $data = $request->validated();
        unset($data['images'], $data['image_alts']);

        $data['price_type'] = (string) $data['price_type'];
        $data['price'] = $data['price_type'] === 'contact' ? null : $data['price'];
        $data['is_available'] = $request->boolean('is_available');
        $data['is_featured'] = $request->boolean('is_featured');
        $data['is_popular'] = $request->boolean('is_popular');
        $data['is_bestseller'] = $request->boolean('is_bestseller');
        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) $data['sort_order'];

        return $data;
    }

    /**
     * @param  array<int, \Illuminate\Http\UploadedFile>  $files
     * @param  array<int, string>  $storedPaths
     */
    private function attachImages(Product $product, array $files, array &$storedPaths): void
    {
        if ($files === []) {
            return;
        }

        $hasPrimary = ProductImage::query()
            ->where('product_id', $product->id)
            ->where('is_primary', true)
            ->exists();

        $nextSort = ((int) ProductImage::query()->where('product_id', $product->id)->max('sort_order')) + 1;

        foreach (array_values($files) as $index => $file) {
            $path = $file->store('products', 'public');
            $storedPaths[] = $path;

            ProductImage::query()->create([
                'product_id' => $product->id,
                'image_path' => $path,
                'alt_text' => $product->name,
                'is_primary' => ! $hasPrimary,
                'sort_order' => $nextSort + $index,
            ]);

            $hasPrimary = true;
        }
    }

    private function ensurePrimaryImage(Product $product): void
    {
        $images = ProductImage::query()
            ->where('product_id', $product->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($images->isEmpty()) {
            return;
        }

        $primaries = $images->where('is_primary', true);

        if ($primaries->count() === 1) {
            return;
        }

        ProductImage::query()->where('product_id', $product->id)->update(['is_primary' => false]);

        $target = $primaries->first() ?? $images->first();
        $target->update(['is_primary' => true]);
    }

    private function ensureImageBelongsToProduct(Product $product, ProductImage $image): void
    {
        abort_unless($image->product_id === $product->id, 404);
    }
}
