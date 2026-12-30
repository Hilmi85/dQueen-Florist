<?php

namespace Tests\Feature;

use App\Models\Partner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PartnerManagementTest extends TestCase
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
            'name' => 'Taman Bunga Nusantara',
            'website_url' => 'https://tamanbunga.example',
            'description' => 'Mitra penyedia bunga segar.',
            'is_active' => '1',
            'sort_order' => '2',
        ], $overrides);
    }

    public function test_partner_routes_require_authentication(): void
    {
        $partner = Partner::query()->create([
            'name' => 'Mitra Auth',
            'logo_path' => 'partners/auth.png',
        ]);

        $this->get(route('admin.partners.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.partners.create'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.partners.edit', $partner))->assertRedirect(route('admin.login'));
        $this->post(route('admin.partners.store'), ['name' => 'X'])->assertRedirect(route('admin.login'));
        $this->put(route('admin.partners.update', $partner), ['name' => 'X'])->assertRedirect(route('admin.login'));
        $this->delete(route('admin.partners.destroy', $partner))->assertRedirect(route('admin.login'));
    }

    public function test_index_displays_partners_with_search_filter_sort_and_pagination(): void
    {
        $this->withoutVite();
        Storage::disk('public')->put('partners/alpha.png', 'logo');

        Partner::query()->create([
            'name' => 'Alpha Florist',
            'logo_path' => 'partners/alpha.png',
            'website_url' => 'https://alpha.example',
            'description' => 'Mitra alpha',
            'is_active' => true,
            'sort_order' => 2,
        ]);

        Partner::query()->create([
            'name' => 'Zeta Dekorasi',
            'logo_path' => 'partners/zeta.png',
            'website_url' => 'https://zeta.example',
            'description' => 'Mitra zeta',
            'is_active' => false,
            'sort_order' => 1,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.partners.index'));

        $response->assertOk();
        $response->assertSee('Alpha Florist');
        $response->assertSee('Zeta Dekorasi');
        $response->assertSee('https://alpha.example');
        $response->assertSee('Tambah Mitra');

        $search = $this->get(route('admin.partners.index', ['search' => 'Alpha']))->viewData('partners')->pluck('name')->all();
        $this->assertSame(['Alpha Florist'], $search);

        $inactive = $this->get(route('admin.partners.index', ['status' => 'inactive']))->viewData('partners')->pluck('name')->all();
        $this->assertSame(['Zeta Dekorasi'], $inactive);

        $sorted = $this->get(route('admin.partners.index', ['sort' => 'name', 'direction' => 'desc']))->viewData('partners')->pluck('name')->all();
        $this->assertSame(['Zeta Dekorasi', 'Alpha Florist'], $sorted);

        for ($i = 1; $i <= 10; $i++) {
            Partner::query()->create([
                'name' => sprintf('Mitra Tambahan %02d', $i),
                'logo_path' => 'partners/tambahan-'.$i.'.png',
                'sort_order' => $i + 10,
            ]);
        }

        $pageOne = $this->get(route('admin.partners.index'))->viewData('partners');
        $this->assertSame(12, $pageOne->total());
        $this->assertCount(10, $pageOne->items());
        $this->assertCount(2, $this->get(route('admin.partners.index', ['page' => 2]))->viewData('partners')->items());
    }

    public function test_create_and_edit_pages_render_partner_forms(): void
    {
        $this->withoutVite();
        Storage::disk('public')->put('partners/edit.png', 'logo');

        $partner = Partner::query()->create([
            'name' => 'Mitra Edit',
            'logo_path' => 'partners/edit.png',
            'website_url' => 'https://edit.example',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.partners.create'))
            ->assertOk()
            ->assertSee('Tambah Mitra')
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="logo"', false)
            ->assertSee('name="website_url"', false);

        $this->get(route('admin.partners.edit', $partner))
            ->assertOk()
            ->assertSee('Edit Mitra')
            ->assertSee('Mitra Edit')
            ->assertSee('Gambar saat ini')
            ->assertSee('https://edit.example');
    }

    public function test_admin_can_store_partner_with_logo_and_optional_website(): void
    {
        $logo = UploadedFile::fake()->image('logo-mitra.png', 400, 400);

        $response = $this->actingAs($this->admin)->post(route('admin.partners.store'), $this->payload([
            'logo' => $logo,
        ]));

        $response->assertRedirect(route('admin.partners.index'));
        $response->assertSessionHas('success', 'Mitra berhasil ditambahkan.');

        $partner = Partner::query()->firstOrFail();
        $this->assertSame('Taman Bunga Nusantara', $partner->name);
        $this->assertSame('https://tamanbunga.example', $partner->website_url);
        $this->assertSame('Mitra penyedia bunga segar.', $partner->description);
        $this->assertTrue($partner->is_active);
        $this->assertSame(2, $partner->sort_order);
        $this->assertStringStartsWith('partners/', $partner->logo_path);
        $this->assertStringNotContainsString('logo-mitra', $partner->logo_path);
        Storage::disk('public')->assertExists($partner->logo_path);

        $this->post(route('admin.partners.store'), $this->payload([
            'name' => 'Mitra Tanpa Website',
            'website_url' => '',
            'logo' => UploadedFile::fake()->image('tanpa-website.jpg'),
        ]))->assertRedirect(route('admin.partners.index'));

        $withoutWebsite = Partner::query()->where('name', 'Mitra Tanpa Website')->firstOrFail();
        $this->assertNull($withoutWebsite->website_url);
    }

    public function test_store_validation_rejects_invalid_fields_logo_and_website_urls(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.partners.create'))
            ->post(route('admin.partners.store'), $this->payload([
                'name' => '',
                'sort_order' => '-1',
            ]))
            ->assertSessionHasErrors(['name', 'logo', 'sort_order']);

        $this->from(route('admin.partners.create'))
            ->post(route('admin.partners.store'), $this->payload([
                'logo' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ]))
            ->assertSessionHasErrors(['logo']);

        $this->from(route('admin.partners.create'))
            ->post(route('admin.partners.store'), $this->payload([
                'logo' => UploadedFile::fake()->image('besar.jpg')->size(3000),
            ]))
            ->assertSessionHasErrors(['logo']);

        $invalidUrls = [
            'javascript:alert(1)',
            'ftp://example.com',
            '//evil.example',
            'bukan-url',
            'https://contoh.com/path dengan spasi',
            'data:text/html,<script>alert(1)</script>',
        ];

        foreach ($invalidUrls as $index => $url) {
            $this->from(route('admin.partners.create'))
                ->post(route('admin.partners.store'), $this->payload([
                    'name' => 'Mitra Tidak Valid '.$index,
                    'website_url' => $url,
                    'logo' => UploadedFile::fake()->image('tidak-valid-'.$index.'.png'),
                ]))
                ->assertSessionHasErrors(['website_url']);
        }

        $this->assertSame(0, Partner::query()->count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_admin_can_update_partner_and_replace_or_keep_logo(): void
    {
        Storage::disk('public')->put('partners/lama.png', 'old-logo');

        $partner = Partner::query()->create([
            'name' => 'Mitra Lama',
            'logo_path' => 'partners/lama.png',
            'website_url' => 'https://lama.example',
            'description' => 'Deskripsi lama',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->actingAs($this->admin)
            ->put(route('admin.partners.update', $partner), $this->payload([
                'name' => 'Mitra Baru',
                'website_url' => 'https://baru.example',
                'description' => 'Deskripsi baru',
                'is_active' => '0',
                'sort_order' => '5',
            ]))
            ->assertRedirect(route('admin.partners.index'))
            ->assertSessionHas('success', 'Mitra berhasil diperbarui.');

        $partner->refresh();
        $this->assertSame('Mitra Baru', $partner->name);
        $this->assertSame('https://baru.example', $partner->website_url);
        $this->assertSame('Deskripsi baru', $partner->description);
        $this->assertFalse($partner->is_active);
        $this->assertSame(5, $partner->sort_order);
        $this->assertSame('partners/lama.png', $partner->logo_path);
        Storage::disk('public')->assertExists('partners/lama.png');

        $newLogo = UploadedFile::fake()->image('logo-baru.webp', 300, 300);

        $this->put(route('admin.partners.update', $partner), $this->payload([
            'name' => 'Mitra Baru',
            'website_url' => 'https://baru.example',
            'logo' => $newLogo,
        ]))->assertRedirect(route('admin.partners.index'));

        $partner->refresh();
        $this->assertNotSame('partners/lama.png', $partner->logo_path);
        $this->assertStringStartsWith('partners/', $partner->logo_path);
        Storage::disk('public')->assertMissing('partners/lama.png');
        Storage::disk('public')->assertExists($partner->logo_path);
    }

    public function test_update_validation_rejects_invalid_website_and_keeps_existing_data(): void
    {
        Storage::disk('public')->put('partners/tetap.png', 'logo');

        $partner = Partner::query()->create([
            'name' => 'Mitra Tetap',
            'logo_path' => 'partners/tetap.png',
            'website_url' => 'https://tetap.example',
        ]);

        $this->actingAs($this->admin)
            ->from(route('admin.partners.edit', $partner))
            ->put(route('admin.partners.update', $partner), $this->payload([
                'name' => 'Mitra Tetap',
                'website_url' => 'javascript:alert(1)',
            ]))
            ->assertSessionHasErrors(['website_url']);

        $partner->refresh();
        $this->assertSame('https://tetap.example', $partner->website_url);
        $this->assertSame('partners/tetap.png', $partner->logo_path);
        Storage::disk('public')->assertExists('partners/tetap.png');
    }

    public function test_destroy_deletes_partner_and_logo_file(): void
    {
        Storage::disk('public')->put('partners/hapus.png', 'logo');

        $partner = Partner::query()->create([
            'name' => 'Mitra Hapus',
            'logo_path' => 'partners/hapus.png',
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.partners.destroy', $partner))
            ->assertRedirect(route('admin.partners.index'))
            ->assertSessionHas('success', 'Mitra berhasil dihapus.');

        $this->assertDatabaseMissing('partners', ['id' => $partner->id]);
        Storage::disk('public')->assertMissing('partners/hapus.png');
    }
}
