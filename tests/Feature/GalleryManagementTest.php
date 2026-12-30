<?php

namespace Tests\Feature;

use App\Models\GalleryItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GalleryManagementTest extends TestCase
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
            'title' => 'Dekorasi Pernikahan',
            'description' => 'Dekorasi bunga segar di taman.',
            'is_active' => '1',
            'sort_order' => '3',
        ], $overrides);
    }

    public function test_gallery_routes_require_authentication(): void
    {
        $gallery = GalleryItem::query()->create([
            'title' => 'Galeri Auth',
            'image_path' => 'gallery/auth.jpg',
        ]);

        $this->get(route('admin.gallery.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.gallery.create'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.gallery.edit', $gallery))->assertRedirect(route('admin.login'));
        $this->post(route('admin.gallery.store'), ['title' => 'X'])->assertRedirect(route('admin.login'));
        $this->put(route('admin.gallery.update', $gallery), ['title' => 'X'])->assertRedirect(route('admin.login'));
        $this->delete(route('admin.gallery.destroy', $gallery))->assertRedirect(route('admin.login'));
    }

    public function test_index_displays_gallery_with_search_filter_sort_and_pagination(): void
    {
        $this->withoutVite();
        Storage::disk('public')->put('gallery/cover.jpg', 'image');

        GalleryItem::query()->create([
            'title' => 'Alpha Galeri',
            'description' => 'Deskripsi alpha',
            'image_path' => 'gallery/cover.jpg',
            'is_active' => true,
            'sort_order' => 2,
        ]);

        GalleryItem::query()->create([
            'title' => 'Zeta Galeri',
            'description' => 'Deskripsi zeta',
            'image_path' => 'gallery/zeta.jpg',
            'is_active' => false,
            'sort_order' => 1,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.gallery.index'));

        $response->assertOk();
        $response->assertSee('Alpha Galeri');
        $response->assertSee('Zeta Galeri');
        $response->assertSee('Tambah Item Galeri');

        $search = $this->get(route('admin.gallery.index', ['search' => 'Alpha']))->viewData('galleryItems')->pluck('title')->all();
        $this->assertSame(['Alpha Galeri'], $search);

        $inactive = $this->get(route('admin.gallery.index', ['status' => 'inactive']))->viewData('galleryItems')->pluck('title')->all();
        $this->assertSame(['Zeta Galeri'], $inactive);

        $sorted = $this->get(route('admin.gallery.index', ['sort' => 'title', 'direction' => 'desc']))->viewData('galleryItems')->pluck('title')->all();
        $this->assertSame(['Zeta Galeri', 'Alpha Galeri'], $sorted);

        for ($i = 1; $i <= 10; $i++) {
            GalleryItem::query()->create([
                'title' => sprintf('Galeri Tambahan %02d', $i),
                'image_path' => 'gallery/tambahan-'.$i.'.jpg',
                'sort_order' => $i + 10,
            ]);
        }

        $pageOne = $this->get(route('admin.gallery.index'))->viewData('galleryItems');
        $this->assertSame(12, $pageOne->total());
        $this->assertCount(10, $pageOne->items());
        $this->assertCount(2, $this->get(route('admin.gallery.index', ['page' => 2]))->viewData('galleryItems')->items());
    }

    public function test_create_and_edit_pages_render_gallery_forms(): void
    {
        $this->withoutVite();
        Storage::disk('public')->put('gallery/edit.jpg', 'image');

        $galleryItem = GalleryItem::query()->create([
            'title' => 'Galeri Edit',
            'image_path' => 'gallery/edit.jpg',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.gallery.create'))
            ->assertOk()
            ->assertSee('Tambah Item Galeri')
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="image"', false);

        $this->get(route('admin.gallery.edit', $galleryItem))
            ->assertOk()
            ->assertSee('Edit Item Galeri')
            ->assertSee('Galeri Edit')
            ->assertSee('Gambar saat ini');
    }

    public function test_admin_can_store_gallery_item_with_image(): void
    {
        $image = UploadedFile::fake()->image('dekorasi.jpg', 800, 800);

        $response = $this->actingAs($this->admin)->post(route('admin.gallery.store'), $this->payload([
            'image' => $image,
        ]));

        $response->assertRedirect(route('admin.gallery.index'));
        $response->assertSessionHas('success', 'Item galeri berhasil ditambahkan.');

        $galleryItem = GalleryItem::query()->firstOrFail();
        $this->assertSame('Dekorasi Pernikahan', $galleryItem->title);
        $this->assertSame('Dekorasi bunga segar di taman.', $galleryItem->description);
        $this->assertTrue($galleryItem->is_active);
        $this->assertSame(3, $galleryItem->sort_order);
        $this->assertStringStartsWith('gallery/', $galleryItem->image_path);
        $this->assertStringNotContainsString('dekorasi', $galleryItem->image_path);
        Storage::disk('public')->assertExists($galleryItem->image_path);
    }

    public function test_store_validation_rejects_invalid_fields_and_image(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.gallery.create'))
            ->post(route('admin.gallery.store'), [
                'title' => '',
                'sort_order' => '-1',
            ])
            ->assertSessionHasErrors(['title', 'image', 'sort_order']);

        $this->from(route('admin.gallery.create'))
            ->post(route('admin.gallery.store'), $this->payload([
                'image' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ]))
            ->assertSessionHasErrors(['image']);

        $this->from(route('admin.gallery.create'))
            ->post(route('admin.gallery.store'), $this->payload([
                'image' => UploadedFile::fake()->image('besar.jpg')->size(3000),
            ]))
            ->assertSessionHasErrors(['image']);

        $this->assertSame(0, GalleryItem::query()->count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_admin_can_update_gallery_item_and_replace_or_keep_image(): void
    {
        Storage::disk('public')->put('gallery/lama.jpg', 'old-image');

        $galleryItem = GalleryItem::query()->create([
            'title' => 'Galeri Lama',
            'description' => 'Deskripsi lama',
            'image_path' => 'gallery/lama.jpg',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->actingAs($this->admin)
            ->put(route('admin.gallery.update', $galleryItem), $this->payload([
                'title' => 'Galeri Baru',
                'description' => 'Deskripsi baru',
                'is_active' => '0',
                'sort_order' => '4',
            ]))
            ->assertRedirect(route('admin.gallery.index'))
            ->assertSessionHas('success', 'Item galeri berhasil diperbarui.');

        $galleryItem->refresh();
        $this->assertSame('Galeri Baru', $galleryItem->title);
        $this->assertSame('Deskripsi baru', $galleryItem->description);
        $this->assertFalse($galleryItem->is_active);
        $this->assertSame(4, $galleryItem->sort_order);
        $this->assertSame('gallery/lama.jpg', $galleryItem->image_path);
        Storage::disk('public')->assertExists('gallery/lama.jpg');

        $this->put(route('admin.gallery.update', $galleryItem), $this->payload([
            'title' => 'Galeri Baru',
            'image' => UploadedFile::fake()->image('pengganti.webp'),
        ]))->assertRedirect(route('admin.gallery.index'));

        $galleryItem->refresh();
        $this->assertNotSame('gallery/lama.jpg', $galleryItem->image_path);
        $this->assertStringStartsWith('gallery/', $galleryItem->image_path);
        Storage::disk('public')->assertMissing('gallery/lama.jpg');
        Storage::disk('public')->assertExists($galleryItem->image_path);
    }

    public function test_update_validation_rejects_invalid_replacement_image_and_keeps_old_file(): void
    {
        Storage::disk('public')->put('gallery/tetap.jpg', 'image');

        $galleryItem = GalleryItem::query()->create([
            'title' => 'Galeri Tetap',
            'image_path' => 'gallery/tetap.jpg',
        ]);

        $this->actingAs($this->admin)
            ->from(route('admin.gallery.edit', $galleryItem))
            ->put(route('admin.gallery.update', $galleryItem), $this->payload([
                'title' => 'Galeri Tetap',
                'image' => UploadedFile::fake()->create('palsu.pdf', 100, 'application/pdf'),
            ]))
            ->assertSessionHasErrors(['image']);

        $galleryItem->refresh();
        $this->assertSame('gallery/tetap.jpg', $galleryItem->image_path);
        Storage::disk('public')->assertExists('gallery/tetap.jpg');
    }

    public function test_destroy_soft_deletes_gallery_item_and_permanent_delete_cleans_file(): void
    {
        Storage::disk('public')->put('gallery/hapus.jpg', 'image');

        $galleryItem = GalleryItem::query()->create([
            'title' => 'Galeri Hapus',
            'image_path' => 'gallery/hapus.jpg',
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.gallery.destroy', $galleryItem))
            ->assertRedirect(route('admin.gallery.index'))
            ->assertSessionHas('success', 'Item galeri berhasil dihapus.');

        $this->assertSoftDeleted('gallery_items', ['id' => $galleryItem->id]);
        Storage::disk('public')->assertExists('gallery/hapus.jpg');

        $galleryItem->forceDelete();

        $this->assertDatabaseMissing('gallery_items', ['id' => $galleryItem->id]);
        Storage::disk('public')->assertMissing('gallery/hapus.jpg');
    }
}
