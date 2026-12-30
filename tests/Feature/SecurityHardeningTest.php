<?php

namespace Tests\Feature;

use App\Support\BusinessSettings;
use App\Support\SafeStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        BusinessSettings::flush();
        parent::tearDown();
    }

    public function test_error_views_render_safe_messages_without_internal_details(): void
    {
        $this->withoutVite();
        BusinessSettings::flush();

        $forbidden = view('errors.403')->render();
        $this->assertStringContainsString('403', $forbidden);
        $this->assertStringContainsString('Akses ditolak', $forbidden);
        $this->assertStringContainsString('Kembali ke Beranda', $forbidden);
        $this->assertStringNotContainsString('Stack trace', $forbidden);
        $this->assertStringNotContainsString('vendor/laravel', $forbidden);

        $serverError = view('errors.500')->render();
        $this->assertStringContainsString('500', $serverError);
        $this->assertStringContainsString('Terjadi Kesalahan Server', $serverError);
        $this->assertStringContainsString('Kembali ke Beranda', $serverError);
        $this->assertStringNotContainsString('Stack trace', $serverError);
        $this->assertStringNotContainsString('vendor/laravel', $serverError);
        $this->assertStringNotContainsString('@vite', $serverError);
    }

    public function test_safe_storage_only_accepts_paths_inside_allowed_directories(): void
    {
        $this->assertSame('products/a.jpg', SafeStorage::normalize('products/a.jpg', 'products'));
        $this->assertSame('catalogs/pdf/a.pdf', SafeStorage::normalize('catalogs/pdf/a.pdf', 'catalogs/pdf'));
        $this->assertSame('catalogs/pdf/a.pdf', SafeStorage::normalize('catalogs/pdf/a.pdf', ['catalogs/pdf', 'catalogs/thumbnails']));

        foreach ([
            null,
            '',
            '.env',
            '/etc/passwd',
            '../.env',
            'products/../.env',
            'products/./a.jpg',
            'products//a.jpg',
            'products\\a.jpg',
            'products/a.jpg'."\0".'.png',
            'other/a.jpg',
            'productsx/a.jpg',
            'products',
        ] as $path) {
            $this->assertNull(SafeStorage::normalize($path, 'products'), 'Path harus ditolak: '.var_export($path, true));
        }
    }

    public function test_safe_storage_delete_never_removes_files_outside_allowed_directory(): void
    {
        Storage::fake('public');

        Storage::disk('public')->put('products/aman.jpg', 'a');
        Storage::disk('public')->put('other/penting.jpg', 'b');
        Storage::disk('public')->put('.env', 'c');

        $this->assertFalse(SafeStorage::delete('public', '../.env', 'products'));
        $this->assertFalse(SafeStorage::delete('public', 'other/penting.jpg', 'products'));
        $this->assertFalse(SafeStorage::delete('public', '.env', 'products'));
        $this->assertFalse(SafeStorage::delete('public', null, 'products'));

        Storage::disk('public')->assertExists('other/penting.jpg');
        Storage::disk('public')->assertExists('.env');

        $this->assertTrue(SafeStorage::delete('public', 'products/aman.jpg', 'products'));
        Storage::disk('public')->assertMissing('products/aman.jpg');
    }

    public function test_session_security_defaults_are_safe(): void
    {
        $this->assertTrue((bool) config('session.encrypt'));
        $this->assertTrue((bool) config('session.http_only'));
        $this->assertContains((string) config('session.same_site'), ['lax', 'strict']);
    }
}
