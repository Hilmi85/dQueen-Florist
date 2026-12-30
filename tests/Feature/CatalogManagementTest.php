<?php

namespace Tests\Feature;

use App\Models\Catalog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
        $this->admin = User::factory()->create();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Katalog Bunga 2026',
            'description' => 'Katalog lengkap rangkaian bunga.',
            'is_active' => '1',
            'sort_order' => '2',
        ], $overrides);
    }

    private function fakePdf(string $name = 'Katalog Lengkap 2026.pdf', int $kilobytes = 500): UploadedFile
    {
        return UploadedFile::fake()->create($name, $kilobytes, 'application/pdf');
    }

    public function test_catalog_routes_require_authentication(): void
    {
        $catalog = Catalog::query()->create([
            'title' => 'Katalog Auth',
            'pdf_path' => 'catalogs/pdf/auth.pdf',
        ]);

        $this->get(route('admin.catalogs.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.catalogs.create'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.catalogs.edit', $catalog))->assertRedirect(route('admin.login'));
        $this->post(route('admin.catalogs.store'), ['title' => 'X'])->assertRedirect(route('admin.login'));
        $this->put(route('admin.catalogs.update', $catalog), ['title' => 'X'])->assertRedirect(route('admin.login'));
        $this->delete(route('admin.catalogs.destroy', $catalog))->assertRedirect(route('admin.login'));
        $this->get(route('admin.catalogs.preview', $catalog))->assertRedirect(route('admin.login'));
    }

    public function test_index_displays_catalogs_with_search_filter_sort_and_pagination(): void
    {
        $this->withoutVite();

        Storage::disk('public')->put('catalogs/thumbnails/cover.jpg', 'thumb');
        Storage::disk('local')->put('catalogs/pdf/cover.pdf', '%PDF-1.4');

        $first = Catalog::query()->create([
            'title' => 'Alpha Katalog',
            'description' => 'Deskripsi alpha',
            'thumbnail_path' => 'catalogs/thumbnails/cover.jpg',
            'pdf_path' => 'catalogs/pdf/cover.pdf',
            'is_active' => true,
            'sort_order' => 2,
        ]);

        Catalog::query()->create([
            'title' => 'Zeta Katalog',
            'description' => 'Deskripsi zeta',
            'pdf_path' => 'catalogs/pdf/zeta.pdf',
            'is_active' => false,
            'sort_order' => 1,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.catalogs.index'));

        $response->assertOk();
        $response->assertSee('Alpha Katalog');
        $response->assertSee('Zeta Katalog');
        $response->assertSee('Tambah Katalog');
        $response->assertSee(route('admin.catalogs.preview', $first), false);

        $search = $this->get(route('admin.catalogs.index', ['search' => 'Alpha']))->viewData('catalogs')->pluck('title')->all();
        $this->assertSame(['Alpha Katalog'], $search);

        $inactive = $this->get(route('admin.catalogs.index', ['status' => 'inactive']))->viewData('catalogs')->pluck('title')->all();
        $this->assertSame(['Zeta Katalog'], $inactive);

        $sorted = $this->get(route('admin.catalogs.index', ['sort' => 'title', 'direction' => 'desc']))->viewData('catalogs')->pluck('title')->all();
        $this->assertSame(['Zeta Katalog', 'Alpha Katalog'], $sorted);

        for ($i = 1; $i <= 10; $i++) {
            Catalog::query()->create([
                'title' => sprintf('Katalog Tambahan %02d', $i),
                'pdf_path' => 'catalogs/pdf/tambahan-'.$i.'.pdf',
                'sort_order' => $i + 10,
            ]);
        }

        $pageOne = $this->get(route('admin.catalogs.index'))->viewData('catalogs');
        $this->assertSame(12, $pageOne->total());
        $this->assertCount(10, $pageOne->items());
        $this->assertCount(2, $this->get(route('admin.catalogs.index', ['page' => 2]))->viewData('catalogs')->items());
    }

    public function test_create_and_edit_pages_render_catalog_forms(): void
    {
        $this->withoutVite();
        Storage::disk('local')->put('catalogs/pdf/edit.pdf', '%PDF-1.4');

        $catalog = Catalog::query()->create([
            'title' => 'Katalog Edit',
            'pdf_path' => 'catalogs/pdf/edit.pdf',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.catalogs.create'))
            ->assertOk()
            ->assertSee('Tambah Katalog')
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('accept="application/pdf"', false)
            ->assertSee('name="thumbnail"', false);

        $this->get(route('admin.catalogs.edit', $catalog))
            ->assertOk()
            ->assertSee('Edit Katalog')
            ->assertSee('Katalog Edit')
            ->assertSee('PDF saat ini tersimpan')
            ->assertSee(route('admin.catalogs.preview', $catalog), false);
    }

    public function test_admin_can_store_catalog_with_private_pdf_and_public_thumbnail(): void
    {
        $pdf = $this->fakePdf();
        $thumbnail = UploadedFile::fake()->image('cover.jpg', 800, 600);

        $response = $this->actingAs($this->admin)->post(route('admin.catalogs.store'), $this->payload([
            'pdf' => $pdf,
            'thumbnail' => $thumbnail,
        ]));

        $response->assertRedirect(route('admin.catalogs.index'));
        $response->assertSessionHas('success', 'Katalog berhasil ditambahkan.');

        $catalog = Catalog::query()->firstOrFail();
        $this->assertSame('Katalog Bunga 2026', $catalog->title);
        $this->assertSame('Katalog lengkap rangkaian bunga.', $catalog->description);
        $this->assertTrue($catalog->is_active);
        $this->assertSame(2, $catalog->sort_order);
        $this->assertStringStartsWith('catalogs/pdf/', $catalog->pdf_path);
        $this->assertStringStartsWith('catalogs/thumbnails/', $catalog->thumbnail_path);
        $this->assertStringNotContainsString('Katalog Lengkap', $catalog->pdf_path);
        $this->assertStringNotContainsString('cover', $catalog->thumbnail_path);

        Storage::disk('local')->assertExists($catalog->pdf_path);
        Storage::disk('public')->assertExists($catalog->thumbnail_path);
        Storage::disk('public')->assertMissing($catalog->pdf_path);
    }

    public function test_thumbnail_is_optional_when_storing_catalog(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.catalogs.store'), $this->payload([
            'title' => 'Katalog Tanpa Thumbnail',
            'pdf' => $this->fakePdf('tanpa-cover.pdf'),
        ]));

        $response->assertRedirect(route('admin.catalogs.index'));
        $catalog = Catalog::query()->firstOrFail();
        $this->assertNull($catalog->thumbnail_path);
        Storage::disk('local')->assertExists($catalog->pdf_path);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_store_validation_rejects_invalid_pdf_thumbnail_and_fields(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.catalogs.create'))
            ->post(route('admin.catalogs.store'), [
                'title' => '',
                'sort_order' => '-1',
            ])
            ->assertSessionHasErrors(['title', 'pdf', 'sort_order']);

        $fakeImage = UploadedFile::fake()->image('bukan-pdf.jpg');

        $this->from(route('admin.catalogs.create'))
            ->post(route('admin.catalogs.store'), $this->payload(['pdf' => $fakeImage]))
            ->assertSessionHasErrors(['pdf']);

        $fakeText = UploadedFile::fake()->create('dokumen.pdf', 100, 'text/plain');

        $this->from(route('admin.catalogs.create'))
            ->post(route('admin.catalogs.store'), $this->payload(['pdf' => $fakeText]))
            ->assertSessionHasErrors(['pdf']);

        $oversizedPdf = $this->fakePdf('besar.pdf', 20481);

        $this->from(route('admin.catalogs.create'))
            ->post(route('admin.catalogs.store'), $this->payload(['pdf' => $oversizedPdf]))
            ->assertSessionHasErrors(['pdf']);

        $oversizedThumbnail = UploadedFile::fake()->image('thumb.jpg')->size(3000);

        $this->from(route('admin.catalogs.create'))
            ->post(route('admin.catalogs.store'), $this->payload([
                'pdf' => $this->fakePdf(),
                'thumbnail' => $oversizedThumbnail,
            ]))
            ->assertSessionHasErrors(['thumbnail']);

        $this->assertSame(0, Catalog::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_admin_can_update_catalog_without_replacing_files_and_then_replace_them(): void
    {
        Storage::disk('local')->put('catalogs/pdf/lama.pdf', '%PDF-old');
        Storage::disk('public')->put('catalogs/thumbnails/lama.jpg', 'old-thumb');

        $catalog = Catalog::query()->create([
            'title' => 'Katalog Lama',
            'pdf_path' => 'catalogs/pdf/lama.pdf',
            'thumbnail_path' => 'catalogs/thumbnails/lama.jpg',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->actingAs($this->admin)
            ->put(route('admin.catalogs.update', $catalog), $this->payload([
                'title' => 'Katalog Diperbarui',
                'description' => 'Deskripsi baru',
                'is_active' => '0',
                'sort_order' => '9',
            ]))
            ->assertRedirect(route('admin.catalogs.index'))
            ->assertSessionHas('success', 'Katalog berhasil diperbarui.');

        $catalog->refresh();
        $this->assertSame('Katalog Diperbarui', $catalog->title);
        $this->assertSame('Deskripsi baru', $catalog->description);
        $this->assertFalse($catalog->is_active);
        $this->assertSame(9, $catalog->sort_order);
        $this->assertSame('catalogs/pdf/lama.pdf', $catalog->pdf_path);
        $this->assertSame('catalogs/thumbnails/lama.jpg', $catalog->thumbnail_path);
        Storage::disk('local')->assertExists('catalogs/pdf/lama.pdf');
        Storage::disk('public')->assertExists('catalogs/thumbnails/lama.jpg');

        $newPdf = $this->fakePdf('baru.pdf');
        $newThumbnail = UploadedFile::fake()->image('baru.png');

        $this->put(route('admin.catalogs.update', $catalog), $this->payload([
            'title' => 'Katalog Diperbarui',
            'pdf' => $newPdf,
            'thumbnail' => $newThumbnail,
            'is_active' => '1',
            'sort_order' => '3',
        ]))->assertRedirect(route('admin.catalogs.index'));

        $catalog->refresh();
        $this->assertNotSame('catalogs/pdf/lama.pdf', $catalog->pdf_path);
        $this->assertNotSame('catalogs/thumbnails/lama.jpg', $catalog->thumbnail_path);
        Storage::disk('local')->assertMissing('catalogs/pdf/lama.pdf');
        Storage::disk('public')->assertMissing('catalogs/thumbnails/lama.jpg');
        Storage::disk('local')->assertExists($catalog->pdf_path);
        Storage::disk('public')->assertExists($catalog->thumbnail_path);
    }

    public function test_update_validation_rejects_invalid_replacement_pdf_and_keeps_old_file(): void
    {
        Storage::disk('local')->put('catalogs/pdf/lama.pdf', '%PDF-old');

        $catalog = Catalog::query()->create([
            'title' => 'Katalog Lama',
            'pdf_path' => 'catalogs/pdf/lama.pdf',
        ]);

        $this->actingAs($this->admin)
            ->from(route('admin.catalogs.edit', $catalog))
            ->put(route('admin.catalogs.update', $catalog), $this->payload([
                'title' => 'Katalog Lama',
                'pdf' => UploadedFile::fake()->create('palsu.pdf', 100, 'text/plain'),
            ]))
            ->assertSessionHasErrors(['pdf']);

        $catalog->refresh();
        $this->assertSame('catalogs/pdf/lama.pdf', $catalog->pdf_path);
        Storage::disk('local')->assertExists('catalogs/pdf/lama.pdf');
    }

    public function test_destroy_soft_deletes_catalog_and_permanent_delete_cleans_files(): void
    {
        Storage::disk('local')->put('catalogs/pdf/hapus.pdf', '%PDF');
        Storage::disk('public')->put('catalogs/thumbnails/hapus.jpg', 'thumb');

        $catalog = Catalog::query()->create([
            'title' => 'Katalog Hapus',
            'pdf_path' => 'catalogs/pdf/hapus.pdf',
            'thumbnail_path' => 'catalogs/thumbnails/hapus.jpg',
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.catalogs.destroy', $catalog))
            ->assertRedirect(route('admin.catalogs.index'))
            ->assertSessionHas('success', 'Katalog berhasil dihapus.');

        $this->assertSoftDeleted('catalogs', ['id' => $catalog->id]);
        Storage::disk('local')->assertExists('catalogs/pdf/hapus.pdf');
        Storage::disk('public')->assertExists('catalogs/thumbnails/hapus.jpg');

        $this->get(route('admin.catalogs.preview', $catalog))->assertNotFound();

        $catalog->forceDelete();

        $this->assertDatabaseMissing('catalogs', ['id' => $catalog->id]);
        Storage::disk('local')->assertMissing('catalogs/pdf/hapus.pdf');
        Storage::disk('public')->assertMissing('catalogs/thumbnails/hapus.jpg');
    }

    public function test_admin_can_preview_stored_pdf_and_missing_file_returns_not_found(): void
    {
        Storage::disk('local')->put('catalogs/pdf/laporan.pdf', '%PDF-1.4 isi katalog');

        $catalog = Catalog::query()->create([
            'title' => 'Laporan Tahunan',
            'pdf_path' => 'catalogs/pdf/laporan.pdf',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.catalogs.preview', $catalog));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('%PDF-1.4 isi katalog', $response->streamedContent());
        $this->assertStringContainsString('laporan-tahunan.pdf', (string) $response->headers->get('content-disposition'));

        $missing = Catalog::query()->create([
            'title' => 'File Hilang',
            'pdf_path' => 'catalogs/pdf/tidak-ada.pdf',
        ]);

        $this->get(route('admin.catalogs.preview', $missing))->assertNotFound();
    }
}
