<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusinessSetting;
use App\Support\BusinessSettings;
use App\Support\SafeUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BusinessSettingController extends Controller
{
    public function index(): View
    {
        BusinessSettings::flush();

        return view('admin.business-settings.index', [
            'settings' => array_merge(BusinessSettings::defaults(), BusinessSettings::all()),
            'fields' => self::fields(),
            'groups' => self::fieldGroups(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $fields = self::fields();
        $rules = [];

        foreach ($fields as $key => $field) {
            $rules[$key] = $field['rules'];
        }

        $validated = $request->validate($rules, [
            'business_name.required' => 'Nama usaha wajib diisi.',
            'business_name.max' => 'Nama usaha maksimal 255 karakter.',
            'business_tagline.max' => 'Tagline maksimal 255 karakter.',
            'business_description.max' => 'Deskripsi usaha maksimal 5000 karakter.',
            'address.max' => 'Alamat maksimal 1000 karakter.',
            'maps_url.max' => 'Tautan peta maksimal 2048 karakter.',
            'operating_hours.max' => 'Jam operasional maksimal 1000 karakter.',
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, +, -, titik, dan tanda kurung (6–30 karakter).',
            'email.email' => 'Format email tidak valid.',
            'whatsapp_number.regex' => 'Nomor WhatsApp hanya boleh berisi angka, spasi, +, -, titik, dan tanda kurung (8–30 karakter).',
            'instagram_url.max' => 'URL Instagram maksimal 2048 karakter.',
            'facebook_url.max' => 'URL Facebook maksimal 2048 karakter.',
            'tiktok_url.max' => 'URL TikTok maksimal 2048 karakter.',
        ]);

        DB::transaction(function () use ($fields, $validated, $request) {
            foreach ($fields as $key => $field) {
                if (! $request->exists($key)) {
                    continue;
                }

                $value = $validated[$key] ?? null;
                $value = is_string($value) ? trim($value) : $value;
                $value = $value === '' ? null : $value;

                BusinessSetting::query()->updateOrCreate(
                    ['key' => $key],
                    [
                        'group' => $field['group'],
                        'type' => $field['type'],
                        'value' => $value,
                    ],
                );
            }
        });

        BusinessSettings::flush();

        return redirect()
            ->route('admin.business-settings.index')
            ->with('success', 'Pengaturan usaha berhasil disimpan.');
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function fields(): array
    {
        $nullableUrl = function (string $attribute, mixed $value, \Closure $fail): void {
            if (filled($value) && ! SafeUrl::isHttpUrl((string) $value)) {
                $fail('URL harus berupa alamat http/https yang valid.');
            }
        };

        return [
            'business_name' => [
                'group' => 'profile',
                'type' => 'text',
                'label' => 'Nama Usaha',
                'input' => 'text',
                'required' => true,
                'rules' => ['required', 'string', 'max:255'],
            ],
            'business_tagline' => [
                'group' => 'profile',
                'type' => 'text',
                'label' => 'Tagline',
                'input' => 'text',
                'required' => false,
                'rules' => ['nullable', 'string', 'max:255'],
            ],
            'business_description' => [
                'group' => 'profile',
                'type' => 'textarea',
                'label' => 'Deskripsi Usaha',
                'input' => 'textarea',
                'required' => false,
                'rows' => 4,
                'rules' => ['nullable', 'string', 'max:5000'],
            ],
            'address' => [
                'group' => 'location',
                'type' => 'textarea',
                'label' => 'Alamat',
                'input' => 'textarea',
                'required' => false,
                'rows' => 3,
                'rules' => ['nullable', 'string', 'max:1000'],
            ],
            'maps_url' => [
                'group' => 'location',
                'type' => 'url',
                'label' => 'Tautan Peta (Google Maps)',
                'input' => 'url',
                'required' => false,
                'rules' => ['nullable', 'string', 'max:2048', $nullableUrl],
            ],
            'operating_hours' => [
                'group' => 'location',
                'type' => 'textarea',
                'label' => 'Jam Operasional',
                'input' => 'textarea',
                'required' => false,
                'rows' => 3,
                'rules' => ['nullable', 'string', 'max:1000'],
            ],
            'phone' => [
                'group' => 'contact',
                'type' => 'tel',
                'label' => 'Nomor Telepon',
                'input' => 'tel',
                'required' => false,
                'rules' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-.\s]{6,30}$/'],
            ],
            'email' => [
                'group' => 'contact',
                'type' => 'email',
                'label' => 'Email',
                'input' => 'email',
                'required' => false,
                'rules' => ['nullable', 'email', 'max:255'],
            ],
            'whatsapp_number' => [
                'group' => 'contact',
                'type' => 'tel',
                'label' => 'Nomor WhatsApp',
                'input' => 'tel',
                'required' => false,
                'hint' => 'Contoh: 0812-3456-7890 atau +62 812 3456 7890. Tautan wa.me akan dinormalisasi otomatis.',
                'rules' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-.\s]{8,30}$/'],
            ],
            'instagram_url' => [
                'group' => 'social',
                'type' => 'url',
                'label' => 'URL Instagram',
                'input' => 'url',
                'required' => false,
                'rules' => ['nullable', 'string', 'max:2048', $nullableUrl],
            ],
            'facebook_url' => [
                'group' => 'social',
                'type' => 'url',
                'label' => 'URL Facebook',
                'input' => 'url',
                'required' => false,
                'rules' => ['nullable', 'string', 'max:2048', $nullableUrl],
            ],
            'tiktok_url' => [
                'group' => 'social',
                'type' => 'url',
                'label' => 'URL TikTok',
                'input' => 'url',
                'required' => false,
                'rules' => ['nullable', 'string', 'max:2048', $nullableUrl],
            ],
        ];
    }

    /**
     * @return array<string, array{label: string, icon: string, description: string, keys: array<int, string>}>
     */
    public static function fieldGroups(): array
    {
        return [
            'profile' => [
                'label' => 'Profil Usaha',
                'icon' => 'flower-2',
                'description' => 'Identitas utama usaha yang tampil di website.',
                'keys' => ['business_name', 'business_tagline', 'business_description'],
            ],
            'location' => [
                'label' => 'Lokasi & Jam Operasional',
                'icon' => 'map-pin',
                'description' => 'Alamat, tautan peta, dan jam buka.',
                'keys' => ['address', 'maps_url', 'operating_hours'],
            ],
            'contact' => [
                'label' => 'Kontak & WhatsApp',
                'icon' => 'phone',
                'description' => 'Telepon, email, dan nomor WhatsApp.',
                'keys' => ['phone', 'email', 'whatsapp_number'],
            ],
            'social' => [
                'label' => 'Media Sosial',
                'icon' => 'share-2',
                'description' => 'Tautan akun media sosial resmi.',
                'keys' => ['instagram_url', 'facebook_url', 'tiktok_url'],
            ],
        ];
    }
}
