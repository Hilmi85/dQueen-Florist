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
use App\Support\BusinessSettings;
use App\Support\WhatsApp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicWebsiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
        BusinessSettings::flush();

        $settings = [
            ['profile', 'business_name', 'dQueen Florist Uji'],
            ['profile', 'business_tagline', 'Bunga untuk Momen Bahagia'],
            ['profile', 'business_description', 'Deskripsi usaha untuk pengujian website publik.'],
            ['location', 'address', 'Jl. Mawar No. 7, Bandung'],
            ['location', 'operating_hours', "Senin - Sabtu\n09.00 - 20.00 WIB"],
            ['location', 'maps_url', 'https://maps.google.com/?q=dqueen+florist'],
            ['contact', 'phone', '+62 812-3456-7890'],
            ['contact', 'email', 'halo@dqueenflorist.test'],
            ['contact', 'whatsapp_number', '0812-3456-7890'],
            ['social', 'instagram_url', 'https://instagram.com/dqueenflorist'],
            ['social', 'facebook_url', 'https://facebook.com/dqueenflorist'],
            ['social', 'tiktok_url', 'https://tiktok.com/@dqueenflorist'],
        ];

        foreach ($settings as [$group, $key, $value]) {
            BusinessSetting::query()->create([
                'group' => $group,
                'key' => $key,
                'value' => $value,
                'type' => 'text',
            ]);
        }

        BusinessSettings::flush();
    }

    protected function tearDown(): void
    {
        BusinessSettings::flush();
        parent::tearDown();
    }

    private function clearBusinessSettings(): void
    {
        BusinessSetting::query()->delete();
        BusinessSettings::flush();
    }

    private function makeCategory(string $name, string $slug, array $overrides = []): Category
    {
        return Category::query()->create(array_merge([
            'name' => $name,
            'slug' => $slug,
            'is_active' => true,
            'sort_order' => 1,
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeProduct(Category $category, string $name, string $slug, array $overrides = []): Product
    {
        return Product::query()->create(array_merge([
            'category_id' => $category->id,
            'name' => $name,
            'slug' => $slug,
            'description' => 'Deskripsi '.$name,
            'price_type' => 'fixed',
            'price' => '150000',
            'is_available' => true,
            'is_featured' => false,
            'is_popular' => false,
            'is_bestseller' => false,
            'is_active' => true,
            'sort_order' => 1,
        ], $overrides));
    }

    public function test_all_main_public_pages_are_accessible_without_login(): void
    {
        $this->withoutVite();

        foreach ([
            route('home'),
            route('public.profile'),
            route('public.categories.index'),
            route('public.products.index'),
            route('public.catalogs.index'),
            route('public.gallery'),
            route('public.partners'),
            route('public.faq'),
            route('public.contact'),
        ] as $url) {
            $this->get($url)->assertOk();
        }

        $home = $this->get(route('home'));
        $home->assertSee('dQueen Florist Uji');
        $home->assertSee('Beranda');
        $home->assertSee('Profil');
        $home->assertSee('Kategori');
        $home->assertSee('Produk');
        $home->assertSee('Katalog');
        $home->assertSee('Galeri');
        $home->assertSee('Mitra');
        $home->assertSee('FAQ');
        $home->assertSee('Kontak');
        $home->assertSee('Panel Admin');
    }

    public function test_home_displays_only_active_ordered_content_and_limits_sections(): void
    {
        $this->withoutVite();

        $categoryActive = $this->makeCategory('Kategori Aktif', 'kategori-aktif', ['sort_order' => 2]);
        $categoryInactive = $this->makeCategory('Kategori Nonaktif', 'kategori-nonaktif', ['is_active' => false]);
        $categoryDeleted = $this->makeCategory('Kategori Terhapus', 'kategori-terhapus');
        $categoryDeleted->delete();

        $this->makeProduct($categoryActive, 'Produk Unggulan Aktif', 'produk-unggulan-aktif', [
            'is_featured' => true,
            'sort_order' => 1,
        ]);
        $this->makeProduct($categoryInactive, 'Produk Kategori Nonaktif', 'produk-kategori-nonaktif', [
            'is_featured' => true,
        ]);
        $this->makeProduct($categoryActive, 'Produk Nonaktif', 'produk-nonaktif', [
            'is_featured' => true,
            'is_active' => false,
        ]);
        $deletedProduct = $this->makeProduct($categoryActive, 'Produk Terhapus', 'produk-terhapus', [
            'is_featured' => true,
        ]);
        $deletedProduct->delete();

        Banner::query()->create([
            'title' => 'Banner Aktif Kedua',
            'image_path' => 'banners/aktif-2.jpg',
            'is_active' => true,
            'sort_order' => 2,
        ]);
        Banner::query()->create([
            'title' => 'Banner Aktif Pertama',
            'image_path' => 'banners/aktif-1.jpg',
            'button_label' => 'Tautan Aman',
            'button_link' => 'https://example.com/promo',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        Banner::query()->create([
            'title' => 'Banner Nonaktif',
            'image_path' => 'banners/nonaktif.jpg',
            'is_active' => false,
        ]);
        Banner::query()->create([
            'title' => 'Banner Link Berbahaya',
            'image_path' => 'banners/berbahaya.jpg',
            'button_label' => 'Klik Berbahaya',
            'button_link' => 'javascript:alert(1)',
            'is_active' => true,
            'sort_order' => 3,
        ]);

        Catalog::query()->create([
            'title' => 'Katalog Aktif',
            'pdf_path' => 'catalogs/pdf/aktif.pdf',
            'is_active' => true,
        ]);
        Catalog::query()->create([
            'title' => 'Katalog Nonaktif',
            'pdf_path' => 'catalogs/pdf/nonaktif.pdf',
            'is_active' => false,
        ]);

        GalleryItem::query()->create([
            'title' => 'Galeri Aktif',
            'image_path' => 'gallery/aktif.jpg',
            'is_active' => true,
        ]);
        GalleryItem::query()->create([
            'title' => 'Galeri Nonaktif',
            'image_path' => 'gallery/nonaktif.jpg',
            'is_active' => false,
        ]);

        Partner::query()->create([
            'name' => 'Mitra Aktif',
            'logo_path' => 'partners/aktif.png',
            'is_active' => true,
        ]);
        Partner::query()->create([
            'name' => 'Mitra Nonaktif',
            'logo_path' => 'partners/nonaktif.png',
            'is_active' => false,
        ]);

        Faq::query()->create([
            'question' => 'Pertanyaan Aktif?',
            'answer' => 'Jawaban aktif.',
            'is_active' => true,
        ]);
        Faq::query()->create([
            'question' => 'Pertanyaan Nonaktif?',
            'answer' => 'Jawaban nonaktif.',
            'is_active' => false,
        ]);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('Produk Unggulan Aktif');
        $response->assertSeeInOrder(['Banner Aktif Pertama', 'Banner Aktif Kedua']);
        $response->assertSee('https://example.com/promo', false);
        $response->assertDontSee('javascript:alert(1)', false);
        $response->assertSee('Kategori Aktif');
        $response->assertSee('Katalog Aktif');
        $response->assertSee('Galeri Aktif');
        $response->assertSee('Mitra Aktif');
        $response->assertSee('Pertanyaan Aktif?');

        $response->assertDontSee('Kategori Nonaktif');
        $response->assertDontSee('Kategori Terhapus');
        $response->assertDontSee('Produk Kategori Nonaktif');
        $response->assertDontSee('Produk Nonaktif');
        $response->assertDontSee('Produk Terhapus');
        $response->assertDontSee('Banner Nonaktif');
        $response->assertDontSee('Katalog Nonaktif');
        $response->assertDontSee('Galeri Nonaktif');
        $response->assertDontSee('Mitra Nonaktif');
        $response->assertDontSee('Pertanyaan Nonaktif?');

        $banners = $response->viewData('banners');
        $this->assertSame(['Banner Aktif Pertama', 'Banner Aktif Kedua', 'Banner Link Berbahaya'], $banners->pluck('title')->all());

        $categories = $response->viewData('categories');
        $this->assertSame(['kategori-aktif'], $categories->pluck('slug')->all());
        $this->assertSame(1, $categories->first()->products_count);

        $featured = $response->viewData('featuredProducts');
        $this->assertSame(['produk-unggulan-aktif'], $featured->pluck('slug')->all());
        $this->assertTrue($featured->first()->relationLoaded('primaryImage'));
        $this->assertTrue($featured->first()->relationLoaded('category'));

        $response->assertSee('Bunga untuk Momen Bahagia');
        $response->assertSee('Jl. Mawar No. 7, Bandung');
        $response->assertSee('https://wa.me/6281234567890?text=', false);
    }

    public function test_home_limits_product_sections_and_shows_empty_state_when_no_products(): void
    {
        $this->withoutVite();

        $response = $this->get(route('home'));
        $response->assertOk();
        $response->assertSee('Belum ada produk aktif');

        $category = $this->makeCategory('Buket', 'buket');

        for ($i = 1; $i <= 6; $i++) {
            $this->makeProduct($category, 'Unggulan '.$i, 'unggulan-'.$i, [
                'is_featured' => true,
                'sort_order' => $i,
            ]);
        }

        $response = $this->get(route('home'));
        $this->assertCount(4, $response->viewData('featuredProducts'));
        $this->assertSame(['unggulan-1', 'unggulan-2', 'unggulan-3', 'unggulan-4'], $response->viewData('featuredProducts')->pluck('slug')->all());
    }

    public function test_public_pages_escape_untrusted_content(): void
    {
        $this->withoutVite();

        $category = $this->makeCategory('<script>alert("kategori")</script>', 'kategori-xss');
        $this->makeProduct($category, '<script>alert("produk")</script>', 'produk-xss', [
            'description' => '<img src=x onerror=alert(1)>',
            'is_featured' => true,
        ]);

        $response = $this->get(route('home'));
        $response->assertOk();
        $response->assertDontSee('<script>alert("kategori")</script>', false);
        $response->assertDontSee('<script>alert("produk")</script>', false);
        $response->assertDontSee('<img src=x onerror=alert(1)>', false);
        $response->assertSee('&lt;script&gt;alert(&quot;kategori&quot;)&lt;/script&gt;', false);
    }

    public function test_profile_page_displays_business_information_and_safe_fallbacks(): void
    {
        $this->withoutVite();

        $response = $this->get(route('public.profile'));

        $response->assertOk();
        $response->assertSee('Profil Usaha');
        $response->assertSee('dQueen Florist Uji');
        $response->assertSee('Bunga untuk Momen Bahagia');
        $response->assertSee('Deskripsi usaha untuk pengujian website publik.');
        $response->assertSee('Jl. Mawar No. 7, Bandung');
        $response->assertSee('Senin - Sabtu');
        $response->assertSee('+62 812-3456-7890');
        $response->assertSee('halo@dqueenflorist.test');
        $response->assertSee('https://instagram.com/dqueenflorist', false);
        $response->assertSee('https://facebook.com/dqueenflorist', false);
        $response->assertSee('https://tiktok.com/@dqueenflorist', false);
        $response->assertSee('https://maps.google.com/?q=dqueen+florist', false);
        $response->assertSee('https://wa.me/6281234567890?text=', false);

        $this->clearBusinessSettings();

        $fallback = $this->get(route('public.profile'));
        $fallback->assertOk();
        $fallback->assertSee('Alamat belum diatur.');
        $fallback->assertSee('Jam operasional belum diatur.');
        $fallback->assertSee('Nomor telepon belum diatur.');
        $fallback->assertSee('Email belum diatur.');
        $fallback->assertSee('Nomor WhatsApp belum tersedia.');
        $fallback->assertDontSee('https://wa.me/', false);
    }

    public function test_profile_hides_unsafe_social_and_map_urls(): void
    {
        $this->withoutVite();

        BusinessSetting::query()->where('key', 'maps_url')->update(['value' => 'javascript:alert(1)']);
        BusinessSetting::query()->where('key', 'instagram_url')->update(['value' => 'javascript:alert(2)']);
        BusinessSetting::query()->where('key', 'facebook_url')->update(['value' => '//evil.example']);
        BusinessSettings::flush();

        $response = $this->get(route('public.profile'));
        $response->assertOk();
        $response->assertDontSee('javascript:alert(1)', false);
        $response->assertDontSee('javascript:alert(2)', false);
        $response->assertDontSee('//evil.example', false);
        $response->assertSee('https://tiktok.com/@dqueenflorist', false);
    }

    public function test_category_index_and_detail_show_only_active_ordered_data(): void
    {
        $this->withoutVite();

        $second = $this->makeCategory('Papan Bunga', 'papan-bunga', ['sort_order' => 2, 'description' => 'Papan ucapan bunga.']);
        $first = $this->makeCategory('Buket Bunga', 'buket-bunga', ['sort_order' => 1]);
        $inactive = $this->makeCategory('Kategori Mati', 'kategori-mati', ['is_active' => false]);
        $deleted = $this->makeCategory('Kategori Hapus', 'kategori-hapus');
        $deleted->delete();

        $this->makeProduct($first, 'Buket Mawar', 'buket-mawar', ['sort_order' => 1]);
        $this->makeProduct($first, 'Buket Nonaktif', 'buket-nonaktif', ['is_active' => false]);
        $deletedProduct = $this->makeProduct($first, 'Buket Terhapus', 'buket-terhapus');
        $deletedProduct->delete();
        $this->makeProduct($second, 'Papan Selamat', 'papan-selamat', ['sort_order' => 1]);
        $this->makeProduct($inactive, 'Produk Kategori Mati', 'produk-kategori-mati');

        $index = $this->get(route('public.categories.index'));
        $index->assertOk();
        $index->assertSeeInOrder(['Buket Bunga', 'Papan Bunga']);
        $index->assertDontSee('Kategori Mati');
        $index->assertDontSee('Kategori Hapus');
        $this->assertSame(['buket-bunga', 'papan-bunga'], $index->viewData('categories')->pluck('slug')->all());
        $this->assertSame(1, $index->viewData('categories')->firstWhere('slug', 'buket-bunga')->products_count);
        $this->assertSame(1, $index->viewData('categories')->firstWhere('slug', 'papan-bunga')->products_count);

        $detail = $this->get(route('public.categories.show', 'buket-bunga'));
        $detail->assertOk();
        $detail->assertSee('Buket Bunga');
        $detail->assertSee('Buket Mawar');
        $detail->assertDontSee('Buket Nonaktif');
        $detail->assertDontSee('Buket Terhapus');
        $detail->assertDontSee('Papan Selamat');
        $this->assertSame(['buket-mawar'], $detail->viewData('products')->pluck('slug')->all());

        $this->get(route('public.categories.show', 'kategori-mati'))->assertNotFound();
        $this->get(route('public.categories.show', 'kategori-hapus'))->assertNotFound();
        $this->get(route('public.categories.show', 'tidak-ada'))->assertNotFound();
    }

    public function test_categories_show_empty_state_when_no_active_categories(): void
    {
        $this->withoutVite();

        $inactive = $this->makeCategory('Kategori Mati', 'kategori-mati', ['is_active' => false]);
        $this->makeCategory('Kategori Kosong', 'kategori-kosong');

        $response = $this->get(route('public.categories.index'));
        $response->assertOk();
        $response->assertDontSee('Kategori Mati');
        $response->assertSee('Kategori Kosong');
        $response->assertSee('0 produk aktif');

        $emptyCategory = $this->get(route('public.categories.show', 'kategori-kosong'));
        $emptyCategory->assertOk();
        $emptyCategory->assertSee('Belum ada produk aktif di kategori ini');

        $this->get(route('public.categories.show', $inactive->slug))->assertNotFound();

        Category::query()->where('slug', 'kategori-kosong')->firstOrFail()->delete();

        $noCategories = $this->get(route('public.categories.index'));
        $noCategories->assertOk();
        $noCategories->assertSee('Belum ada kategori aktif');
    }

    public function test_product_index_filters_search_sorting_and_pagination(): void
    {
        $this->withoutVite();

        $bouquet = $this->makeCategory('Buket', 'buket');
        $board = $this->makeCategory('Papan', 'papan');
        $inactiveCategory = $this->makeCategory('Mati', 'mati', ['is_active' => false]);

        $this->makeProduct($bouquet, 'Buket Mawar Pink', 'buket-mawar-pink', [
            'description' => 'Rangkaian mawar segar warna pink.',
            'price' => '150000',
            'is_featured' => true,
            'is_available' => true,
            'sort_order' => 3,
        ]);
        $this->makeProduct($bouquet, 'Buket Melati Putih', 'buket-melati-putih', [
            'description' => 'Rangkaian melati putih elegan.',
            'price' => '75000',
            'is_popular' => true,
            'is_available' => false,
            'sort_order' => 1,
        ]);
        $this->makeProduct($board, 'Papan Anggrek', 'papan-anggrek', [
            'description' => 'Papan ucapan dukacita.',
            'price_type' => 'starting_from',
            'price' => '350000',
            'is_bestseller' => true,
            'is_available' => true,
            'sort_order' => 2,
        ]);
        $this->makeProduct($board, 'Papan Kontak', 'papan-kontak', [
            'description' => 'Papan harga via kontak.',
            'price_type' => 'contact',
            'price' => null,
            'is_available' => true,
            'sort_order' => 4,
        ]);
        $this->makeProduct($bouquet, 'Produk Nonaktif', 'produk-nonaktif', ['is_active' => false]);
        $this->makeProduct($inactiveCategory, 'Produk Kategori Mati', 'produk-kategori-mati');

        $index = $this->get(route('public.products.index'));
        $index->assertOk();
        $this->assertSame(
            ['buket-melati-putih', 'papan-anggrek', 'buket-mawar-pink', 'papan-kontak'],
            $index->viewData('products')->pluck('slug')->all()
        );
        $this->assertSame(['Buket', 'Papan'], $index->viewData('categories')->pluck('name')->all());

        $searchName = $this->get(route('public.products.index', ['search' => 'Mawar']));
        $this->assertSame(['buket-mawar-pink'], $searchName->viewData('products')->pluck('slug')->all());

        $searchDescription = $this->get(route('public.products.index', ['search' => 'dukacita']));
        $this->assertSame(['papan-anggrek'], $searchDescription->viewData('products')->pluck('slug')->all());

        $byCategory = $this->get(route('public.products.index', ['category' => $board->id]));
        $this->assertSame(['papan-anggrek', 'papan-kontak'], $byCategory->viewData('products')->pluck('slug')->all());

        $unavailable = $this->get(route('public.products.index', ['availability' => 'unavailable']));
        $this->assertSame(['buket-melati-putih'], $unavailable->viewData('products')->pluck('slug')->all());

        $featured = $this->get(route('public.products.index', ['flag' => 'featured']));
        $this->assertSame(['buket-mawar-pink'], $featured->viewData('products')->pluck('slug')->all());

        $bestseller = $this->get(route('public.products.index', ['flag' => 'bestseller']));
        $this->assertSame(['papan-anggrek'], $bestseller->viewData('products')->pluck('slug')->all());

        $nameDesc = $this->get(route('public.products.index', ['sort' => 'name_desc']));
        $this->assertSame(
            ['papan-kontak', 'papan-anggrek', 'buket-melati-putih', 'buket-mawar-pink'],
            $nameDesc->viewData('products')->pluck('slug')->all()
        );

        $priceAsc = $this->get(route('public.products.index', ['sort' => 'price_asc']));
        $this->assertSame(
            ['buket-melati-putih', 'buket-mawar-pink', 'papan-anggrek', 'papan-kontak'],
            $priceAsc->viewData('products')->pluck('slug')->all()
        );

        $priceDesc = $this->get(route('public.products.index', ['sort' => 'price_desc']));
        $this->assertSame(
            ['papan-anggrek', 'buket-mawar-pink', 'buket-melati-putih', 'papan-kontak'],
            $priceDesc->viewData('products')->pluck('slug')->all()
        );

        $newest = $this->get(route('public.products.index', ['sort' => 'newest']));
        $this->assertSame('papan-kontak', $newest->viewData('products')->first()->slug);

        $invalidFilters = $this->get(route('public.products.index', [
            'category' => 'abc',
            'availability' => 'invalid',
            'flag' => 'invalid',
            'sort' => 'invalid',
        ]));
        $this->assertSame('default', $invalidFilters->viewData('filters')['sort']);
        $this->assertSame('', $invalidFilters->viewData('filters')['flag']);
        $this->assertCount(4, $invalidFilters->viewData('products'));
    }

    public function test_product_index_paginates_and_keeps_query_string(): void
    {
        $this->withoutVite();

        $category = $this->makeCategory('Buket', 'buket');

        for ($i = 1; $i <= 10; $i++) {
            $this->makeProduct($category, sprintf('Buket Bunga %02d', $i), 'buket-bunga-'.$i, [
                'sort_order' => $i,
            ]);
        }

        $pageOne = $this->get(route('public.products.index', ['search' => 'Buket']));
        $pageOne->assertOk();
        $this->assertCount(9, $pageOne->viewData('products')->items());
        $this->assertSame(10, $pageOne->viewData('products')->total());
        $this->assertStringContainsString('search=Buket', $pageOne->viewData('products')->nextPageUrl());

        $pageTwo = $this->get(route('public.products.index', ['search' => 'Buket', 'page' => 2]));
        $pageTwo->assertOk();
        $this->assertCount(1, $pageTwo->viewData('products')->items());
        $this->assertSame('buket-bunga-10', $pageTwo->viewData('products')->first()->slug);
    }

    public function test_product_index_shows_empty_state_when_no_matches(): void
    {
        $this->withoutVite();

        $category = $this->makeCategory('Buket', 'buket');
        $this->makeProduct($category, 'Buket Mawar', 'buket-mawar');

        $response = $this->get(route('public.products.index', ['search' => 'tidak-ada-yang-cocok']));
        $response->assertOk();
        $response->assertSee('Produk tidak ditemukan');
        $response->assertSee('Reset Filter');
        $this->assertCount(0, $response->viewData('products')->items());
    }

    public function test_product_cards_show_badges_price_and_whatsapp_link(): void
    {
        $this->withoutVite();

        $category = $this->makeCategory('Buket', 'buket');
        $product = $this->makeProduct($category, 'Buket Mawar Spesial', 'buket-mawar-spesial', [
            'price' => '150000',
            'price_type' => 'fixed',
            'is_featured' => true,
            'is_popular' => true,
            'is_bestseller' => true,
            'is_available' => true,
        ]);

        Storage::disk('public')->put('products/mawar.jpg', 'image');
        ProductImage::query()->create([
            'product_id' => $product->id,
            'image_path' => 'products/mawar.jpg',
            'alt_text' => 'Buket mawar segar',
            'is_primary' => true,
            'sort_order' => 1,
        ]);

        $response = $this->get(route('public.products.index'));
        $response->assertOk();
        $response->assertSee('Buket Mawar Spesial');
        $response->assertSee('Buket');
        $response->assertSee('Rp 150.000');
        $response->assertSee('Unggulan');
        $response->assertSee('Populer');
        $response->assertSee('Bestseller');
        $response->assertSee('Tersedia');
        $response->assertSee('products/mawar.jpg', false);
        $response->assertSee('alt="Buket mawar segar"', false);
        $response->assertSee(WhatsApp::productLink($product), false);
        $response->assertSee('target="_blank"', false);
        $response->assertSee('rel="noopener noreferrer"', false);
        $response->assertSee('Tanya Buket Mawar Spesial via WhatsApp');
        $response->assertSee('data-lucide="star"', false);
        $response->assertSee('data-lucide="flame"', false);
        $response->assertSee('data-lucide="trophy"', false);
    }

    public function test_product_detail_renders_gallery_metadata_and_whatsapp_message(): void
    {
        $this->withoutVite();

        $category = $this->makeCategory('Buket Bunga', 'buket-bunga');
        $product = $this->makeProduct($category, 'Buket Mawar Pink', 'buket-mawar-pink', [
            'description' => 'Rangkaian mawar pink segar untuk hadiah ulang tahun.',
            'price' => '150000.50',
            'price_type' => 'fixed',
            'is_featured' => true,
            'is_popular' => true,
            'is_bestseller' => true,
            'is_available' => true,
            'meta_title' => 'Meta Judul Khusus',
            'meta_description' => 'Meta deskripsi khusus produk.',
        ]);

        Storage::disk('public')->put('products/pertama.jpg', 'a');
        Storage::disk('public')->put('products/kedua.jpg', 'b');
        ProductImage::query()->create([
            'product_id' => $product->id,
            'image_path' => 'products/kedua.jpg',
            'alt_text' => 'Foto kedua',
            'is_primary' => false,
            'sort_order' => 2,
        ]);
        ProductImage::query()->create([
            'product_id' => $product->id,
            'image_path' => 'products/pertama.jpg',
            'alt_text' => 'Foto utama',
            'is_primary' => true,
            'sort_order' => 1,
        ]);

        $response = $this->get(route('public.products.show', 'buket-mawar-pink'));

        $response->assertOk();
        $response->assertSee('Meta Judul Khusus');
        $response->assertSee('Meta deskripsi khusus produk.');
        $response->assertSee('Buket Mawar Pink');
        $response->assertSee('Rangkaian mawar pink segar untuk hadiah ulang tahun.');
        $response->assertSee('Rp 150.000,50');
        $response->assertSee('Buket Bunga');
        $response->assertSee(route('public.categories.show', 'buket-bunga'), false);
        $response->assertSee('Unggulan');
        $response->assertSee('Populer');
        $response->assertSee('Bestseller');
        $response->assertSee('Tersedia');
        $response->assertSee('products/pertama.jpg', false);
        $response->assertSee('products/kedua.jpg', false);
        $response->assertSee('alt="Foto utama"', false);
        $response->assertSee('alt="Foto kedua"', false);
        $response->assertSee('Klik untuk memperbesar');
        $response->assertSee('aria-modal="true"', false);
        $response->assertSee('Tutup pratinjau gambar');
        $response->assertSee(WhatsApp::productLink($product), false);
        $response->assertSee('target="_blank"', false);
        $response->assertSee('rel="noopener noreferrer"', false);
        $response->assertSee('Tanya Produk via WhatsApp');
        $response->assertSee('aria-label="Tanya Buket Mawar Pink melalui WhatsApp"', false);

        $whatsappUrl = WhatsApp::productLink($product);
        $this->assertNotNull($whatsappUrl);
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $whatsappUrl);
        $this->assertStringContainsString(rawurlencode('Buket Mawar Pink'), $whatsappUrl);
        $this->assertStringContainsString(rawurlencode(route('public.products.show', 'buket-mawar-pink')), $whatsappUrl);

        $response->assertSee('Kembali ke Daftar Produk');
    }

    public function test_product_detail_displays_price_by_price_type_and_placeholder_without_images(): void
    {
        $this->withoutVite();

        $category = $this->makeCategory('Papan', 'papan');

        $this->makeProduct($category, 'Mulai Produk', 'mulai-produk', [
            'price_type' => 'starting_from',
            'price' => '75000',
            'is_available' => false,
        ]);
        $this->makeProduct($category, 'Kontak Produk', 'kontak-produk', [
            'price_type' => 'contact',
            'price' => null,
        ]);

        $starting = $this->get(route('public.products.show', 'mulai-produk'));
        $starting->assertOk();
        $starting->assertSee('Mulai Rp 75.000');
        $starting->assertSee('Mulai Dari');
        $starting->assertSee('Tidak Tersedia');
        $starting->assertSee('Gambar produk belum tersedia');
        $starting->assertDontSee('aria-modal="true"', false);

        $contact = $this->get(route('public.products.show', 'kontak-produk'));
        $contact->assertOk();
        $contact->assertSee('Hubungi Kami');
        $contact->assertSee('Hubungi kami untuk mendapatkan penawaran harga terbaru.');
    }

    public function test_product_detail_returns_404_for_inactive_deleted_or_hidden_products(): void
    {
        $this->withoutVite();

        $activeCategory = $this->makeCategory('Aktif', 'aktif');
        $inactiveCategory = $this->makeCategory('Nonaktif', 'nonaktif-kategori', ['is_active' => false]);

        $this->makeProduct($activeCategory, 'Produk Nonaktif', 'produk-nonaktif', ['is_active' => false]);
        $deleted = $this->makeProduct($activeCategory, 'Produk Hapus', 'produk-hapus');
        $deleted->delete();
        $this->makeProduct($inactiveCategory, 'Produk Kategori Nonaktif', 'produk-kategori-nonaktif');

        $this->get(route('public.products.show', 'produk-nonaktif'))->assertNotFound();
        $this->get(route('public.products.show', 'produk-hapus'))->assertNotFound();
        $this->get(route('public.products.show', 'produk-kategori-nonaktif'))->assertNotFound();
        $this->get(route('public.products.show', 'tidak-ada'))->assertNotFound();
    }

    public function test_whatsapp_buttons_are_hidden_when_number_is_empty_or_invalid(): void
    {
        $this->withoutVite();

        BusinessSetting::query()->where('key', 'whatsapp_number')->update(['value' => '']);
        BusinessSettings::flush();

        $category = $this->makeCategory('Buket', 'buket');
        $product = $this->makeProduct($category, 'Buket Tanpa WA', 'buket-tanpa-wa');

        $this->assertNull(WhatsApp::productLink($product));

        $index = $this->get(route('public.products.index'));
        $index->assertOk();
        $index->assertSee('Buket Tanpa WA');
        $index->assertDontSee('https://wa.me/', false);

        $detail = $this->get(route('public.products.show', 'buket-tanpa-wa'));
        $detail->assertOk();
        $detail->assertDontSee('https://wa.me/', false);
        $detail->assertSee('Nomor WhatsApp belum tersedia.');
    }

    public function test_whatsapp_number_is_normalized_and_message_is_encoded(): void
    {
        $this->assertSame('6281234567890', WhatsApp::toInternational('0812-3456-7890'));
        $this->assertSame('6281234567890', WhatsApp::toInternational('+62 812 3456 7890'));
        $this->assertNull(WhatsApp::toInternational('---'));

        BusinessSetting::query()->where('key', 'whatsapp_number')->update(['value' => '+62 812 3456 7890']);
        BusinessSettings::flush();

        $category = $this->makeCategory('Buket', 'buket');
        $product = $this->makeProduct($category, 'Buket & Mawar', 'buket-mawar');

        $url = WhatsApp::productLink($product);
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $url);
        $this->assertStringNotContainsString(' ', $url);
        $this->assertStringContainsString(rawurlencode('Buket & Mawar'), $url);
        $this->assertStringContainsString(rawurlencode(route('public.products.show', 'buket-mawar')), $url);

        $decoded = rawurldecode(parse_url($url, PHP_URL_QUERY) ? substr((string) parse_url($url, PHP_URL_QUERY), 5) : '');
        $this->assertStringContainsString('Buket & Mawar', $decoded);
        $this->assertStringContainsString(route('public.products.show', 'buket-mawar'), $decoded);
        $this->assertStringContainsString('harga terbaru', $decoded);
        $this->assertStringContainsString('ketersediaan', $decoded);
        $this->assertStringContainsString('pemesanan', $decoded);
    }

    public function test_public_routes_have_no_authentication_middleware(): void
    {
        $publicRoutes = [
            'home',
            'public.profile',
            'public.categories.index',
            'public.categories.show',
            'public.products.index',
            'public.products.show',
            'public.catalogs.index',
            'public.catalogs.preview',
            'public.catalogs.download',
            'public.gallery',
            'public.partners',
            'public.faq',
            'public.contact',
        ];

        foreach ($publicRoutes as $name) {
            $route = app('router')->getRoutes()->getByName($name);
            $this->assertNotNull($route, "Route {$name} tidak ditemukan.");
            $this->assertNotContains('auth', $route->gatherMiddleware(), "Route {$name} tidak boleh memerlukan auth.");
        }

        $this->assertNull(app('router')->getRoutes()->getByName('register'));
        $this->assertNull(app('router')->getRoutes()->getByName('login'));
        $this->assertNull(app('router')->getRoutes()->getByName('public.register'));
    }
}
