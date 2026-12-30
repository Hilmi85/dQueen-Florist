<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use App\Support\PriceFormatter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->admin = User::factory()->create();
        $this->category = Category::query()->create([
            'name' => 'Buket Bunga',
            'slug' => 'buket-bunga',
            'is_active' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'category_id' => (string) $this->category->id,
            'name' => 'Buket Mawar Pink',
            'slug' => '',
            'description' => 'Rangkaian mawar segar.',
            'price_type' => 'fixed',
            'price' => '150000.50',
            'is_available' => '1',
            'is_featured' => '1',
            'is_popular' => '0',
            'is_bestseller' => '0',
            'is_active' => '1',
            'sort_order' => '2',
            'meta_title' => 'Judul Meta',
            'meta_description' => 'Deskripsi Meta',
        ], $overrides);
    }

    public function test_product_routes_require_authentication(): void
    {
        $product = Product::query()->create([
            'category_id' => $this->category->id,
            'name' => 'Produk Auth',
            'slug' => 'produk-auth',
        ]);

        $image = ProductImage::query()->create([
            'product_id' => $product->id,
            'image_path' => 'products/auth.jpg',
            'is_primary' => true,
            'sort_order' => 1,
        ]);

        $this->get(route('admin.products.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.products.create'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.products.edit', $product))->assertRedirect(route('admin.login'));
        $this->post(route('admin.products.store'), ['name' => 'X'])->assertRedirect(route('admin.login'));
        $this->put(route('admin.products.update', $product), ['name' => 'X'])->assertRedirect(route('admin.login'));
        $this->delete(route('admin.products.destroy', $product))->assertRedirect(route('admin.login'));
        $this->patch(route('admin.products.images.update', [$product, $image]), ['alt_text' => 'X'])->assertRedirect(route('admin.login'));
        $this->patch(route('admin.products.images.primary', [$product, $image]))->assertRedirect(route('admin.login'));
        $this->delete(route('admin.products.images.destroy', [$product, $image]))->assertRedirect(route('admin.login'));
    }

    public function test_index_displays_products_with_filters_sort_and_eager_loading(): void
    {
        $this->withoutVite();

        $secondCategory = Category::query()->create([
            'name' => 'Papan Bunga',
            'slug' => 'papan-bunga',
            'is_active' => true,
        ]);

        Product::query()->create([
            'category_id' => $this->category->id,
            'name' => 'Alpha Mawar',
            'slug' => 'alpha-mawar',
            'price_type' => 'fixed',
            'price' => '100000',
            'is_active' => true,
            'is_available' => true,
            'is_featured' => true,
            'sort_order' => 2,
        ]);

        Product::query()->create([
            'category_id' => $secondCategory->id,
            'name' => 'Zeta Anggrek',
            'slug' => 'zeta-anggrek',
            'price_type' => 'starting_from',
            'price' => '200000',
            'is_active' => false,
            'is_available' => false,
            'is_popular' => true,
            'is_bestseller' => true,
            'sort_order' => 1,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.products.index'));

        $response->assertOk();
        $response->assertSee('Alpha Mawar');
        $response->assertSee('Zeta Anggrek');
        $response->assertSee('data-lucide="plus"', false);

        $products = $response->viewData('products');
        $this->assertTrue($products->first()->relationLoaded('category'));
        $this->assertTrue($products->first()->relationLoaded('primaryImage'));

        $searchByName = $this->get(route('admin.products.index', ['search' => 'Alpha']))->viewData('products')->pluck('slug')->all();
        $this->assertSame(['alpha-mawar'], $searchByName);

        $searchBySlug = $this->get(route('admin.products.index', ['search' => 'zeta-anggrek']))->viewData('products')->pluck('slug')->all();
        $this->assertSame(['zeta-anggrek'], $searchBySlug);

        $byCategory = $this->get(route('admin.products.index', ['category_id' => $secondCategory->id]))->viewData('products')->pluck('slug')->all();
        $this->assertSame(['zeta-anggrek'], $byCategory);

        $inactive = $this->get(route('admin.products.index', ['status' => 'inactive']))->viewData('products')->pluck('slug')->all();
        $this->assertSame(['zeta-anggrek'], $inactive);

        $unavailable = $this->get(route('admin.products.index', ['availability' => 'unavailable']))->viewData('products')->pluck('slug')->all();
        $this->assertSame(['zeta-anggrek'], $unavailable);

        $featured = $this->get(route('admin.products.index', ['flag' => 'featured']))->viewData('products')->pluck('slug')->all();
        $this->assertSame(['alpha-mawar'], $featured);

        $bestseller = $this->get(route('admin.products.index', ['flag' => 'bestseller']))->viewData('products')->pluck('slug')->all();
        $this->assertSame(['zeta-anggrek'], $bestseller);

        $sortedByPrice = $this->get(route('admin.products.index', ['sort' => 'price', 'direction' => 'desc']))->viewData('products')->pluck('slug')->all();
        $this->assertSame(['zeta-anggrek', 'alpha-mawar'], $sortedByPrice);
    }

    public function test_index_paginates_ten_products_per_page(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            Product::query()->create([
                'category_id' => $this->category->id,
                'name' => sprintf('Produk %02d', $i),
                'slug' => sprintf('produk-%02d', $i),
                'sort_order' => $i,
            ]);
        }

        $pageOne = $this->actingAs($this->admin)->get(route('admin.products.index'))->viewData('products');
        $this->assertSame(12, $pageOne->total());
        $this->assertCount(10, $pageOne->items());
        $this->assertSame(2, $pageOne->lastPage());

        $pageTwo = $this->get(route('admin.products.index', ['page' => 2]))->viewData('products');
        $this->assertCount(2, $pageTwo->items());
    }

    public function test_create_and_edit_pages_render_product_form_and_existing_images(): void
    {
        $this->withoutVite();

        $this->actingAs($this->admin)
            ->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee('Tambah Produk')
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="images[]"', false)
            ->assertSee('name="price_type"', false);

        Storage::disk('public')->put('products/edit.jpg', 'image');

        $product = Product::query()->create([
            'category_id' => $this->category->id,
            'name' => 'Produk Edit',
            'slug' => 'produk-edit',
            'price_type' => 'starting_from',
            'price' => '75000',
        ]);

        ProductImage::query()->create([
            'product_id' => $product->id,
            'image_path' => 'products/edit.jpg',
            'alt_text' => 'Alt gambar lama',
            'is_primary' => true,
            'sort_order' => 1,
        ]);

        $this->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('Edit Produk')
            ->assertSee('Produk Edit')
            ->assertSee('Gambar Utama')
            ->assertSee('Alt gambar lama')
            ->assertSee('value="75000.00"', false);
    }

    public function test_admin_can_store_product_with_auto_slug_and_multiple_images(): void
    {
        $firstImage = UploadedFile::fake()->image('Mawar Pertama.jpg', 800, 600);
        $secondImage = UploadedFile::fake()->image('Mawar Kedua.png', 600, 600);

        $response = $this->actingAs($this->admin)->post(route('admin.products.store'), $this->payload([
            'images' => [$firstImage, $secondImage],
        ]));

        $response->assertRedirect(route('admin.products.index'));
        $response->assertSessionHas('success', 'Produk berhasil ditambahkan.');

        $product = Product::query()->firstOrFail();
        $this->assertSame('buket-mawar-pink', $product->slug);
        $this->assertSame('Rangkaian mawar segar.', $product->description);
        $this->assertSame('150000.50', $product->price);
        $this->assertSame('fixed', $product->price_type);
        $this->assertSame('Rp 150.000,50', $product->formatted_price);
        $this->assertTrue($product->is_available);
        $this->assertTrue($product->is_featured);
        $this->assertFalse($product->is_popular);
        $this->assertFalse($product->is_bestseller);
        $this->assertTrue($product->is_active);
        $this->assertSame(2, $product->sort_order);
        $this->assertSame('Judul Meta', $product->meta_title);
        $this->assertSame('Deskripsi Meta', $product->meta_description);

        $images = $product->images()->get();
        $this->assertCount(2, $images);
        $this->assertTrue($images[0]->is_primary);
        $this->assertFalse($images[1]->is_primary);
        $this->assertSame([1, 2], $images->pluck('sort_order')->all());
        $this->assertSame('Buket Mawar Pink', $images[0]->alt_text);
        $this->assertSame(1, ProductImage::query()->where('product_id', $product->id)->where('is_primary', true)->count());

        foreach ($images as $image) {
            $this->assertStringStartsWith('products/', $image->image_path);
            $this->assertStringNotContainsString('Mawar', $image->image_path);
            Storage::disk('public')->assertExists($image->image_path);
        }
    }

    public function test_admin_can_store_product_with_contact_and_starting_from_price_types(): void
    {
        $this->actingAs($this->admin)->post(route('admin.products.store'), $this->payload([
            'name' => 'Konsultasi Bunga',
            'slug' => 'Konsultasi Bunga',
            'price_type' => 'contact',
            'price' => '999999',
        ]))->assertRedirect(route('admin.products.index'));

        $contactProduct = Product::query()->where('slug', 'konsultasi-bunga')->firstOrFail();
        $this->assertNull($contactProduct->price);
        $this->assertSame('Hubungi Kami', $contactProduct->formatted_price);
        $this->assertSame('Hubungi Kami', $contactProduct->price_type_label);
        $this->assertSame(0, $contactProduct->images()->count());

        $this->post(route('admin.products.store'), $this->payload([
            'name' => 'Dekorasi Mulai',
            'slug' => 'dekorasi-mulai',
            'price_type' => 'starting_from',
            'price' => '75000',
            'is_featured' => '0',
            'sort_order' => '0',
        ]))->assertRedirect(route('admin.products.index'));

        $startingProduct = Product::query()->where('slug', 'dekorasi-mulai')->firstOrFail();
        $this->assertSame('75000.00', $startingProduct->price);
        $this->assertSame('Mulai Rp 75.000', $startingProduct->formatted_price);
        $this->assertSame('Mulai Dari', $startingProduct->price_type_label);
    }

    public function test_price_formatter_handles_all_price_types(): void
    {
        $this->assertSame('Rp 150.000', PriceFormatter::format(150000, 'fixed'));
        $this->assertSame('Rp 150.000,50', PriceFormatter::format(150000.50, 'fixed'));
        $this->assertSame('Mulai Rp 75.000', PriceFormatter::format(75000, 'starting_from'));
        $this->assertSame('Mulai Rp 75.000,25', PriceFormatter::format('75000.25', 'starting_from'));
        $this->assertSame('Hubungi Kami', PriceFormatter::format(75000, 'contact'));
        $this->assertSame('Hubungi Kami', PriceFormatter::format(null, 'fixed'));
        $this->assertSame('Harga Tetap', PriceFormatter::label('fixed'));
        $this->assertSame('Mulai Dari', PriceFormatter::label('starting_from'));
        $this->assertSame('Hubungi Kami', PriceFormatter::label('contact'));
        $this->assertSame('Harga Tetap', PriceFormatter::label('tidak-dikenal'));
    }

    public function test_store_validation_rejects_invalid_fields_and_deleted_category(): void
    {
        Product::query()->create([
            'category_id' => $this->category->id,
            'name' => 'Sudah Ada',
            'slug' => 'buket-mawar-pink',
        ]);

        $this->actingAs($this->admin)
            ->from(route('admin.products.create'))
            ->post(route('admin.products.store'), $this->payload([
                'category_id' => '',
                'name' => '',
                'slug' => '',
                'price_type' => 'gratis',
                'price' => '-100',
                'sort_order' => '-1',
            ]))
            ->assertSessionHasErrors(['category_id', 'name', 'price_type', 'price', 'sort_order']);

        $this->from(route('admin.products.create'))
            ->post(route('admin.products.store'), $this->payload(['price' => '']))
            ->assertSessionHasErrors(['price']);

        $this->from(route('admin.products.create'))
            ->post(route('admin.products.store'), $this->payload(['slug' => 'buket-mawar-pink']))
            ->assertSessionHasErrors(['slug']);

        $this->from(route('admin.products.create'))
            ->post(route('admin.products.store'), $this->payload([
                'price_type' => 'starting_from',
                'price' => '-5',
            ]))
            ->assertSessionHasErrors(['price']);

        $this->from(route('admin.products.create'))
            ->post(route('admin.products.store'), $this->payload(['price' => '1000.123']))
            ->assertSessionHasErrors(['price']);

        $deletedCategory = Category::query()->create(['name' => 'Dihapus', 'slug' => 'dihapus']);
        $deletedCategory->delete();

        $this->from(route('admin.products.create'))
            ->post(route('admin.products.store'), $this->payload([
                'category_id' => (string) $deletedCategory->id,
                'name' => 'Produk Kategori Terhapus',
                'slug' => '',
            ]))
            ->assertSessionHasErrors(['category_id']);

        $this->assertSame(1, Product::query()->count());
    }

    public function test_store_validation_rejects_invalid_or_too_many_images(): void
    {
        $pdf = UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf');

        $this->actingAs($this->admin)
            ->from(route('admin.products.create'))
            ->post(route('admin.products.store'), $this->payload(['images' => [$pdf]]))
            ->assertSessionHasErrors(['images.0']);

        $oversized = UploadedFile::fake()->image('besar.jpg')->size(3000);

        $this->from(route('admin.products.create'))
            ->post(route('admin.products.store'), $this->payload(['images' => [$oversized]]))
            ->assertSessionHasErrors(['images.0']);

        $tooMany = [];
        for ($i = 1; $i <= 9; $i++) {
            $tooMany[] = UploadedFile::fake()->image(sprintf('gambar-%02d.jpg', $i));
        }

        $this->from(route('admin.products.create'))
            ->post(route('admin.products.store'), $this->payload(['images' => $tooMany]))
            ->assertSessionHasErrors(['images']);

        $this->assertSame(0, Product::query()->count());
    }

    public function test_admin_can_update_product_and_add_images_without_losing_existing_primary(): void
    {
        Storage::disk('public')->put('products/lama.jpg', 'old-image');

        $product = Product::query()->create([
            'category_id' => $this->category->id,
            'name' => 'Produk Lama',
            'slug' => 'produk-lama',
            'price_type' => 'fixed',
            'price' => '100000',
        ]);

        $existingImage = ProductImage::query()->create([
            'product_id' => $product->id,
            'image_path' => 'products/lama.jpg',
            'alt_text' => 'Gambar Lama',
            'is_primary' => true,
            'sort_order' => 1,
        ]);

        $newImage = UploadedFile::fake()->image('baru.webp', 600, 600);

        $response = $this->actingAs($this->admin)->put(route('admin.products.update', $product), $this->payload([
            'name' => 'Produk Baru',
            'slug' => 'produk-lama',
            'price_type' => 'starting_from',
            'price' => '125000',
            'is_featured' => '0',
            'is_popular' => '1',
            'is_bestseller' => '1',
            'is_available' => '0',
            'is_active' => '0',
            'sort_order' => '7',
            'images' => [$newImage],
        ]));

        $response->assertRedirect(route('admin.products.index'));
        $response->assertSessionHas('success', 'Produk berhasil diperbarui.');

        $product->refresh();
        $this->assertSame('Produk Baru', $product->name);
        $this->assertSame('produk-lama', $product->slug);
        $this->assertSame('starting_from', $product->price_type);
        $this->assertSame('125000.00', $product->price);
        $this->assertSame('Mulai Rp 125.000', $product->formatted_price);
        $this->assertFalse($product->is_featured);
        $this->assertTrue($product->is_popular);
        $this->assertTrue($product->is_bestseller);
        $this->assertFalse($product->is_available);
        $this->assertFalse($product->is_active);
        $this->assertSame(7, $product->sort_order);

        $images = $product->images()->get();
        $this->assertCount(2, $images);
        $this->assertTrue($existingImage->fresh()->is_primary);
        $this->assertSame(1, ProductImage::query()->where('product_id', $product->id)->where('is_primary', true)->count());
        $newRecord = $images->firstWhere('id', '!=', $existingImage->id);
        $this->assertNotNull($newRecord);
        $this->assertFalse($newRecord->is_primary);
        $this->assertSame(2, $newRecord->sort_order);
        Storage::disk('public')->assertExists('products/lama.jpg');
        Storage::disk('public')->assertExists($newRecord->image_path);
    }

    public function test_update_validation_rejects_duplicate_slug_and_exceeding_image_limit(): void
    {
        Product::query()->create([
            'category_id' => $this->category->id,
            'name' => 'Produk Satu',
            'slug' => 'produk-satu',
        ]);

        $product = Product::query()->create([
            'category_id' => $this->category->id,
            'name' => 'Produk Dua',
            'slug' => 'produk-dua',
        ]);

        $this->actingAs($this->admin)
            ->from(route('admin.products.edit', $product))
            ->put(route('admin.products.update', $product), $this->payload([
                'name' => 'Produk Dua',
                'slug' => 'produk-satu',
            ]))
            ->assertSessionHasErrors(['slug']);

        $this->assertSame('produk-dua', $product->fresh()->slug);

        for ($i = 1; $i <= 8; $i++) {
            ProductImage::query()->create([
                'product_id' => $product->id,
                'image_path' => 'products/'.$i.'.jpg',
                'is_primary' => $i === 1,
                'sort_order' => $i,
            ]);
        }

        $this->from(route('admin.products.edit', $product))
            ->put(route('admin.products.update', $product), $this->payload([
                'name' => 'Produk Dua',
                'slug' => 'produk-dua',
                'images' => [UploadedFile::fake()->image('tambahan.jpg')],
            ]))
            ->assertSessionHasErrors(['images']);

        $this->assertSame(8, $product->images()->count());
    }

    public function test_admin_can_update_image_metadata_and_set_primary_image(): void
    {
        Storage::disk('public')->put('products/satu.jpg', '1');
        Storage::disk('public')->put('products/dua.jpg', '2');

        $product = Product::query()->create([
            'category_id' => $this->category->id,
            'name' => 'Produk Gambar',
            'slug' => 'produk-gambar',
        ]);

        $first = ProductImage::query()->create([
            'product_id' => $product->id,
            'image_path' => 'products/satu.jpg',
            'alt_text' => 'Satu',
            'is_primary' => true,
            'sort_order' => 1,
        ]);

        $second = ProductImage::query()->create([
            'product_id' => $product->id,
            'image_path' => 'products/dua.jpg',
            'alt_text' => 'Dua',
            'is_primary' => false,
            'sort_order' => 2,
        ]);

        $this->actingAs($this->admin)
            ->patch(route('admin.products.images.update', [$product, $second]), [
                'alt_text' => 'Alt Diperbarui',
                'sort_order' => '0',
            ])
            ->assertRedirect(route('admin.products.edit', $product))
            ->assertSessionHas('success', 'Detail gambar produk berhasil diperbarui.');

        $second->refresh();
        $this->assertSame('Alt Diperbarui', $second->alt_text);
        $this->assertSame(0, $second->sort_order);
        $this->assertFalse($second->is_primary);

        $this->patch(route('admin.products.images.update', [$product, $second]), [
            'alt_text' => str_repeat('a', 256),
            'sort_order' => '-1',
        ])->assertSessionHasErrors(['alt_text', 'sort_order']);

        $this->patch(route('admin.products.images.primary', [$product, $second]))
            ->assertRedirect(route('admin.products.edit', $product))
            ->assertSessionHas('success', 'Gambar utama produk berhasil diperbarui.');

        $this->assertFalse($first->fresh()->is_primary);
        $this->assertTrue($second->fresh()->is_primary);
        $this->assertSame(1, ProductImage::query()->where('product_id', $product->id)->where('is_primary', true)->count());
    }

    public function test_deleting_primary_image_promotes_next_image_and_deletes_file(): void
    {
        Storage::disk('public')->put('products/satu.jpg', '1');
        Storage::disk('public')->put('products/dua.jpg', '2');

        $product = Product::query()->create([
            'category_id' => $this->category->id,
            'name' => 'Produk Hapus Gambar',
            'slug' => 'produk-hapus-gambar',
        ]);

        $first = ProductImage::query()->create([
            'product_id' => $product->id,
            'image_path' => 'products/satu.jpg',
            'is_primary' => true,
            'sort_order' => 1,
        ]);

        $second = ProductImage::query()->create([
            'product_id' => $product->id,
            'image_path' => 'products/dua.jpg',
            'is_primary' => false,
            'sort_order' => 2,
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.products.images.destroy', [$product, $first]))
            ->assertRedirect(route('admin.products.edit', $product))
            ->assertSessionHas('success', 'Gambar produk berhasil dihapus.');

        $this->assertDatabaseMissing('product_images', ['id' => $first->id]);
        Storage::disk('public')->assertMissing('products/satu.jpg');
        $this->assertTrue($second->fresh()->is_primary);

        $this->delete(route('admin.products.images.destroy', [$product, $second]))
            ->assertRedirect(route('admin.products.edit', $product));

        $this->assertDatabaseMissing('product_images', ['id' => $second->id]);
        Storage::disk('public')->assertMissing('products/dua.jpg');
        $this->assertSame(0, ProductImage::query()->where('product_id', $product->id)->count());
    }

    public function test_image_actions_reject_image_owned_by_another_product(): void
    {
        Storage::disk('public')->put('products/milik-satu.jpg', '1');

        $firstProduct = Product::query()->create([
            'category_id' => $this->category->id,
            'name' => 'Produk Pertama',
            'slug' => 'produk-pertama',
        ]);

        $secondProduct = Product::query()->create([
            'category_id' => $this->category->id,
            'name' => 'Produk Kedua',
            'slug' => 'produk-kedua',
        ]);

        $image = ProductImage::query()->create([
            'product_id' => $firstProduct->id,
            'image_path' => 'products/milik-satu.jpg',
            'is_primary' => true,
            'sort_order' => 1,
        ]);

        $this->actingAs($this->admin)
            ->patch(route('admin.products.images.update', [$secondProduct, $image]), ['alt_text' => 'X'])
            ->assertNotFound();

        $this->patch(route('admin.products.images.primary', [$secondProduct, $image]))->assertNotFound();
        $this->delete(route('admin.products.images.destroy', [$secondProduct, $image]))->assertNotFound();

        $this->assertDatabaseHas('product_images', ['id' => $image->id, 'product_id' => $firstProduct->id]);
        Storage::disk('public')->assertExists('products/milik-satu.jpg');
    }

    public function test_product_destroy_soft_deletes_and_force_delete_cleans_all_images(): void
    {
        Storage::disk('public')->put('products/a.jpg', 'a');
        Storage::disk('public')->put('products/b.jpg', 'b');

        $product = Product::query()->create([
            'category_id' => $this->category->id,
            'name' => 'Produk Dihapus',
            'slug' => 'produk-dihapus',
        ]);

        ProductImage::query()->create([
            'product_id' => $product->id,
            'image_path' => 'products/a.jpg',
            'is_primary' => true,
            'sort_order' => 1,
        ]);

        ProductImage::query()->create([
            'product_id' => $product->id,
            'image_path' => 'products/b.jpg',
            'is_primary' => false,
            'sort_order' => 2,
        ]);

        $response = $this->actingAs($this->admin)->delete(route('admin.products.destroy', $product));

        $response->assertRedirect(route('admin.products.index'));
        $response->assertSessionHas('success', 'Produk berhasil dihapus.');
        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->assertSame(2, ProductImage::query()->where('product_id', $product->id)->count());
        Storage::disk('public')->assertExists('products/a.jpg');
        Storage::disk('public')->assertExists('products/b.jpg');

        $product->refresh();
        $product->forceDelete();

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertSame(0, ProductImage::query()->where('product_id', $product->id)->count());
        Storage::disk('public')->assertMissing('products/a.jpg');
        Storage::disk('public')->assertMissing('products/b.jpg');
    }
}
