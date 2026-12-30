<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->admin = User::factory()->create();
    }

    public function test_category_routes_require_authentication(): void
    {
        $category = Category::query()->create(['name' => 'Buket', 'slug' => 'buket']);

        $this->get(route('admin.categories.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.categories.create'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.categories.edit', $category))->assertRedirect(route('admin.login'));
        $this->post(route('admin.categories.store'), ['name' => 'X'])->assertRedirect(route('admin.login'));
        $this->put(route('admin.categories.update', $category), ['name' => 'X'])->assertRedirect(route('admin.login'));
        $this->delete(route('admin.categories.destroy', $category))->assertRedirect(route('admin.login'));
    }

    public function test_index_displays_categories_with_search_filter_sort_and_pagination(): void
    {
        $this->withoutVite();

        Category::query()->create(['name' => 'Zebra Bunga', 'slug' => 'zebra-bunga', 'is_active' => true, 'sort_order' => 2]);
        Category::query()->create(['name' => 'Anggrek', 'slug' => 'anggrek', 'is_active' => false, 'sort_order' => 1]);

        $response = $this->actingAs($this->admin)->get(route('admin.categories.index'));

        $response->assertOk();
        $response->assertSee('Zebra Bunga');
        $response->assertSee('Anggrek');
        $response->assertSee('data-lucide="plus"', false);

        $searchResponse = $this->get(route('admin.categories.index', ['search' => 'Zebra']));
        $searchIds = $searchResponse->viewData('categories')->pluck('id')->all();
        $this->assertSame([Category::query()->where('slug', 'zebra-bunga')->value('id')], $searchIds);

        $inactiveResponse = $this->get(route('admin.categories.index', ['status' => 'inactive']));
        $inactiveSlugs = $inactiveResponse->viewData('categories')->pluck('slug')->all();
        $this->assertSame(['anggrek'], $inactiveSlugs);

        $sortedResponse = $this->get(route('admin.categories.index', ['sort' => 'name', 'direction' => 'desc']));
        $sortedSlugs = $sortedResponse->viewData('categories')->pluck('slug')->all();
        $this->assertSame(['zebra-bunga', 'anggrek'], $sortedSlugs);
    }

    public function test_index_paginates_ten_categories_per_page(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            Category::query()->create([
                'name' => sprintf('Kategori %02d', $i),
                'slug' => sprintf('kategori-%02d', $i),
                'sort_order' => $i,
            ]);
        }

        $pageOne = $this->actingAs($this->admin)->get(route('admin.categories.index'))->viewData('categories');
        $this->assertSame(12, $pageOne->total());
        $this->assertCount(10, $pageOne->items());
        $this->assertSame(2, $pageOne->lastPage());

        $pageTwo = $this->get(route('admin.categories.index', ['page' => 2]))->viewData('categories');
        $this->assertCount(2, $pageTwo->items());
    }

    public function test_create_page_renders_form(): void
    {
        $this->withoutVite();

        $this->actingAs($this->admin)
            ->get(route('admin.categories.create'))
            ->assertOk()
            ->assertSee('Tambah Kategori')
            ->assertSee('enctype="multipart/form-data"', false);
    }

    public function test_admin_can_store_category_with_image_and_auto_slug(): void
    {
        $image = UploadedFile::fake()->image('Buket Mawar.jpg', 800, 600);

        $response = $this->actingAs($this->admin)->post(route('admin.categories.store'), [
            'name' => 'Buket Mawar Spesial',
            'description' => 'Rangkaian mawar segar.',
            'image' => $image,
            'is_active' => '1',
            'sort_order' => '3',
        ]);

        $response->assertRedirect(route('admin.categories.index'));
        $response->assertSessionHas('success', 'Kategori berhasil ditambahkan.');

        $category = Category::query()->firstOrFail();
        $this->assertSame('Buket Mawar Spesial', $category->name);
        $this->assertSame('buket-mawar-spesial', $category->slug);
        $this->assertSame('Rangkaian mawar segar.', $category->description);
        $this->assertTrue($category->is_active);
        $this->assertSame(3, $category->sort_order);
        $this->assertNotNull($category->image_path);
        $this->assertStringStartsWith('categories/', $category->image_path);
        $this->assertStringNotContainsString('Buket Mawar', $category->image_path);
        Storage::disk('public')->assertExists($category->image_path);
    }

    public function test_admin_can_store_category_with_explicit_slug_and_without_image(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.categories.store'), [
            'name' => 'Papan Bunga',
            'slug' => 'Papan Bunga Ucapan',
            'is_active' => '0',
            'sort_order' => '0',
        ]);

        $response->assertRedirect(route('admin.categories.index'));

        $category = Category::query()->firstOrFail();
        $this->assertSame('papan-bunga-ucapan', $category->slug);
        $this->assertFalse($category->is_active);
        $this->assertNull($category->image_path);
    }

    public function test_store_validation_rejects_missing_name_and_duplicate_slug(): void
    {
        Category::query()->create(['name' => 'Buket Bunga', 'slug' => 'buket-bunga']);

        $this->actingAs($this->admin)
            ->from(route('admin.categories.create'))
            ->post(route('admin.categories.store'), [
                'name' => '',
                'slug' => '',
                'sort_order' => '-1',
            ])
            ->assertSessionHasErrors(['name', 'sort_order']);

        $this->from(route('admin.categories.create'))
            ->post(route('admin.categories.store'), [
                'name' => 'Kategori Lain',
                'slug' => 'buket-bunga',
                'sort_order' => '0',
            ])
            ->assertSessionHasErrors(['slug']);

        $this->assertSame(1, Category::query()->count());
    }

    public function test_store_validation_rejects_invalid_and_oversized_images(): void
    {
        $pdf = UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf');

        $this->actingAs($this->admin)
            ->from(route('admin.categories.create'))
            ->post(route('admin.categories.store'), [
                'name' => 'Kategori PDF',
                'sort_order' => '0',
                'image' => $pdf,
            ])
            ->assertSessionHasErrors(['image']);

        $oversized = UploadedFile::fake()->image('besar.jpg')->size(3000);

        $this->from(route('admin.categories.create'))
            ->post(route('admin.categories.store'), [
                'name' => 'Kategori Besar',
                'sort_order' => '0',
                'image' => $oversized,
            ])
            ->assertSessionHasErrors(['image']);

        $this->assertSame(0, Category::query()->count());
    }

    public function test_admin_can_update_category_and_replace_image_safely(): void
    {
        Storage::disk('public')->put('categories/lama.jpg', 'old-image');

        $category = Category::query()->create([
            'name' => 'Kategori Lama',
            'slug' => 'kategori-lama',
            'description' => 'Lama',
            'image_path' => 'categories/lama.jpg',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $newImage = UploadedFile::fake()->image('baru.png', 600, 600);

        $response = $this->actingAs($this->admin)->put(route('admin.categories.update', $category), [
            'name' => 'Kategori Baru',
            'slug' => 'kategori-lama',
            'description' => 'Baru',
            'image' => $newImage,
            'is_active' => '1',
            'sort_order' => '5',
        ]);

        $response->assertRedirect(route('admin.categories.index'));
        $response->assertSessionHas('success', 'Kategori berhasil diperbarui.');

        $category->refresh();
        $this->assertSame('Kategori Baru', $category->name);
        $this->assertSame('kategori-lama', $category->slug);
        $this->assertSame('Baru', $category->description);
        $this->assertSame(5, $category->sort_order);
        $this->assertNotSame('categories/lama.jpg', $category->image_path);
        $this->assertStringStartsWith('categories/', $category->image_path);

        Storage::disk('public')->assertMissing('categories/lama.jpg');
        Storage::disk('public')->assertExists($category->image_path);
    }

    public function test_update_keeps_old_image_when_no_new_image_is_uploaded(): void
    {
        Storage::disk('public')->put('categories/tetap.jpg', 'image');

        $category = Category::query()->create([
            'name' => 'Kategori Tetap',
            'slug' => 'kategori-tetap',
            'image_path' => 'categories/tetap.jpg',
        ]);

        $this->actingAs($this->admin)->put(route('admin.categories.update', $category), [
            'name' => 'Kategori Diperbarui',
            'slug' => 'kategori-tetap',
            'is_active' => '0',
            'sort_order' => '0',
        ])->assertRedirect(route('admin.categories.index'));

        $category->refresh();
        $this->assertSame('Kategori Diperbarui', $category->name);
        $this->assertSame('categories/tetap.jpg', $category->image_path);
        $this->assertFalse($category->is_active);
        Storage::disk('public')->assertExists('categories/tetap.jpg');
    }

    public function test_update_rejects_slug_owned_by_another_category(): void
    {
        Category::query()->create(['name' => 'Satu', 'slug' => 'satu']);
        $second = Category::query()->create(['name' => 'Dua', 'slug' => 'dua']);

        $this->actingAs($this->admin)
            ->from(route('admin.categories.edit', $second))
            ->put(route('admin.categories.update', $second), [
                'name' => 'Dua',
                'slug' => 'satu',
                'sort_order' => '0',
            ])
            ->assertSessionHasErrors(['slug']);

        $this->assertSame('dua', $second->fresh()->slug);
    }

    public function test_destroy_soft_deletes_category_and_cleans_image_on_permanent_delete(): void
    {
        Storage::disk('public')->put('categories/hapus.jpg', 'image');

        $category = Category::query()->create([
            'name' => 'Kategori Hapus',
            'slug' => 'kategori-hapus',
            'image_path' => 'categories/hapus.jpg',
        ]);

        $response = $this->actingAs($this->admin)->delete(route('admin.categories.destroy', $category));

        $response->assertRedirect(route('admin.categories.index'));
        $response->assertSessionHas('success', 'Kategori berhasil dihapus.');
        $this->assertSoftDeleted('categories', ['id' => $category->id]);
        Storage::disk('public')->assertExists('categories/hapus.jpg');

        $category->forceDelete();

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        Storage::disk('public')->assertMissing('categories/hapus.jpg');
    }

    public function test_destroy_is_blocked_when_category_has_products(): void
    {
        $category = Category::query()->create(['name' => 'Punya Produk', 'slug' => 'punya-produk']);

        $product = Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Produk Terkait',
            'slug' => 'produk-terkait',
        ]);

        $response = $this->actingAs($this->admin)
            ->from(route('admin.categories.index'))
            ->delete(route('admin.categories.destroy', $category));

        $response->assertRedirect(route('admin.categories.index'));
        $response->assertSessionHas('error');
        $this->assertStringContainsString('masih memiliki produk', session('error'));
        $this->assertNotSoftDeleted('categories', ['id' => $category->id]);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'deleted_at' => null]);
    }

    public function test_permanent_delete_is_blocked_when_trashed_product_still_references_category(): void
    {
        Storage::disk('public')->put('categories/terkunci.jpg', 'image');

        $category = Category::query()->create([
            'name' => 'Kategori Terkunci',
            'slug' => 'kategori-terkunci',
            'image_path' => 'categories/terkunci.jpg',
        ]);

        $product = Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Produk Terhapus',
            'slug' => 'produk-terhapus',
        ]);
        $product->delete();

        try {
            $category->forceDelete();
            $this->fail('Penghapusan permanen seharusnya ditolak.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('masih memiliki produk', $exception->getMessage());
        }

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
        Storage::disk('public')->assertExists('categories/terkunci.jpg');

        $product->forceDelete();
        $category->forceDelete();

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        Storage::disk('public')->assertMissing('categories/terkunci.jpg');
    }
}
