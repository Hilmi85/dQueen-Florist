<?php

namespace Tests\Feature;

use App\Models\BusinessSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LayoutAndComponentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_home_renders_layout_with_settings_and_brand_icons(): void
    {
        $this->withoutVite();

        BusinessSetting::query()->create(['group' => 'profile', 'key' => 'business_name', 'value' => 'dQueen Florist']);
        BusinessSetting::query()->create(['group' => 'profile', 'key' => 'business_tagline', 'value' => 'Bunga untuk Momen Spesial']);
        BusinessSetting::query()->create(['group' => 'location', 'key' => 'address', 'value' => 'Jl. Melati No. 10, Bandung']);
        BusinessSetting::query()->create(['group' => 'contact', 'key' => 'email', 'value' => 'halo@dqueenflorist.test']);
        BusinessSetting::query()->create(['group' => 'contact', 'key' => 'whatsapp_number', 'value' => '081234567890']);
        BusinessSetting::query()->create(['group' => 'social', 'key' => 'instagram_url', 'value' => 'https://instagram.com/dqueenflorist']);
        BusinessSetting::query()->create(['group' => 'social', 'key' => 'tiktok_url', 'value' => 'https://tiktok.com/@dqueenflorist']);
        \App\Support\BusinessSettings::flush();

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('dQueen Florist');
        $response->assertSee('Bunga untuk Momen Spesial');
        $response->assertSee('Jl. Melati No. 10, Bandung');
        $response->assertSee('https://instagram.com/dqueenflorist', false);
        $response->assertSee('https://tiktok.com/@dqueenflorist', false);
        $response->assertSee('data-lucide="menu"', false);
        $response->assertSee('Panel Admin');
        $response->assertSee('<svg', false);
    }

    public function test_public_home_has_safe_fallbacks_without_settings(): void
    {
        $this->withoutVite();

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('dQueen Florist');
        $response->assertSee('Informasi kontak belum diatur.');
    }

    public function test_icon_and_brand_icon_components_render_accessible_svg_markup(): void
    {
        $icon = $this->blade('<x-icon name="tags" :size="21" class="text-primary-600" />');
        $icon->assertSee('data-lucide="tags"', false);
        $icon->assertSee('width="21"', false);
        $icon->assertSee('aria-hidden="true"', false);

        $brand = $this->blade('<x-brand-icon name="whatsapp" :size="20" />');
        $brand->assertSee('<svg', false);
        $brand->assertSee('viewBox="0 0 24 24"', false);
        $brand->assertSee('width="20"', false);

        $unknownBrand = $this->blade('<x-brand-icon name="tidak-ada" />');
        $unknownBrand->assertDontSee('<svg', false);
    }

    public function test_admin_layout_renders_sidebar_topbar_and_lucide_icons(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create(['name' => 'Admin Uji']);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Admin Uji');
        $response->assertSee('Dashboard');
        $response->assertSee('Kategori');
        $response->assertSee('Produk');
        $response->assertSee('Pengaturan Usaha');
        $response->assertSee('Lewati ke konten');
        $response->assertSee('data-lucide="layout-dashboard"', false);
        $response->assertSee('data-lucide="tags"', false);
        $response->assertSee('data-lucide="flower-2"', false);
        $response->assertSee('aria-label="Buka menu"', false);
        $response->assertSee('aria-label="Sidebar Admin"', false);
    }

    public function test_missing_page_uses_custom_error_state_view(): void
    {
        $this->withoutVite();

        $response = $this->get('/halaman-yang-tidak-ada');

        $response->assertNotFound();
        $response->assertSee('Halaman tidak ditemukan');
        $response->assertSee('Kembali ke Beranda');
    }
}
