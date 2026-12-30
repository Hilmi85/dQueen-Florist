<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Catalog;
use App\Models\Category;
use App\Models\Faq;
use App\Models\GalleryItem;
use App\Models\Partner;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_admin_login_from_protected_routes(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/admin/categories')->assertRedirect(route('admin.login'));
        $this->get('/admin/categories/create')->assertRedirect(route('admin.login'));
    }

    public function test_admin_login_page_renders_with_expected_named_routes(): void
    {
        $this->withoutVite();

        $response = $this->get(route('admin.login'));

        $response->assertOk();
        $response->assertSee('Selamat datang kembali');
        $response->assertSee('name="email"', false);
        $response->assertSee('name="password"', false);
        $response->assertSee('data-lucide="mail"', false);

        $this->assertTrue(Route::has('admin.login'));
        $this->assertTrue(Route::has('admin.login.store'));
        $this->assertTrue(Route::has('admin.logout'));
        $this->assertTrue(Route::has('admin.dashboard'));
        $this->assertFalse(Route::has('register'));
        $this->assertFalse(Route::has('password.request'));
    }

    public function test_public_registration_route_does_not_exist(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_admin_can_login_with_valid_credentials_and_session_is_regenerated(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@dqueenflorist.test',
            'password' => 'RahasiaAdmin123!',
        ]);

        $this->assertTrue(Hash::check('RahasiaAdmin123!', $admin->password));
        $this->assertNotSame('RahasiaAdmin123!', $admin->password);

        $oldSessionId = session()->getId();

        $response = $this->post('/admin/login', [
            'email' => 'ADMIN@dqueenflorist.test',
            'password' => 'RahasiaAdmin123!',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
        $this->assertNotSame($oldSessionId, session()->getId());

        $this->get('/admin')->assertOk()->assertSee($admin->name);
    }

    public function test_wrong_credentials_are_rejected_with_safe_message(): void
    {
        User::factory()->create([
            'email' => 'admin@dqueenflorist.test',
            'password' => 'RahasiaAdmin123!',
        ]);

        $this->from('/admin/login')
            ->post('/admin/login', [
                'email' => 'admin@dqueenflorist.test',
                'password' => 'password-salah',
            ])
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertSame(
            'Email atau password yang Anda masukkan salah.',
            session('errors')->first('email'),
        );
    }

    public function test_login_validation_requires_valid_email_and_password(): void
    {
        $this->from('/admin/login')
            ->post('/admin/login', ['email' => 'bukan-email', 'password' => ''])
            ->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        User::factory()->create([
            'email' => 'admin@dqueenflorist.test',
            'password' => 'RahasiaAdmin123!',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->from('/admin/login')->post('/admin/login', [
                'email' => 'admin@dqueenflorist.test',
                'password' => 'salah',
            ])->assertSessionHasErrors('email');
        }

        $response = $this->from('/admin/login')->post('/admin/login', [
            'email' => 'admin@dqueenflorist.test',
            'password' => 'RahasiaAdmin123!',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak percobaan login', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_authenticated_admin_is_redirected_away_from_login_page(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->get('/admin/login')->assertRedirect(route('admin.dashboard'));
    }

    public function test_admin_can_logout_and_session_is_invalidated(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin);
        $oldSessionId = session()->getId();

        $response = $this->post('/admin/logout');

        $response->assertRedirect(route('admin.login'));
        $this->assertGuest();
        $this->assertNotSame($oldSessionId, session()->getId());

        $this->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_dashboard_shows_correct_summary_counts_and_recent_products(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create();

        $activeCategory = Category::query()->create(['name' => 'Buket', 'slug' => 'buket', 'is_active' => true]);
        Category::query()->create(['name' => 'Nonaktif', 'slug' => 'nonaktif', 'is_active' => false]);

        Product::query()->create([
            'category_id' => $activeCategory->id,
            'name' => 'Produk Tersedia',
            'slug' => 'produk-tersedia',
            'is_available' => true,
            'is_featured' => true,
            'is_popular' => true,
            'is_bestseller' => true,
            'is_active' => true,
        ]);
        Product::query()->create([
            'category_id' => $activeCategory->id,
            'name' => 'Produk Tidak Tersedia',
            'slug' => 'produk-tidak-tersedia',
            'is_available' => false,
            'is_active' => false,
        ]);

        Catalog::query()->create(['title' => 'Katalog 2026', 'pdf_path' => 'catalogs/a.pdf']);
        Banner::query()->create(['title' => 'Promo', 'image_path' => 'banners/a.jpg']);
        GalleryItem::query()->create(['title' => 'Galeri A', 'image_path' => 'gallery/a.jpg']);
        Partner::query()->create(['name' => 'Mitra A', 'logo_path' => 'partners/a.png']);
        Faq::query()->create(['question' => 'Tanya?', 'answer' => 'Jawab.']);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Halo, '.$admin->name);
        $response->assertSee('Produk Terbaru');

        $response->assertViewHas('summaryCards', function (array $cards) {
            $byLabel = collect($cards)->keyBy('label');

            return $byLabel['Kategori']['total'] === 2
                && $byLabel['Kategori']['active'] === 1
                && $byLabel['Produk']['total'] === 2
                && $byLabel['Produk']['active'] === 1
                && $byLabel['Katalog']['total'] === 1
                && $byLabel['Banner']['total'] === 1
                && $byLabel['Galeri']['total'] === 1
                && $byLabel['Mitra']['total'] === 1
                && $byLabel['FAQ']['total'] === 1;
        });

        $response->assertViewHas('productSummary', [
            'available' => 1,
            'unavailable' => 1,
            'featured' => 1,
            'popular' => 1,
            'bestseller' => 1,
        ]);

        $response->assertViewHas('recentProducts', fn ($products) => $products->count() === 2);
    }
}
