<?php

namespace Tests\Feature;

use App\Models\Faq;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FaqManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'question' => 'Berapa lama proses pembuatan buket?',
            'answer' => 'Proses pembuatan membutuhkan sekitar 1-2 hari kerja.',
            'is_active' => '1',
            'sort_order' => '2',
        ], $overrides);
    }

    public function test_faq_routes_require_authentication(): void
    {
        $faq = Faq::query()->create([
            'question' => 'Pertanyaan Auth?',
            'answer' => 'Jawaban auth.',
        ]);

        $this->get(route('admin.faqs.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.faqs.create'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.faqs.edit', $faq))->assertRedirect(route('admin.login'));
        $this->post(route('admin.faqs.store'), ['question' => 'X'])->assertRedirect(route('admin.login'));
        $this->put(route('admin.faqs.update', $faq), ['question' => 'X'])->assertRedirect(route('admin.login'));
        $this->delete(route('admin.faqs.destroy', $faq))->assertRedirect(route('admin.login'));
    }

    public function test_index_displays_faqs_with_search_filter_sort_and_pagination(): void
    {
        $this->withoutVite();

        Faq::query()->create([
            'question' => 'Alpha: Apakah bisa kirim hari ini?',
            'answer' => 'Bisa, selama stok tersedia.',
            'is_active' => true,
            'sort_order' => 2,
        ]);

        Faq::query()->create([
            'question' => 'Zeta: Bagaimana cara pembayaran?',
            'answer' => 'Pembayaran melalui transfer bank.',
            'is_active' => false,
            'sort_order' => 1,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.faqs.index'));

        $response->assertOk();
        $response->assertSee('Alpha: Apakah bisa kirim hari ini?');
        $response->assertSee('Zeta: Bagaimana cara pembayaran?');
        $response->assertSee('Tambah FAQ');

        $search = $this->get(route('admin.faqs.index', ['search' => 'Alpha']))->viewData('faqs')->pluck('question')->all();
        $this->assertSame(['Alpha: Apakah bisa kirim hari ini?'], $search);

        $inactive = $this->get(route('admin.faqs.index', ['status' => 'inactive']))->viewData('faqs')->pluck('question')->all();
        $this->assertSame(['Zeta: Bagaimana cara pembayaran?'], $inactive);

        $sorted = $this->get(route('admin.faqs.index', ['sort' => 'question', 'direction' => 'desc']))->viewData('faqs')->pluck('question')->all();
        $this->assertSame(['Zeta: Bagaimana cara pembayaran?', 'Alpha: Apakah bisa kirim hari ini?'], $sorted);

        for ($i = 1; $i <= 10; $i++) {
            Faq::query()->create([
                'question' => sprintf('Pertanyaan Tambahan %02d?', $i),
                'answer' => 'Jawaban tambahan.',
                'sort_order' => $i + 10,
            ]);
        }

        $pageOne = $this->get(route('admin.faqs.index'))->viewData('faqs');
        $this->assertSame(12, $pageOne->total());
        $this->assertCount(10, $pageOne->items());
        $this->assertCount(2, $this->get(route('admin.faqs.index', ['page' => 2]))->viewData('faqs')->items());
    }

    public function test_create_and_edit_pages_render_faq_forms(): void
    {
        $this->withoutVite();

        $faq = Faq::query()->create([
            'question' => 'Pertanyaan untuk diedit?',
            'answer' => 'Jawaban awal.',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.faqs.create'))
            ->assertOk()
            ->assertSee('Tambah FAQ')
            ->assertSee('name="question"', false)
            ->assertSee('name="answer"', false);

        $this->get(route('admin.faqs.edit', $faq))
            ->assertOk()
            ->assertSee('Edit FAQ')
            ->assertSee('Pertanyaan untuk diedit?')
            ->assertSee('Jawaban awal.');
    }

    public function test_admin_can_store_faq(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.faqs.store'), $this->payload());

        $response->assertRedirect(route('admin.faqs.index'));
        $response->assertSessionHas('success', 'FAQ berhasil ditambahkan.');

        $faq = Faq::query()->firstOrFail();
        $this->assertSame('Berapa lama proses pembuatan buket?', $faq->question);
        $this->assertSame('Proses pembuatan membutuhkan sekitar 1-2 hari kerja.', $faq->answer);
        $this->assertTrue($faq->is_active);
        $this->assertSame(2, $faq->sort_order);
        $this->assertNull($faq->deleted_at);
    }

    public function test_store_validation_rejects_invalid_faq_fields(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.faqs.create'))
            ->post(route('admin.faqs.store'), [
                'question' => '',
                'answer' => '',
                'sort_order' => '-1',
            ])
            ->assertSessionHasErrors(['question', 'answer', 'sort_order']);

        $this->from(route('admin.faqs.create'))
            ->post(route('admin.faqs.store'), $this->payload([
                'question' => str_repeat('a', 501),
            ]))
            ->assertSessionHasErrors(['question']);

        $this->assertSame(0, Faq::query()->count());
    }

    public function test_admin_can_update_faq(): void
    {
        $faq = Faq::query()->create([
            'question' => 'Pertanyaan Lama?',
            'answer' => 'Jawaban lama.',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $response = $this->actingAs($this->admin)->put(route('admin.faqs.update', $faq), $this->payload([
            'question' => 'Pertanyaan Baru?',
            'answer' => 'Jawaban baru yang lebih lengkap.',
            'is_active' => '0',
            'sort_order' => '8',
        ]));

        $response->assertRedirect(route('admin.faqs.index'));
        $response->assertSessionHas('success', 'FAQ berhasil diperbarui.');

        $faq->refresh();
        $this->assertSame('Pertanyaan Baru?', $faq->question);
        $this->assertSame('Jawaban baru yang lebih lengkap.', $faq->answer);
        $this->assertFalse($faq->is_active);
        $this->assertSame(8, $faq->sort_order);
    }

    public function test_update_validation_rejects_empty_question_and_answer(): void
    {
        $faq = Faq::query()->create([
            'question' => 'Pertanyaan Tetap?',
            'answer' => 'Jawaban tetap.',
        ]);

        $this->actingAs($this->admin)
            ->from(route('admin.faqs.edit', $faq))
            ->put(route('admin.faqs.update', $faq), [
                'question' => '',
                'answer' => '',
            ])
            ->assertSessionHasErrors(['question', 'answer']);

        $faq->refresh();
        $this->assertSame('Pertanyaan Tetap?', $faq->question);
        $this->assertSame('Jawaban tetap.', $faq->answer);
    }

    public function test_destroy_soft_deletes_faq(): void
    {
        $faq = Faq::query()->create([
            'question' => 'FAQ Akan Dihapus?',
            'answer' => 'Jawaban akan dihapus.',
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.faqs.destroy', $faq))
            ->assertRedirect(route('admin.faqs.index'))
            ->assertSessionHas('success', 'FAQ berhasil dihapus.');

        $this->assertSoftDeleted('faqs', ['id' => $faq->id]);

        $faq->forceDelete();
        $this->assertDatabaseMissing('faqs', ['id' => $faq->id]);
    }
}
