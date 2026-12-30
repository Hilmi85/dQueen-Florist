<?php

namespace Database\Seeders;

use App\Models\BusinessSetting;
use Illuminate\Database\Seeder;

class BusinessSettingSeeder extends Seeder
{
    /**
     * Seed default business settings. Existing values are never overwritten.
     */
    public function run(): void
    {
        $defaults = [
            ['group' => 'profile', 'key' => 'business_name', 'value' => 'dQueen Florist', 'type' => 'text'],
            ['group' => 'profile', 'key' => 'business_tagline', 'value' => 'Rangkaian Bunga & Hadiah Spesial', 'type' => 'text'],
            ['group' => 'profile', 'key' => 'business_description', 'value' => 'dQueen Florist menyediakan rangkaian bunga segar, buket, dekorasi, dan hadiah spesial untuk setiap momen berharga Anda.', 'type' => 'textarea'],
            ['group' => 'location', 'key' => 'address', 'value' => '', 'type' => 'textarea'],
            ['group' => 'location', 'key' => 'maps_url', 'value' => '', 'type' => 'url'],
            ['group' => 'location', 'key' => 'operating_hours', 'value' => 'Senin - Sabtu, 08.00 - 20.00 WIB', 'type' => 'textarea'],
            ['group' => 'contact', 'key' => 'phone', 'value' => '', 'type' => 'tel'],
            ['group' => 'contact', 'key' => 'email', 'value' => '', 'type' => 'email'],
            ['group' => 'contact', 'key' => 'whatsapp_number', 'value' => '', 'type' => 'tel'],
            ['group' => 'social', 'key' => 'instagram_url', 'value' => '', 'type' => 'url'],
            ['group' => 'social', 'key' => 'facebook_url', 'value' => '', 'type' => 'url'],
            ['group' => 'social', 'key' => 'tiktok_url', 'value' => '', 'type' => 'url'],
        ];

        foreach ($defaults as $setting) {
            BusinessSetting::query()->firstOrCreate(
                ['key' => $setting['key']],
                $setting,
            );
        }
    }
}
