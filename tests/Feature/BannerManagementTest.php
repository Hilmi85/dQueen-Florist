<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BannerManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->admin = User::factory()->create();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Promo Mawar',
            'subtitle' => 'Diskon 20% minggu ini',
            'button_label' => 'Lihat Katalog',
            'button_link' => '/katalog',
            'is_active' => '1',
            'sort_order' => '1',
        ], $overrides);
    }

    public function test_banner_routes_require_authentication(): void
    {
        $banner = Banner::query()->create([
            'title' => 'Banner Auth',
            'image_path' => 'banners/auth.jpg',
        ]);

        $this->get(route('admin.banners.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.banners.create'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.banners.edit', $banner))->assertRedirect(route('admin.login'));
        $this->post(route('admin.banners.store'), ['title' => 'X'])->assertRedirect(route('admin.login'));
        $this->put(route('admin.banners.update', $banner), ['title' => 'X'])->assertRedirect(route('admin.login'));
        $this->delete(route('admin.banners.destroy', $banner))->assertRedirect(route('admin.login'));
    }

    public function test_index_displays_banners_with_search_filter_sort_and_pagination(): void
    {
        $this->withoutVite();
        Storage::disk('public')->put('banners/cover.jpg', 'image');

        Banner::query()->create([
            'title' => 'Alpha Banner',
            'subtitle' => 'Sub alpha',
            'image_path' => 'banners/cover.jpg',
            'button_label' => 'Belanja',
            'button_link' => '/produk',
            'is_active' => true,
            'sort_order' => 2,
        ]);

        Banner::query()->create([
            'title' => 'Zeta Banner',
            'subtitle' => 'Sub zeta',
            'image_path' => 'banners/zeta.jpg',
            'is_active' => false,
            'sort_order' => 1,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.banners.index'));

        $response->assertOk();
        $response->assertSee('Alpha Banner');
        $response->assertSee('Zeta Banner');
        $response->assertSee('Tambah Banner');

        $search = $this->get(route('admin.banners.index', ['search' => 'Alpha']))->viewData('banners')->pluck('title')->all();
        $this->assertSame(['Alpha Banner'], $search);

        $inactive = $this->get(route('admin.banners.index', ['status' => 'inactive']))->viewData('banners')->pluck('title')->all();
        $this->assertSame(['Zeta Banner'], $inactive);

        $sorted = $this->get(route('admin.banners.index', ['sort' => 'title', 'direction' => 'desc']))->viewData('banners')->pluck('title')->all();
        $this->assertSame(['Zeta Banner', 'Alpha Banner'], $sorted);

        for ($i = 1; $i <= 10; $i++) {
            Banner::query()->create([
                'title' => sprintf('Banner Tambahan %02d', $i),
                'image_path' => 'banners/tambahan-'.$i.'.jpg',
                'sort_order' => $i + 10,
            ]);
        }

        $pageOne = $this->get(route('admin.banners.index'))->viewData('banners');
        $this->assertSame(12, $pageOne->total());
        $this->assertCount(10, $pageOne->items());
        $this->assertCount(2, $this->get(route('admin.banners.index', ['page' => 2]))->viewData('banners')->items());
    }

    public function test_create_and_edit_pages_render_banner_forms(): void
    {
        $this->withoutVite();
        Storage::disk('public')->put('banners/edit.jpg', 'image');

        $banner = Banner::query()->create([
            'title' => 'Banner Edit',
            'image_path' => 'banners/edit.jpg',
            'button_label' => 'Kunjungi',
            'button_link' => 'https://example.com',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.banners.create'))
            ->assertOk()
            ->assertSee('Tambah Banner')
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="button_link"', false);

        $this->get(route('admin.banners.edit', $banner))
            ->assertOk()
            ->assertSee('Edit Banner')
            ->assertSee('Banner Edit')
            ->assertSee('Gambar saat ini')
            ->assertSee('https://example.com');
    }

    public function test_admin_can_store_banner_with_image_and_safe_links(): void
    {
        $image = UploadedFile::fake()->image('promo-banner.jpg', 1200, 675);

        $response = $this->actingAs($this->admin)->post(route('admin.banners.store'), $this->payload([
            'image' => $image,
        ]));

        $response->assertRedirect(route('admin.banners.index'));
        $response->assertSessionHas('success', 'Banner berhasil ditambahkan.');

        $banner = Banner::query()->firstOrFail();
        $this->assertSame('Promo Mawar', $banner->title);
        $this->assertSame('Diskon 20% minggu ini', $banner->subtitle);
        $this->assertSame('Lihat Katalog', $banner->button_label);
        $this->assertSame('/katalog', $banner->button_link);
        $this->assertTrue($banner->is_active);
        $this->assertSame(1, $banner->sort_order);
        $this->assertStringStartsWith('banners/', $banner->image_path);
        $this->assertStringNotContainsString('promo-banner', $banner->image_path);
        Storage::disk('public')->assertExists($banner->image_path);

        $this->post(route('admin.banners.store'), $this->payload([
            'title' => 'Promo Eksternal',
            'button_label' => 'Daftar Sekarang',
            'button_link' => 'https://example.com/promo?ref=banner',
            'image' => UploadedFile::fake()->image('eksternal.png'),
        ]))->assertRedirect(route('admin.banners.index'));

        $external = Banner::query()->where('title', 'Promo Eksternal')->firstOrFail();
        $this->assertSame('https://example.com/promo?ref=banner', $external->button_link);

        $this->post(route('admin.banners.store'), $this->payload([
            'title' => 'Tanpa Tombol',
            'button_label' => '',
            'button_link' => '',
            'image' => UploadedFile::fake()->image('tanpa-tombol.jpg'),
        ]))->assertRedirect(route('admin.banners.index'));

        $withoutButton = Banner::query()->where('title', 'Tanpa Tombol')->firstOrFail();
        $this->assertNull($withoutButton->button_label);
        $this->assertNull($withoutButton->button_link);
    }

    public function test_store_validation_rejects_invalid_image_label_and_unsafe_links(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.banners.create'))
            ->post(route('admin.banners.store'), $this->payload(['title' => '', 'sort_order' => '-1']))
            ->assertSessionHasErrors(['title', 'image', 'sort_order']);

        $this->from(route('admin.banners.create'))
            ->post(route('admin.banners.store'), $this->payload([
                'image' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ]))
            ->assertSessionHasErrors(['image']);

        $this->from(route('admin.banners.create'))
            ->post(route('admin.banners.store'), $this->payload([
                'image' => UploadedFile::fake()->image('besar.jpg')->size(3000),
            ]))
            ->assertSessionHasErrors(['image']);

        $this->from(route('admin.banners.create'))
            ->post(route('admin.banners.store'), $this->payload([
                'button_link' => '',
                'image' => UploadedFile::fake()->image('tombol.jpg'),
            ]))
            ->assertSessionHasErrors(['button_link']);

        $unsafeLinks = [
            'javascript:alert(1)',
            '//evil.example/promo',
            'data:text/html,<script>alert(1)</script>',
            'ftp://example.com/file',
            '/\\evil.example',
            'https://example.com/promo dengan spasi',
            'mailto:admin@example.com',
        ];

        foreach ($unsafeLinks as $index => $unsafeLink) {
            $this->from(route('admin.banners.create'))
                ->post(route('admin.banners.store'), $this->payload([
                    'title' => 'Banner Tidak Aman '.$index,
                    'button_link' => $unsafeLink,
                    'image' => UploadedFile::fake()->image('tidak-aman-'.$index.'.jpg'),
                ]))
                ->assertSessionHasErrors(['button_link']);
        }

        $this->assertSame(0, Banner::query()->count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_admin_can_update_banner_and_replace_or_keep_image(): void
    {
        Storage::disk('public')->put('banners/lama.jpg', 'old-image');

        $banner = Banner::query()->create([
            'title' => 'Banner Lama',
            'subtitle' => 'Sub lama',
            'image_path' => 'banners/lama.jpg',
            'button_label' => 'Tombol Lama',
            'button_link' => '/lama',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->actingAs($this->admin)
            ->put(route('admin.banners.update', $banner), $this->payload([
                'title' => 'Banner Baru',
                'subtitle' => 'Sub baru',
                'button_label' => 'Tombol Baru',
                'button_link' => '/baru',
                'is_active' => '0',
                'sort_order' => '5',
            ]))
            ->assertRedirect(route('admin.banners.index'))
            ->assertSessionHas('success', 'Banner berhasil diperbarui.');

        $banner->refresh();
        $this->assertSame('Banner Baru', $banner->title);
        $this->assertSame('Sub baru', $banner->subtitle);
        $this->assertSame('/baru', $banner->button_link);
        $this->assertFalse($banner->is_active);
        $this->assertSame(5, $banner->sort_order);
        $this->assertSame('banners/lama.jpg', $banner->image_path);
        Storage::disk('public')->assertExists('banners/lama.jpg');

        $newImage = UploadedFile::fake()->image('banner-baru.webp', 1200, 675);

        $this->put(route('admin.banners.update', $banner), $this->payload([
            'title' => 'Banner Baru',
            'button_label' => 'Tombol Baru',
            'button_link' => '/baru',
            'image' => $newImage,
        ]))->assertRedirect(route('admin.banners.index'));

        $banner->refresh();
        $this->assertNotSame('banners/lama.jpg', $banner->image_path);
        $this->assertStringStartsWith('banners/', $banner->image_path);
        Storage::disk('public')->assertMissing('banners/lama.jpg');
        Storage::disk('public')->assertExists($banner->image_path);
    }

    public function test_update_validation_rejects_unsafe_link_and_keeps_existing_data(): void
    {
        Storage::disk('public')->put('banners/tetap.jpg', 'image');

        $banner = Banner::query()->create([
            'title' => 'Banner Tetap',
            'image_path' => 'banners/tetap.jpg',
            'button_label' => 'Aman',
            'button_link' => '/aman',
        ]);

        $this->actingAs($this->admin)
            ->from(route('admin.banners.edit', $banner))
            ->put(route('admin.banners.update', $banner), $this->payload([
                'title' => 'Banner Tetap',
                'button_label' => 'Bahaya',
                'button_link' => 'javascript:alert(1)',
            ]))
            ->assertSessionHasErrors(['button_link']);

        $banner->refresh();
        $this->assertSame('/aman', $banner->button_link);
        $this->assertSame('banners/tetap.jpg', $banner->image_path);
        Storage::disk('public')->assertExists('banners/tetap.jpg');
    }

    public function test_destroy_deletes_banner_and_its_image_file(): void
    {
        Storage::disk('public')->put('banners/hapus.jpg', 'image');

        $banner = Banner::query()->create([
            'title' => 'Banner Hapus',
            'image_path' => 'banners/hapus.jpg',
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.banners.destroy', $banner))
            ->assertRedirect(route('admin.banners.index'))
            ->assertSessionHas('success', 'Banner berhasil dihapus.');

        $this->assertDatabaseMissing('banners', ['id' => $banner->id]);
        Storage::disk('public')->assertMissing('banners/hapus.jpg');
    }
}
