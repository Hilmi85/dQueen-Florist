<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\BusinessSetting;
use App\Models\Catalog;
use App\Models\Category;
use App\Models\Faq;
use App\Models\GalleryItem;
use App\Models\Partner;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_ten_agreed_application_tables_are_created(): void
    {
        $tables = collect(Schema::getTables())->pluck('name')->all();

        $expected = [
            'users',
            'categories',
            'products',
            'product_images',
            'catalogs',
            'banners',
            'gallery_items',
            'partners',
            'faqs',
            'business_settings',
        ];

        foreach ($expected as $table) {
            $this->assertContains($table, $tables, "Tabel {$table} tidak ditemukan.");
        }

        $applicationTables = array_values(array_diff($tables, ['migrations', 'sqlite_sequence']));
        sort($applicationTables);
        sort($expected);

        $this->assertSame($expected, $applicationTables);
    }

    public function test_category_product_and_product_image_relations_work(): void
    {
        $category = Category::query()->create([
            'name' => 'Buket Bunga',
            'slug' => 'buket-bunga',
            'is_active' => true,
            'sort_order' => 2,
        ]);

        $product = Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Buket Mawar',
            'slug' => 'buket-mawar',
            'price' => 150000.50,
            'price_type' => 'fixed',
            'is_featured' => true,
        ]);

        $image = ProductImage::query()->create([
            'product_id' => $product->id,
            'image_path' => 'products/contoh.jpg',
            'alt_text' => 'Buket Mawar',
            'is_primary' => true,
            'sort_order' => 1,
        ]);

        $product->refresh();

        $this->assertTrue($category->products()->exists());
        $this->assertSame($category->id, $product->category->id);
        $this->assertSame($product->id, $image->product->id);
        $this->assertSame($image->id, $product->primaryImage->id);
        $this->assertSame('150000.50', $product->price);
        $this->assertTrue($product->is_featured);
        $this->assertTrue($product->is_available);
        $this->assertSame([$product->id], Category::query()->active()->first()->products()->pluck('id')->all());
        $this->assertSame([$product->id], Product::query()->featured()->pluck('id')->all());
    }

    public function test_soft_delete_applies_only_to_the_designed_models(): void
    {
        $softDeleteModels = [Category::class, Product::class, Catalog::class, GalleryItem::class, Faq::class];
        $hardDeleteModels = [Banner::class, Partner::class, ProductImage::class, BusinessSetting::class, User::class];

        foreach ($softDeleteModels as $model) {
            $this->assertTrue(method_exists($model, 'bootSoftDeletes'), "{$model} harus memakai SoftDeletes.");
        }

        foreach ($hardDeleteModels as $model) {
            $this->assertFalse(method_exists($model, 'bootSoftDeletes'), "{$model} tidak boleh memakai SoftDeletes.");
        }
    }

    public function test_product_images_cascade_when_product_is_permanently_deleted(): void
    {
        $category = Category::query()->create([
            'name' => 'Kategori A',
            'slug' => 'kategori-a',
        ]);

        $product = Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Produk A',
            'slug' => 'produk-a',
        ]);

        ProductImage::query()->create([
            'product_id' => $product->id,
            'image_path' => 'products/a.jpg',
        ]);

        $product->forceDelete();

        $this->assertDatabaseMissing('product_images', ['product_id' => $product->id]);
    }

    public function test_category_cannot_be_permanently_deleted_while_products_exist_even_if_trashed(): void
    {
        $category = Category::query()->create([
            'name' => 'Kategori Terkunci',
            'slug' => 'kategori-terkunci',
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

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'deleted_at' => null]);
    }

    public function test_database_restricts_deleting_category_with_products_at_foreign_key_level(): void
    {
        $category = Category::query()->create([
            'name' => 'Kategori DB',
            'slug' => 'kategori-db',
        ]);

        Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Produk DB',
            'slug' => 'produk-db',
        ]);

        try {
            \Illuminate\Support\Facades\DB::table('categories')->where('id', $category->id)->delete();
            $this->fail('Foreign key restrict seharusnya menolak penghapusan kategori yang masih memiliki produk.');
        } catch (QueryException) {
            $this->assertDatabaseHas('categories', ['id' => $category->id]);
        }
    }

    public function test_duplicate_category_slug_is_rejected_by_database_constraint(): void
    {
        Category::query()->create(['name' => 'Kategori 2', 'slug' => 'kategori-2']);

        $this->expectException(QueryException::class);
        Category::query()->create(['name' => 'Duplikat', 'slug' => 'kategori-2']);
    }

    public function test_slug_and_email_uniqueness_are_enforced(): void
    {
        Category::query()->create(['name' => 'Satu', 'slug' => 'unik']);
        $this->assertDatabaseHas('categories', ['slug' => 'unik']);

        User::factory()->create(['email' => 'admin@example.test']);

        $this->expectException(QueryException::class);
        User::factory()->create(['email' => 'admin@example.test']);
    }

    public function test_seeders_create_hashed_admin_and_default_business_settings_idempotently(): void
    {
        $previousEnv = [
            'ADMIN_NAME' => $_ENV['ADMIN_NAME'] ?? null,
            'ADMIN_EMAIL' => $_ENV['ADMIN_EMAIL'] ?? null,
            'ADMIN_PASSWORD' => $_ENV['ADMIN_PASSWORD'] ?? null,
        ];

        $_ENV['ADMIN_NAME'] = 'Admin Uji';
        $_ENV['ADMIN_EMAIL'] = 'admin-seed@example.test';
        $_ENV['ADMIN_PASSWORD'] = 'PasswordUji123!';
        $_SERVER['ADMIN_NAME'] = 'Admin Uji';
        $_SERVER['ADMIN_EMAIL'] = 'admin-seed@example.test';
        $_SERVER['ADMIN_PASSWORD'] = 'PasswordUji123!';
        putenv('ADMIN_NAME=Admin Uji');
        putenv('ADMIN_EMAIL=admin-seed@example.test');
        putenv('ADMIN_PASSWORD=PasswordUji123!');

        try {
            $this->seed(DatabaseSeeder::class);

            $admin = User::query()->where('email', 'admin-seed@example.test')->first();
            $this->assertNotNull($admin);
            $this->assertSame('Admin Uji', $admin->name);
            $this->assertNotSame('PasswordUji123!', $admin->password);
            $this->assertTrue(Hash::check('PasswordUji123!', $admin->password));

            $settingCount = BusinessSetting::query()->count();
            $this->assertGreaterThanOrEqual(9, $settingCount);
            $this->assertDatabaseHas('business_settings', ['key' => 'business_name', 'value' => 'dQueen Florist']);
            $this->assertDatabaseHas('business_settings', ['key' => 'whatsapp_number']);

            $this->seed(DatabaseSeeder::class);

            $this->assertSame(1, User::query()->where('email', 'admin-seed@example.test')->count());
            $this->assertSame($settingCount, BusinessSetting::query()->count());
        } finally {
            foreach ($previousEnv as $key => $value) {
                if ($value === null) {
                    unset($_ENV[$key], $_SERVER[$key]);
                    putenv($key);
                } else {
                    $_ENV[$key] = $value;
                    $_SERVER[$key] = $value;
                    putenv($key.'='.$value);
                }
            }
        }
    }
}
