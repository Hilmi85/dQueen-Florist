<?php

namespace Tests\Feature;

use App\Models\BusinessSetting;
use App\Models\Catalog;
use App\Models\Faq;
use App\Models\GalleryItem;
use App\Models\Partner;
use App\Support\BusinessSettings;
use App\Support\WhatsApp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicContentPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
        BusinessSettings::flush();

        $settings = [
            ['profile', 'business_name', 'dQueen Florist Konten'],
            ['profile', 'business_tagline', 'Rangkaian Bunga & Hadiah Spesial'],
            ['profile', 'business_description', 'Deskripsi resmi dQueen Florist untuk halaman publik.'],
            ['location', 'address', 'Jl. Kenanga No. 5, Bandung'],
            ['location', 'operating_hours', "Senin - Minggu\n08.00 - 21.00 WIB"],
            ['location', 'maps_url', 'https://maps.google.com/?q=jl+kenanga+bandung'],
            ['contact', 'phone', '022-1234567'],
            ['contact', 'email', 'kontak@dqueenflorist.test'],
            ['contact', 'whatsapp_number', '0813-1111-2222'],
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

    private function makeCatalog(string $title, array $overrides = []): Catalog
    {
        return Catalog::query()->create(array_merge([
            'title' => $title,
            'description' => 'Deskripsi '.$title,
            'pdf_path' => 'catalogs/pdf/'.str()->slug($title).'.pdf',
            'is_active' => true,
            'sort_order' => 1,
        ], $overrides));
    }

    public function test_catalog_index_shows_only_active_ordered_catalogs_and_empty_state(): void
    {
        $this->withoutVite();

        $empty = $this->get(route('public.catalogs.index'));
        $empty->assertOk();
        $empty->assertSee('Belum ada katalog aktif');

        $second = $this->makeCatalog('Katalog Kedua', ['sort_order' => 2, 'thumbnail_path' => 'catalogs/thumbnails/kedua.jpg']);
        $first = $this->makeCatalog('Katalog Pertama', ['sort_order' => 1]);
        $inactive = $this->makeCatalog('Katalog Nonaktif', ['sort_order' => 0, 'is_active' => false]);
        $deleted = $this->makeCatalog('Katalog Terhapus', ['sort_order' => 0]);
        $deleted->delete();

        $response = $this->get(route('public.catalogs.index'));

        $response->assertOk();
        $response->assertSeeInOrder(['Katalog Pertama', 'Katalog Kedua']);
        $response->assertSee('Deskripsi Katalog Pertama');
        $response->assertSee(route('public.catalogs.preview', $first), false);
        $response->assertSee(route('public.catalogs.download', $first), false);
        $response->assertSee('catalogs/thumbnails/kedua.jpg', false);
        $response->assertSee('Pratinjau');
        $response->assertSee('Unduh PDF');
        $response->assertSee('data-lucide="download"', false);
        $response->assertDontSee('Katalog Nonaktif');
        $response->assertDontSee('Katalog Terhapus');
        $this->assertSame(['Katalog Pertama', 'Katalog Kedua'], $response->viewData('catalogs')->pluck('title')->all());
    }

    public function test_active_catalog_preview_returns_inline_pdf_and_download_returns_attachment(): void
    {
        $catalog = $this->makeCatalog('Katalog Bunga 2026');
        Storage::disk('local')->put($catalog->pdf_path, '%PDF-1.4 isi katalog uji');

        $preview = $this->get(route('public.catalogs.preview', $catalog));
        $preview->assertOk();
        $preview->assertHeader('Content-Type', 'application/pdf');
        $preview->assertHeader('X-Content-Type-Options', 'nosniff');
        $previewDisposition = (string) $preview->headers->get('Content-Disposition');
        $this->assertStringContainsString('inline', $previewDisposition);
        $this->assertStringContainsString('katalog-bunga-2026.pdf', $previewDisposition);
        $this->assertSame('%PDF-1.4 isi katalog uji', $preview->streamedContent());

        $download = $this->get(route('public.catalogs.download', $catalog));
        $download->assertOk();
        $download->assertHeader('Content-Type', 'application/pdf');
        $download->assertHeader('X-Content-Type-Options', 'nosniff');
        $downloadDisposition = (string) $download->headers->get('Content-Disposition');
        $this->assertStringContainsString('attachment', $downloadDisposition);
        $this->assertStringContainsString('katalog-bunga-2026.pdf', $downloadDisposition);
        $this->assertSame('%PDF-1.4 isi katalog uji', $download->streamedContent());
    }

    public function test_catalog_preview_and_download_are_404_for_inactive_deleted_or_missing_files(): void
    {
        $active = $this->makeCatalog('Katalog Aktif');
        $inactive = $this->makeCatalog('Katalog Nonaktif', ['is_active' => false]);
        $deleted = $this->makeCatalog('Katalog Terhapus');

        Storage::disk('local')->put($active->pdf_path, '%PDF aktif');
        Storage::disk('local')->put($inactive->pdf_path, '%PDF nonaktif');
        Storage::disk('local')->put($deleted->pdf_path, '%PDF terhapus');

        $deleted->delete();

        $this->get(route('public.catalogs.preview', $inactive))->assertNotFound();
        $this->get(route('public.catalogs.download', $inactive))->assertNotFound();
        $this->get(route('public.catalogs.preview', $deleted))->assertNotFound();
        $this->get(route('public.catalogs.download', $deleted))->assertNotFound();

        Storage::disk('local')->delete($active->pdf_path);
        $this->get(route('public.catalogs.preview', $active))->assertNotFound();
        $this->get(route('public.catalogs.download', $active))->assertNotFound();
    }

    public function test_catalog_preview_rejects_pdf_paths_outside_private_catalog_directory(): void
    {
        Storage::disk('local')->put('.env', 'APP_KEY=secret');
        $catalog = $this->makeCatalog('Katalog Path Jahat', ['pdf_path' => '../../.env']);

        $this->get(route('public.catalogs.preview', $catalog))->assertNotFound();
        $this->get(route('public.catalogs.download', $catalog))->assertNotFound();

        $catalog->update(['pdf_path' => '/etc/passwd']);
        $this->get(route('public.catalogs.preview', $catalog->fresh()))->assertNotFound();
    }

    public function test_catalog_pdf_is_not_exposed_through_public_storage_disk(): void
    {
        $catalog = $this->makeCatalog('Katalog Privat');
        Storage::disk('local')->put($catalog->pdf_path, '%PDF privat');

        $this->assertFalse(Storage::disk('public')->exists($catalog->pdf_path));
        $this->assertFileDoesNotExist(public_path('storage/'.$catalog->pdf_path));
    }

    public function test_gallery_page_shows_only_active_ordered_items_with_accessible_lightbox(): void
    {
        $this->withoutVite();

        $empty = $this->get(route('public.gallery'));
        $empty->assertOk();
        $empty->assertSee('Belum ada foto galeri');

        $second = GalleryItem::query()->create([
            'title' => 'Dekorasi Pernikahan',
            'description' => 'Dekorasi bunga acara pernikahan.',
            'image_path' => 'gallery/kedua.jpg',
            'is_active' => true,
            'sort_order' => 2,
        ]);
        $first = GalleryItem::query()->create([
            'title' => 'Buket Wisuda',
            'description' => 'Buket bunga wisuda.',
            'image_path' => 'gallery/pertama.jpg',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        GalleryItem::query()->create([
            'title' => 'Galeri Nonaktif',
            'image_path' => 'gallery/nonaktif.jpg',
            'is_active' => false,
        ]);
        $deleted = GalleryItem::query()->create([
            'title' => 'Galeri Terhapus',
            'image_path' => 'gallery/terhapus.jpg',
            'is_active' => true,
        ]);
        $deleted->delete();

        $response = $this->get(route('public.gallery'));

        $response->assertOk();
        $response->assertSeeInOrder(['Buket Wisuda', 'Dekorasi Pernikahan']);
        $response->assertSee('gallery/pertama.jpg', false);
        $response->assertSee('gallery/kedua.jpg', false);
        $response->assertDontSee('Galeri Nonaktif');
        $response->assertDontSee('Galeri Terhapus');
        $response->assertSee('aria-modal="true"', false);
        $response->assertSee('Tutup pratinjau galeri');
        $response->assertSee('Perbesar foto galeri: Buket Wisuda');
        $response->assertSee('Foto sebelumnya');
        $response->assertSee('Foto berikutnya');
        $response->assertSee('x-cloak', false);
        $this->assertSame(['Buket Wisuda', 'Dekorasi Pernikahan'], $response->viewData('galleryItems')->pluck('title')->all());
        $this->assertNotSame($first->id, $second->id);
    }

    public function test_partners_page_shows_only_active_ordered_partners_and_safe_links(): void
    {
        $this->withoutVite();

        $empty = $this->get(route('public.partners'));
        $empty->assertOk();
        $empty->assertSee('Belum ada mitra aktif');

        $second = Partner::query()->create([
            'name' => 'Mitra Kedua',
            'description' => 'Deskripsi mitra kedua.',
            'logo_path' => 'partners/kedua.png',
            'website_url' => 'https://mitra-dua.example',
            'is_active' => true,
            'sort_order' => 2,
        ]);
        $first = Partner::query()->create([
            'name' => 'Mitra Pertama',
            'description' => 'Deskripsi mitra pertama.',
            'logo_path' => 'partners/pertama.png',
            'website_url' => 'https://mitra-satu.example',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $dangerous = Partner::query()->create([
            'name' => 'Mitra Tautan Jahat',
            'logo_path' => 'partners/jahat.png',
            'website_url' => 'javascript:alert(1)',
            'is_active' => true,
            'sort_order' => 3,
        ]);
        Partner::query()->create([
            'name' => 'Mitra Nonaktif',
            'logo_path' => 'partners/nonaktif.png',
            'is_active' => false,
        ]);

        $response = $this->get(route('public.partners'));

        $response->assertOk();
        $response->assertSeeInOrder(['Mitra Pertama', 'Mitra Kedua']);
        $response->assertSee('partners/pertama.png', false);
        $response->assertSee('partners/kedua.png', false);
        $response->assertSee('https://mitra-satu.example', false);
        $response->assertSee('https://mitra-dua.example', false);
        $response->assertSee('target="_blank"', false);
        $response->assertSee('rel="noopener noreferrer"', false);
        $response->assertSee('Kunjungi Website');
        $response->assertDontSee('javascript:alert(1)', false);
        $response->assertDontSee('Mitra Nonaktif');
        $response->assertSee('Mitra Tautan Jahat');

        $this->assertSame(['Mitra Pertama', 'Mitra Kedua', 'Mitra Tautan Jahat'], $response->viewData('partners')->pluck('name')->all());
        $this->assertSame('https://mitra-satu.example', $first->website_url);
        $this->assertSame('https://mitra-dua.example', $second->website_url);
        $this->assertNotSame($first->id, $second->id);
        $this->assertNotSame($first->id, $dangerous->id);
    }

    public function test_faq_page_shows_only_active_ordered_faqs_in_accessible_accordion(): void
    {
        $this->withoutVite();

        $empty = $this->get(route('public.faq'));
        $empty->assertOk();
        $empty->assertSee('Belum ada FAQ aktif');

        $second = Faq::query()->create([
            'question' => 'Pertanyaan Kedua?',
            'answer' => 'Jawaban kedua yang aman.',
            'is_active' => true,
            'sort_order' => 2,
        ]);
        $first = Faq::query()->create([
            'question' => 'Pertanyaan Pertama?',
            'answer' => "Jawaban pertama baris satu.\n<script>alert('xss')</script>",
            'is_active' => true,
            'sort_order' => 1,
        ]);
        Faq::query()->create([
            'question' => 'Pertanyaan Nonaktif?',
            'answer' => 'Tidak boleh tampil.',
            'is_active' => false,
        ]);
        $deleted = Faq::query()->create([
            'question' => 'Pertanyaan Terhapus?',
            'answer' => 'Tidak boleh tampil juga.',
            'is_active' => true,
        ]);
        $deleted->delete();

        $response = $this->get(route('public.faq'));

        $response->assertOk();
        $response->assertSeeInOrder(['Pertanyaan Pertama?', 'Pertanyaan Kedua?']);
        $response->assertSee('Jawaban pertama baris satu.');
        $response->assertDontSee('<script>alert(\'xss\')</script>', false);
        $response->assertSee('&lt;script&gt;alert(&#039;xss&#039;)&lt;/script&gt;', false);
        $response->assertDontSee('Pertanyaan Nonaktif?');
        $response->assertDontSee('Pertanyaan Terhapus?');
        $response->assertSee('aria-expanded="false"', false);
        $response->assertSee('aria-controls="faq-panel-0"', false);
        $response->assertSee('id="faq-panel-0"', false);
        $response->assertSee('role="region"', false);
        $response->assertSee('aria-labelledby="faq-button-0"', false);
        $response->assertSee('x-cloak', false);
        $this->assertSame(['Pertanyaan Pertama?', 'Pertanyaan Kedua?'], $response->viewData('faqs')->pluck('question')->all());
        $this->assertNotSame($first->id, $second->id);
    }

    public function test_contact_page_shows_business_settings_maps_social_media_and_whatsapp_cta(): void
    {
        $this->withoutVite();

        $response = $this->get(route('public.contact'));

        $response->assertOk();
        $response->assertSee('dQueen Florist Konten');
        $response->assertSee('Jl. Kenanga No. 5, Bandung');
        $response->assertSee('Senin - Minggu');
        $response->assertSee('08.00 - 21.00 WIB');
        $response->assertSee('022-1234567');
        $response->assertSee('tel:0221234567', false);
        $response->assertSee('kontak@dqueenflorist.test');
        $response->assertSee('mailto:kontak@dqueenflorist.test', false);
        $response->assertSee('0813-1111-2222');
        $response->assertSee('https://maps.google.com/?q=jl+kenanga+bandung', false);
        $response->assertSee('https://instagram.com/dqueenflorist', false);
        $response->assertSee('https://facebook.com/dqueenflorist', false);
        $response->assertSee('https://tiktok.com/@dqueenflorist', false);
        $response->assertSee('target="_blank"', false);
        $response->assertSee('rel="noopener noreferrer"', false);
        $response->assertSee(WhatsApp::generalLink('Halo dQueen Florist Konten, saya ingin bertanya mengenai produk dan layanan.'), false);
        $response->assertSee(WhatsApp::generalLink(), false);

        $generalLink = WhatsApp::generalLink();
        $this->assertStringStartsWith('https://wa.me/6281311112222?text=', $generalLink);
        $this->assertStringContainsString(rawurlencode('Halo dQueen Florist Konten, saya ingin bertanya mengenai produk dan layanan.'), $generalLink);
    }

    public function test_contact_page_uses_safe_fallbacks_when_settings_are_empty(): void
    {
        $this->withoutVite();

        BusinessSetting::query()->delete();
        BusinessSettings::flush();

        $response = $this->get(route('public.contact'));

        $response->assertOk();
        $response->assertSee('Informasi kontak belum diatur.');
        $response->assertDontSee('https://wa.me/', false);
        $response->assertSee('Informasi kontak belum diatur.', false);
    }

    public function test_contact_and_layout_do_not_render_unsafe_map_or_social_urls(): void
    {
        $this->withoutVite();

        BusinessSetting::query()->where('key', 'maps_url')->update(['value' => 'javascript:alert(1)']);
        BusinessSetting::query()->where('key', 'instagram_url')->update(['value' => 'data:text/html,<script>alert(1)</script>']);
        BusinessSettings::flush();

        $response = $this->get(route('public.contact'));

        $response->assertOk();
        $response->assertDontSee('javascript:alert(1)', false);
        $response->assertDontSee('data:text/html', false);
        $response->assertSee('Tautan peta belum tersedia.');
        $response->assertSee('https://facebook.com/dqueenflorist', false);
    }

    public function test_layout_footer_matches_contact_information(): void
    {
        $this->withoutVite();

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('Jl. Kenanga No. 5, Bandung');
        $response->assertSee('kontak@dqueenflorist.test');
        $response->assertSee('0813-1111-2222');
        $response->assertSee('https://maps.google.com/?q=jl+kenanga+bandung', false);
        $response->assertSee('https://instagram.com/dqueenflorist', false);
    }
}
