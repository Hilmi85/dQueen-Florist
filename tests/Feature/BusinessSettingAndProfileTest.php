<?php

namespace Tests\Feature;

use App\Models\BusinessSetting;
use App\Models\User;
use App\Support\BusinessSettings;
use App\Support\WhatsApp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BusinessSettingAndProfileTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Admin Awal',
            'email' => 'admin@example.com',
            'password' => 'password-lama',
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validSettings(array $overrides = []): array
    {
        return array_merge([
            'business_name' => 'dQueen Florist Baru',
            'business_tagline' => 'Tagline Baru',
            'business_description' => 'Deskripsi usaha terbaru.',
            'address' => 'Jl. Melati No. 10, Bandung',
            'maps_url' => 'https://maps.google.com/?q=dqueen+florist',
            'operating_hours' => 'Senin - Minggu, 09.00 - 21.00 WIB',
            'phone' => '+62 812-3456-7890',
            'email' => 'halo@dqueenflorist.test',
            'whatsapp_number' => '0812-3456-7890',
            'instagram_url' => 'https://instagram.com/dqueenflorist',
            'facebook_url' => 'https://facebook.com/dqueenflorist',
            'tiktok_url' => 'https://tiktok.com/@dqueenflorist',
        ], $overrides);
    }

    public function test_business_setting_and_profile_routes_require_authentication(): void
    {
        $this->get(route('admin.business-settings.index'))->assertRedirect(route('admin.login'));
        $this->put(route('admin.business-settings.update'), ['business_name' => 'X'])->assertRedirect(route('admin.login'));
        $this->patch(route('admin.business-settings.update'), ['business_name' => 'X'])->assertRedirect(route('admin.login'));
        $this->get(route('admin.profile.edit'))->assertRedirect(route('admin.login'));
        $this->put(route('admin.profile.update'), ['name' => 'X', 'email' => 'x@example.com'])->assertRedirect(route('admin.login'));
        $this->put(route('admin.profile.password.update'), [
            'current_password' => 'x',
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ])->assertRedirect(route('admin.login'));
    }

    public function test_business_settings_helper_uses_safe_defaults_cache_and_explicit_fallback(): void
    {
        $this->assertSame('dQueen Florist', BusinessSettings::get('business_name'));
        $this->assertSame('Rangkaian Bunga & Hadiah Spesial', BusinessSettings::get('business_tagline'));
        $this->assertNull(BusinessSettings::get('address'));
        $this->assertSame('Alamat cadangan', BusinessSettings::get('address', 'Alamat cadangan'));
        $this->assertSame('Fallback', BusinessSettings::get('key_tidak_ada', 'Fallback'));
        $this->assertNull(BusinessSettings::get('key_tidak_ada'));

        BusinessSetting::query()->create([
            'group' => 'profile',
            'key' => 'business_name',
            'value' => 'Toko Uji',
            'type' => 'text',
        ]);

        BusinessSettings::flush();
        $this->assertSame('Toko Uji', BusinessSettings::get('business_name'));

        BusinessSetting::query()->where('key', 'business_name')->update(['value' => 'Toko Terbaru']);
        $this->assertSame('Toko Uji', BusinessSettings::get('business_name'));

        BusinessSettings::flush();
        $this->assertSame('Toko Terbaru', BusinessSettings::get('business_name'));

        BusinessSetting::query()->create([
            'group' => 'location',
            'key' => 'operating_hours',
            'value' => '',
            'type' => 'textarea',
        ]);
        BusinessSettings::flush();
        $this->assertNull(BusinessSettings::get('operating_hours'));
        $this->assertSame('Jam cadangan', BusinessSettings::get('operating_hours', 'Jam cadangan'));
    }

    public function test_business_settings_index_renders_grouped_form_with_values_and_defaults(): void
    {
        $this->withoutVite();

        BusinessSetting::query()->create([
            'group' => 'profile',
            'key' => 'business_name',
            'value' => 'Toko Dari DB',
            'type' => 'text',
        ]);
        BusinessSetting::query()->create([
            'group' => 'location',
            'key' => 'address',
            'value' => 'Jl. Mawar No. 1',
            'type' => 'textarea',
        ]);
        BusinessSetting::query()->create([
            'group' => 'contact',
            'key' => 'whatsapp_number',
            'value' => '081234567890',
            'type' => 'tel',
        ]);
        BusinessSetting::query()->create([
            'group' => 'location',
            'key' => 'operating_hours',
            'value' => 'Senin - Sabtu, 08.00 - 20.00 WIB',
            'type' => 'textarea',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.business-settings.index'));

        $response->assertOk();
        $response->assertSee('Pengaturan Usaha');
        $response->assertSee('Profil Usaha');
        $response->assertSee('Lokasi &amp; Jam Operasional', false);
        $response->assertSee('Kontak &amp; WhatsApp', false);
        $response->assertSee('Media Sosial');
        $response->assertSee('Toko Dari DB');
        $response->assertSee('Jl. Mawar No. 1');
        $response->assertSee('081234567890');
        $response->assertSee('Senin - Sabtu, 08.00 - 20.00 WIB');
        $response->assertSee('name="business_name"', false);
        $response->assertSee('name="maps_url"', false);
        $response->assertSee('name="whatsapp_number"', false);
        $response->assertSee('name="instagram_url"', false);
        $response->assertSee(route('admin.business-settings.update'), false);
    }

    public function test_admin_can_update_business_settings_and_new_keys_are_created(): void
    {
        BusinessSetting::query()->create([
            'group' => 'profile',
            'key' => 'business_name',
            'value' => 'Nama Lama',
            'type' => 'text',
        ]);
        BusinessSetting::query()->create([
            'group' => 'contact',
            'key' => 'email',
            'value' => 'lama@example.com',
            'type' => 'email',
        ]);

        $response = $this->actingAs($this->admin)->put(
            route('admin.business-settings.update'),
            $this->validSettings(),
        );

        $response->assertRedirect(route('admin.business-settings.index'));
        $response->assertSessionHas('success', 'Pengaturan usaha berhasil disimpan.');

        $this->assertSame(12, BusinessSetting::query()->count());
        $this->assertDatabaseHas('business_settings', [
            'key' => 'business_name',
            'group' => 'profile',
            'type' => 'text',
            'value' => 'dQueen Florist Baru',
        ]);
        $this->assertDatabaseHas('business_settings', [
            'key' => 'maps_url',
            'group' => 'location',
            'type' => 'url',
            'value' => 'https://maps.google.com/?q=dqueen+florist',
        ]);
        $this->assertDatabaseHas('business_settings', [
            'key' => 'whatsapp_number',
            'group' => 'contact',
            'type' => 'tel',
            'value' => '0812-3456-7890',
        ]);
        $this->assertDatabaseHas('business_settings', [
            'key' => 'instagram_url',
            'group' => 'social',
            'type' => 'url',
            'value' => 'https://instagram.com/dqueenflorist',
        ]);
        $this->assertDatabaseHas('business_settings', [
            'key' => 'tiktok_url',
            'value' => 'https://tiktok.com/@dqueenflorist',
        ]);

        $this->assertSame('dQueen Florist Baru', BusinessSettings::get('business_name'));
        $this->assertSame('halo@dqueenflorist.test', BusinessSettings::get('email'));
        $this->assertSame('https://instagram.com/dqueenflorist', BusinessSettings::get('instagram_url'));

        $this->get(route('admin.business-settings.index'))
            ->assertOk()
            ->assertSee('dQueen Florist Baru')
            ->assertSee('halo@dqueenflorist.test');
    }

    public function test_business_settings_update_does_not_clear_fields_that_are_not_submitted(): void
    {
        BusinessSetting::query()->create([
            'group' => 'profile',
            'key' => 'business_name',
            'value' => 'Nama Lama',
            'type' => 'text',
        ]);
        BusinessSetting::query()->create([
            'group' => 'contact',
            'key' => 'phone',
            'value' => '0812345678',
            'type' => 'tel',
        ]);

        $this->actingAs($this->admin)
            ->patch(route('admin.business-settings.update'), [
                'business_name' => 'Nama Diperbarui',
                'address' => 'Alamat Baru',
            ])
            ->assertRedirect(route('admin.business-settings.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('business_settings', ['key' => 'business_name', 'value' => 'Nama Diperbarui']);
        $this->assertDatabaseHas('business_settings', ['key' => 'address', 'value' => 'Alamat Baru']);
        $this->assertDatabaseHas('business_settings', ['key' => 'phone', 'value' => '0812345678']);

        $this->patch(route('admin.business-settings.update'), [
            'business_name' => 'Nama Diperbarui',
            'address' => '',
        ])->assertRedirect(route('admin.business-settings.index'));

        $this->assertDatabaseHas('business_settings', ['key' => 'address', 'value' => null]);
    }

    public function test_business_settings_validation_rejects_invalid_values(): void
    {
        BusinessSetting::query()->create([
            'group' => 'profile',
            'key' => 'business_name',
            'value' => 'Nama Lama',
            'type' => 'text',
        ]);

        $response = $this->actingAs($this->admin)
            ->from(route('admin.business-settings.index'))
            ->put(route('admin.business-settings.update'), $this->validSettings([
                'business_name' => '',
                'email' => 'bukan-email',
                'maps_url' => 'javascript:alert(1)',
                'instagram_url' => 'ftp://instagram.example',
                'facebook_url' => '//evil.example',
                'tiktok_url' => 'bukan-url',
                'phone' => 'telepon-salah',
                'whatsapp_number' => '123',
            ]));

        $response->assertSessionHasErrors([
            'business_name',
            'email',
            'maps_url',
            'instagram_url',
            'facebook_url',
            'tiktok_url',
            'phone',
            'whatsapp_number',
        ]);

        $this->assertDatabaseHas('business_settings', ['key' => 'business_name', 'value' => 'Nama Lama']);
        $this->assertSame(1, BusinessSetting::query()->count());
    }

    public function test_whatsapp_helper_normalizes_numbers_and_builds_wa_me_link(): void
    {
        $this->assertSame('6281234567890', WhatsApp::toInternational('0812-3456-7890'));
        $this->assertSame('6281234567890', WhatsApp::toInternational('+62 812 3456 7890'));
        $this->assertSame('6281234567890', WhatsApp::toInternational('6281234567890'));
        $this->assertSame('6281234567890', WhatsApp::toInternational('812 3456 7890'));
        $this->assertNull(WhatsApp::toInternational(''));

        $this->assertSame('https://wa.me/6281234567890', WhatsApp::link('0812-3456-7890'));
        $this->assertSame(
            'https://wa.me/6281234567890?text=Halo%20dQueen',
            WhatsApp::link('0812-3456-7890', 'Halo dQueen'),
        );
        $this->assertNull(WhatsApp::link(null));
    }

    public function test_profile_page_renders_account_and_password_forms(): void
    {
        $this->withoutVite();

        $response = $this->actingAs($this->admin)->get(route('admin.profile.edit'));

        $response->assertOk();
        $response->assertSee('Profil Admin');
        $response->assertSee('Informasi Akun');
        $response->assertSee('Ganti Password');
        $response->assertSee('Admin Awal');
        $response->assertSee('admin@example.com');
        $response->assertSee('name="current_password"', false);
        $response->assertSee('name="password_confirmation"', false);
        $response->assertSee(route('admin.profile.update'), false);
        $response->assertSee(route('admin.profile.password.update'), false);
        $response->assertSee('autocomplete="current-password"', false);
    }

    public function test_admin_can_update_profile_name_and_email(): void
    {
        $response = $this->actingAs($this->admin)->put(route('admin.profile.update'), [
            'name' => '  Nama Baru Admin  ',
            'email' => '  NEW.ADMIN@Example.com ',
        ]);

        $response->assertRedirect(route('admin.profile.edit'));
        $response->assertSessionHas('success', 'Profil Admin berhasil diperbarui.');

        $this->admin->refresh();
        $this->assertSame('Nama Baru Admin', $this->admin->name);
        $this->assertSame('new.admin@example.com', $this->admin->email);
        $this->assertTrue(Hash::check('password-lama', $this->admin->password));
        $this->assertAuthenticatedAs($this->admin);

        $this->put(route('admin.profile.update'), [
            'name' => 'Nama Baru Lagi',
            'email' => 'new.admin@example.com',
        ])
            ->assertRedirect(route('admin.profile.edit'))
            ->assertSessionHasNoErrors();

        $this->assertSame('Nama Baru Lagi', $this->admin->fresh()->name);
        $this->assertSame('new.admin@example.com', $this->admin->fresh()->email);
    }

    public function test_profile_update_validation_rejects_invalid_and_duplicate_email(): void
    {
        User::factory()->create(['email' => 'dipakai@example.com']);

        $this->actingAs($this->admin)
            ->from(route('admin.profile.edit'))
            ->put(route('admin.profile.update'), [
                'name' => '',
                'email' => 'dipakai@example.com',
            ])
            ->assertSessionHasErrors(['name', 'email']);

        $this->from(route('admin.profile.edit'))
            ->put(route('admin.profile.update'), [
                'name' => 'Admin Awal',
                'email' => 'bukan-email',
            ])
            ->assertSessionHasErrors(['email']);

        $this->admin->refresh();
        $this->assertSame('Admin Awal', $this->admin->name);
        $this->assertSame('admin@example.com', $this->admin->email);
    }

    public function test_admin_can_change_password_after_verifying_current_password(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.profile.edit'))
            ->put(route('admin.profile.password.update'), [
                'current_password' => 'password-salah',
                'password' => 'PasswordBaru2026!',
                'password_confirmation' => 'PasswordBaru2026!',
            ])
            ->assertSessionHasErrors(['current_password']);

        $this->assertTrue(Hash::check('password-lama', $this->admin->fresh()->password));

        $this->from(route('admin.profile.edit'))
            ->put(route('admin.profile.password.update'), [
                'current_password' => 'password-lama',
                'password' => 'PasswordBaru2026!',
                'password_confirmation' => 'PasswordBerbeda2026!',
            ])
            ->assertSessionHasErrors(['password']);

        $this->from(route('admin.profile.edit'))
            ->put(route('admin.profile.password.update'), [
                'current_password' => 'password-lama',
                'password' => 'pendek',
                'password_confirmation' => 'pendek',
            ])
            ->assertSessionHasErrors(['password']);

        $this->assertTrue(Hash::check('password-lama', $this->admin->fresh()->password));

        $this->from(route('admin.profile.edit'))
            ->put(route('admin.profile.password.update'), [
                'current_password' => 'password-lama',
                'password' => 'PasswordBaru2026!',
                'password_confirmation' => 'PasswordBaru2026!',
            ])
            ->assertRedirect(route('admin.profile.edit'))
            ->assertSessionHas('success', 'Password berhasil diperbarui.');

        $fresh = $this->admin->fresh();
        $this->assertNotSame('PasswordBaru2026!', $fresh->password);
        $this->assertTrue(Hash::check('PasswordBaru2026!', $fresh->password));
        $this->assertFalse(Hash::check('password-lama', $fresh->password));
        $this->assertAuthenticatedAs($fresh);
    }
}
