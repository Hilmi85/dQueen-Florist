<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\BusinessSetting;
use App\Models\Catalog;
use App\Models\Category;
use App\Models\Faq;
use App\Models\GalleryItem;
use App\Models\Partner;
use App\Models\Product;
use App\Models\ProductImage;
use GdImage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Seeder data demo untuk pengembangan lokal.
 *
 * Mengisi kategori, produk + gambar, katalog PDF privat + thumbnail,
 * banner, galeri, mitra, FAQ, dan melengkapi pengaturan usaha yang masih kosong.
 * Gambar/PDF dibuat secara lokal dengan GD sehingga tidak membutuhkan internet.
 *
 * Jalankan: php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    /**
     * @var array<string, array{top: array{0:int,1:int,2:int}, bottom: array{0:int,1:int,2:int}, flowers: array<int, array{0:int,1:int,2:int}>, center: array{0:int,1:int,2:int}, leaf: array{0:int,1:int,2:int}, ink: array{0:int,1:int,2:int}}>
     */
    private const PALETTES = [
        'rose' => [
            'top' => [253, 238, 243],
            'bottom' => [243, 190, 208],
            'flowers' => [[224, 96, 134], [244, 155, 180], [255, 214, 226], [199, 72, 111]],
            'center' => [250, 204, 96],
            'leaf' => [82, 130, 98],
            'ink' => [86, 38, 54],
        ],
        'peach' => [
            'top' => [255, 243, 232],
            'bottom' => [249, 205, 178],
            'flowers' => [[232, 123, 92], [247, 170, 133], [255, 224, 205], [205, 92, 74]],
            'center' => [250, 210, 110],
            'leaf' => [96, 135, 100],
            'ink' => [86, 43, 30],
        ],
        'lavender' => [
            'top' => [246, 239, 252],
            'bottom' => [219, 199, 240],
            'flowers' => [[151, 111, 194], [186, 153, 222], [231, 217, 248], [121, 82, 166]],
            'center' => [250, 207, 120],
            'leaf' => [88, 126, 106],
            'ink' => [56, 36, 82],
        ],
        'gold' => [
            'top' => [255, 250, 235],
            'bottom' => [246, 223, 169],
            'flowers' => [[224, 164, 78], [243, 199, 118], [255, 238, 192], [198, 131, 55]],
            'center' => [176, 106, 45],
            'leaf' => [98, 132, 84],
            'ink' => [70, 48, 26],
        ],
        'sage' => [
            'top' => [241, 248, 241],
            'bottom' => [198, 223, 205],
            'flowers' => [[107, 153, 123], [156, 190, 168], [229, 243, 233], [82, 128, 103]],
            'center' => [245, 200, 105],
            'leaf' => [66, 107, 82],
            'ink' => [36, 64, 48],
        ],
        'plum' => [
            'top' => [249, 237, 245],
            'bottom' => [226, 191, 220],
            'flowers' => [[170, 82, 135], [206, 131, 175], [243, 215, 233], [136, 59, 108]],
            'center' => [250, 205, 112],
            'leaf' => [86, 124, 102],
            'ink' => [66, 31, 57],
        ],
        'sky' => [
            'top' => [239, 247, 252],
            'bottom' => [188, 219, 239],
            'flowers' => [[100, 153, 195], [150, 194, 224], [222, 239, 250], [72, 122, 166]],
            'center' => [250, 206, 105],
            'leaf' => [82, 127, 110],
            'ink' => [32, 57, 82],
        ],
    ];

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('DemoSeeder tidak dijalankan di lingkungan production.');

            return;
        }

        if (! extension_loaded('gd')) {
            throw new RuntimeException('Ekstensi PHP GD diperlukan untuk membuat gambar demo.');
        }

        $this->seedBusinessSettings();
        $categories = $this->seedCategories();
        $this->seedProducts($categories);
        $this->seedCatalogs();
        $this->seedBanners();
        $this->seedGallery();
        $this->seedPartners();
        $this->seedFaqs();

        $this->command?->info('Data demo dQueen Florist berhasil dimasukkan beserta gambar dan PDF.');
    }

    private function seedBusinessSettings(): void
    {
        $demoValues = [
            'address' => ['location', 'textarea', 'Jl. Mawar Indah No. 7, Kel. Sukamaju, Kec. Coblong, Bandung, Jawa Barat 40134'],
            'maps_url' => ['location', 'url', 'https://maps.google.com/?q=Jl.+Mawar+Indah+No.+7+Bandung'],
            'operating_hours' => ['location', 'textarea', "Senin - Sabtu, 08.00 - 20.00 WIB\nMinggu, 09.00 - 17.00 WIB"],
            'phone' => ['contact', 'tel', '+62 22 1234 5678'],
            'email' => ['contact', 'email', 'halo@dqueenflorist.test'],
            'whatsapp_number' => ['contact', 'tel', '0812-3456-7890'],
            'instagram_url' => ['social', 'url', 'https://instagram.com/dqueenflorist'],
            'facebook_url' => ['social', 'url', 'https://facebook.com/dqueenflorist'],
            'tiktok_url' => ['social', 'url', 'https://tiktok.com/@dqueenflorist'],
        ];

        foreach ($demoValues as $key => [$group, $type, $value]) {
            $setting = BusinessSetting::query()->firstOrCreate(
                ['key' => $key],
                ['group' => $group, 'value' => '', 'type' => $type],
            );

            if (blank($setting->value)) {
                $setting->update(['value' => $value]);
            }
        }
    }

    /**
     * @return array<string, Category>
     */
    private function seedCategories(): array
    {
        $defs = [
            [
                'name' => 'Buket Bunga',
                'slug' => 'buket-bunga',
                'description' => 'Rangkaian buket bunga segar untuk wisuda, ulang tahun, dan momen spesial.',
                'image' => 'categories/buket-bunga.jpg',
                'sort' => 1,
                'palette' => 'rose',
            ],
            [
                'name' => 'Papan Bunga',
                'slug' => 'papan-bunga',
                'description' => 'Papan ucapan selamat, dukacita, dan perayaan acara dengan rangkaian bunga segar.',
                'image' => 'categories/papan-bunga.jpg',
                'sort' => 2,
                'palette' => 'gold',
            ],
            [
                'name' => 'Dekorasi Acara',
                'slug' => 'dekorasi-acara',
                'description' => 'Dekorasi bunga untuk pernikahan, lamaran, grand opening, dan acara kantor.',
                'image' => 'categories/dekorasi-acara.jpg',
                'sort' => 3,
                'palette' => 'lavender',
            ],
        ];

        $categories = [];

        foreach ($defs as $def) {
            $category = Category::withTrashed()->firstOrCreate(
                ['slug' => $def['slug']],
                [
                    'name' => $def['name'],
                    'description' => $def['description'],
                    'image_path' => $def['image'],
                    'is_active' => true,
                    'sort_order' => $def['sort'],
                ],
            );

            $this->putPublic($def['image'], $this->renderFloral(1200, 800, $def['palette'], 'category-'.$def['slug'], 'category'));
            $categories[$def['slug']] = $category;
        }

        return $categories;
    }

    /**
     * @param  array<string, Category>  $categories
     */
    private function seedProducts(array $categories): void
    {
        $defs = [
            [
                'category' => 'buket-bunga',
                'name' => 'Buket Mawar Pink',
                'slug' => 'buket-mawar-pink',
                'description' => "Buket mawar pink segar yang dirangkai rapi dengan wrapping kertas warna lembut. Cocok untuk hadiah ulang tahun, anniversary, atau ucapan terima kasih kepada orang tersayang.\n\nIsi: 12 tangkai mawar pink segar, baby breath, dan daun filler.",
                'price_type' => 'fixed',
                'price' => '150000',
                'flags' => ['is_featured' => true],
                'available' => true,
                'sort' => 1,
                'images' => ['rose', 'peach'],
            ],
            [
                'category' => 'buket-bunga',
                'name' => 'Buket Matahari Ceria',
                'slug' => 'buket-matahari-ceria',
                'description' => "Buket bunga matahari yang ceria dan hangat untuk menyemangati hari seseorang. Dirangkai bersama baby breath dan daun hijau segar dalam wrapping kraft modern.\n\nIsi: 5 tangkai bunga matahari, baby breath, dan daun filler.",
                'price_type' => 'fixed',
                'price' => '175000',
                'flags' => ['is_popular' => true],
                'available' => true,
                'sort' => 2,
                'images' => ['gold'],
            ],
            [
                'category' => 'buket-bunga',
                'name' => 'Buket Baby Breath',
                'slug' => 'buket-baby-breath',
                'description' => "Buket baby breath putih yang elegan dan tahan lama. Pilihan sempurna untuk wisuda, lamaran, atau dekorasi meja dengan nuansa lembut dan minimalis.\n\nIsi: baby breath premium dan wrapping warna netral.",
                'price_type' => 'fixed',
                'price' => '125000',
                'flags' => ['is_bestseller' => true],
                'available' => true,
                'sort' => 3,
                'images' => ['sage'],
            ],
            [
                'category' => 'buket-bunga',
                'name' => 'Buket Wisuda Spesial',
                'slug' => 'buket-wisuda-spesial',
                'description' => "Buket wisuda berukuran besar dengan kombinasi mawar, krisan, dan baby breath. Dilengkapi pita ucapan dan kartu selamat yang dapat disesuaikan.\n\nIsi: 15 tangkai campuran bunga segar dan daun filler.",
                'price_type' => 'fixed',
                'price' => '200000',
                'flags' => ['is_featured' => true, 'is_bestseller' => true],
                'available' => true,
                'sort' => 4,
                'images' => ['lavender', 'rose'],
            ],
            [
                'category' => 'buket-bunga',
                'name' => 'Buket Bunga Kering',
                'slug' => 'buket-bunga-kering',
                'description' => "Buket bunga kering bergaya estetik yang dapat disimpan lama sebagai penghias ruangan. Tersedia dalam nuansa earth tone yang hangat.\n\nIsi: campuran bunga kering pilihan dan wrapping kertas kraft.",
                'price_type' => 'starting_from',
                'price' => '250000',
                'flags' => ['is_popular' => true],
                'available' => true,
                'sort' => 5,
                'images' => ['peach'],
            ],
            [
                'category' => 'buket-bunga',
                'name' => 'Buket Custom Request',
                'slug' => 'buket-custom-request',
                'description' => "Ingin buket sesuai warna, ukuran, dan budget tertentu? Tim florist kami siap membantu merangkai buket custom sesuai keinginan Anda. Silakan konsultasikan kebutuhan melalui WhatsApp.\n\nHarga menyesuaikan jenis bunga dan ukuran buket.",
                'price_type' => 'contact',
                'price' => null,
                'flags' => [],
                'available' => true,
                'sort' => 6,
                'images' => ['plum'],
            ],
            [
                'category' => 'papan-bunga',
                'name' => 'Papan Ucapan Selamat',
                'slug' => 'papan-ucapan-selamat',
                'description' => "Papan bunga ucapan selamat untuk pembukaan toko, pelantikan, pernikahan, atau pencapaian lainnya. Rangkaian bunga segar disusun rapi di atas papan dengan tulisan sesuai pesanan.\n\nHarga mulai dari, menyesuaikan ukuran papan dan jumlah bunga.",
                'price_type' => 'starting_from',
                'price' => '450000',
                'flags' => ['is_featured' => true],
                'available' => true,
                'sort' => 7,
                'images' => ['rose'],
            ],
            [
                'category' => 'papan-bunga',
                'name' => 'Papan Dukacita',
                'slug' => 'papan-dukacita',
                'description' => "Papan bunga dukacita untuk menyampaikan belasungkawa kepada keluarga, rekan, atau kerabat. Disusun dengan nuansa putih dan hijau yang lembut serta tulisan yang penuh penghormatan.\n\nHarga mulai dari, menyesuaikan ukuran papan dan rangkaian bunga.",
                'price_type' => 'starting_from',
                'price' => '400000',
                'flags' => [],
                'available' => true,
                'sort' => 8,
                'images' => ['sage'],
            ],
            [
                'category' => 'papan-bunga',
                'name' => 'Papan Bunga Pernikahan',
                'slug' => 'papan-bunga-pernikahan',
                'description' => "Papan bunga pernikahan dengan rangkaian bunga blush pink dan putih yang romantis. Cocok diletakkan di pintu masuk atau area resepsi pernikahan.\n\nIsi: rangkaian bunga segar pada papan ukuran 1,5 x 1 meter.",
                'price_type' => 'fixed',
                'price' => '650000',
                'flags' => ['is_popular' => true],
                'available' => true,
                'sort' => 9,
                'images' => ['peach'],
            ],
            [
                'category' => 'dekorasi-acara',
                'name' => 'Dekorasi Pelaminan',
                'slug' => 'dekorasi-pelaminan',
                'description' => "Dekorasi pelaminan lengkap dengan rangkaian bunga segar, backdrop, dan pencahayaan hangat. Tim kami membantu menyesuaikan konsep warna dan tema acara pernikahan Anda.\n\nHarga menyesuaikan konsep, lokasi, dan kebutuhan dekorasi.",
                'price_type' => 'contact',
                'price' => null,
                'flags' => ['is_featured' => true, 'is_popular' => true],
                'available' => true,
                'sort' => 10,
                'images' => ['lavender', 'rose'],
            ],
            [
                'category' => 'dekorasi-acara',
                'name' => 'Dekorasi Meja Acara',
                'slug' => 'dekorasi-meja-acara',
                'description' => "Rangkaian bunga meja untuk menghias meja tamu, meja registrasi, atau meja makan acara kantor dan keluarga. Memberikan sentuhan segar dan elegan pada ruangan.\n\nHarga mulai dari, menyesuaikan jumlah meja dan jenis bunga.",
                'price_type' => 'starting_from',
                'price' => '350000',
                'flags' => [],
                'available' => true,
                'sort' => 11,
                'images' => ['sage'],
            ],
            [
                'category' => 'dekorasi-acara',
                'name' => 'Dekorasi Grand Opening',
                'slug' => 'dekorasi-grand-opening',
                'description' => "Dekorasi bunga untuk pembukaan toko, kantor, atau restoran. Meliputi standing flower, rangkaian meja, dan hiasan pintu masuk dengan nuansa meriah.\n\nCatatan: stok jadwal dekorasi untuk paket ini sedang penuh; silakan hubungi kami untuk ketersediaan tanggal.",
                'price_type' => 'fixed',
                'price' => '750000',
                'flags' => ['is_bestseller' => true],
                'available' => false,
                'sort' => 12,
                'images' => ['gold'],
            ],
        ];

        foreach ($defs as $index => $def) {
            $product = Product::withTrashed()->firstOrCreate(
                ['slug' => $def['slug']],
                [
                    'category_id' => $categories[$def['category']]->id,
                    'name' => $def['name'],
                    'description' => $def['description'],
                    'price_type' => $def['price_type'],
                    'price' => $def['price'],
                    'is_available' => $def['available'],
                    'is_active' => true,
                    'sort_order' => $def['sort'],
                    'meta_title' => $def['name'].' - dQueen Florist',
                    'meta_description' => 'Pesan '.$def['name'].' dari dQueen Florist dengan rangkaian bunga segar berkualitas.',
                ] + $def['flags'],
            );

            foreach ($def['images'] as $imageIndex => $palette) {
                $number = $imageIndex + 1;
                $path = 'products/'.$def['slug'].'-'.$number.'.jpg';

                $this->putPublic(
                    $path,
                    $this->renderFloral(1200, 800, $palette, 'product-'.$def['slug'].'-'.$number, 'product', ($index + $imageIndex) % 3),
                );

                ProductImage::query()->updateOrCreate(
                    ['product_id' => $product->id, 'image_path' => $path],
                    [
                        'alt_text' => $def['name'].' - tampak '.$number,
                        'is_primary' => $number === 1,
                        'sort_order' => $number,
                    ],
                );
            }
        }
    }

    private function seedCatalogs(): void
    {
        $defs = [
            [
                'title' => 'Katalog Bunga 2026',
                'slug' => 'katalog-bunga-2026',
                'description' => 'Koleksi buket dan rangkaian bunga terbaru tahun 2026 untuk wisuda, ulang tahun, dan momen spesial.',
                'palette' => 'rose',
                'sort' => 1,
                'lines' => [
                    'Buket Mawar Pink - Rp 150.000',
                    'Buket Matahari Ceria - Rp 175.000',
                    'Buket Baby Breath - Rp 125.000',
                    'Buket Wisuda Spesial - Rp 200.000',
                    'Buket Custom Request - Hubungi Kami',
                    '',
                    'Tersedia rangkaian bunga segar untuk wisuda, ulang tahun, dan hadiah spesial.',
                ],
            ],
            [
                'title' => 'Katalog Papan Bunga & Dekorasi',
                'slug' => 'katalog-papan-dekorasi',
                'description' => 'Pilihan papan ucapan, papan dukacita, dan dekorasi bunga untuk berbagai acara.',
                'palette' => 'gold',
                'sort' => 2,
                'lines' => [
                    'Papan Ucapan Selamat - mulai Rp 450.000',
                    'Papan Dukacita - mulai Rp 400.000',
                    'Papan Bunga Pernikahan - Rp 650.000',
                    'Dekorasi Meja Acara - mulai Rp 350.000',
                    'Dekorasi Grand Opening - Rp 750.000',
                    '',
                    'Hubungi kami untuk konsultasi konsep dan penawaran harga terbaru.',
                ],
            ],
            [
                'title' => 'Katalog Paket Pernikahan',
                'slug' => 'katalog-paket-pernikahan',
                'description' => 'Inspirasi dekorasi pelaminan dan rangkaian bunga untuk hari istimewa Anda.',
                'palette' => 'lavender',
                'sort' => 3,
                'lines' => [
                    'Dekorasi Pelaminan - Hubungi Kami',
                    'Papan Bunga Pernikahan - Rp 650.000',
                    'Dekorasi Meja Acara - mulai Rp 350.000',
                    'Buket Wisuda Spesial - Rp 200.000',
                    '',
                    'Setiap paket dapat disesuaikan dengan tema warna dan lokasi acara Anda.',
                ],
            ],
        ];

        foreach ($defs as $def) {
            $pdfPath = 'catalogs/pdf/'.$def['slug'].'.pdf';
            $thumbnailPath = 'catalogs/thumbnails/'.$def['slug'].'.jpg';

            Catalog::withTrashed()->firstOrCreate(
                ['pdf_path' => $pdfPath],
                [
                    'title' => $def['title'],
                    'description' => $def['description'],
                    'thumbnail_path' => $thumbnailPath,
                    'is_active' => true,
                    'sort_order' => $def['sort'],
                ],
            );

            $this->putLocal($pdfPath, $this->renderPdf($def['title'], $def['lines']));
            $this->putPublic(
                $thumbnailPath,
                $this->renderCatalogCover(1200, 900, $def['palette'], 'catalog-'.$def['slug'], $def['title'], 'dQueen Florist'),
            );
        }
    }

    private function seedBanners(): void
    {
        $defs = [
            [
                'title' => 'Bunga Segar Setiap Hari',
                'subtitle' => 'Buket & dekorasi bunga untuk semua momen',
                'image' => 'banners/banner-1.jpg',
                'button_label' => 'Lihat Koleksi',
                'button_link' => '/produk',
                'sort' => 1,
                'palette' => 'rose',
            ],
            [
                'title' => 'Konsultasi Gratis via WhatsApp',
                'subtitle' => 'Tim florist kami siap membantu memilih rangkaian terbaik',
                'image' => 'banners/banner-2.jpg',
                'button_label' => 'Hubungi Kami',
                'button_link' => '/kontak',
                'sort' => 2,
                'palette' => 'peach',
            ],
            [
                'title' => 'Dekorasi Pernikahan Impian',
                'subtitle' => 'Wujudkan acara istimewa dengan dekorasi bunga pilihan',
                'image' => 'banners/banner-3.jpg',
                'button_label' => 'Lihat Katalog',
                'button_link' => '/katalog',
                'sort' => 3,
                'palette' => 'plum',
            ],
        ];

        foreach ($defs as $def) {
            Banner::query()->firstOrCreate(
                ['image_path' => $def['image']],
                [
                    'title' => $def['title'],
                    'subtitle' => $def['subtitle'],
                    'button_label' => $def['button_label'],
                    'button_link' => $def['button_link'],
                    'is_active' => true,
                    'sort_order' => $def['sort'],
                ],
            );

            $this->putPublic($def['image'], $this->renderFloral(1600, 700, $def['palette'], 'banner-'.$def['sort'], 'banner'));
        }
    }

    private function seedGallery(): void
    {
        $defs = [
            ['title' => 'Dekorasi Pernikahan', 'description' => 'Dekorasi bunga acara pernikahan dengan nuansa lavender dan blush pink.', 'image' => 'gallery/dekorasi-pernikahan.jpg', 'sort' => 1, 'palette' => 'lavender'],
            ['title' => 'Buket Wisuda', 'description' => 'Buket bunga wisuda berwarna cerah untuk momen kelulusan.', 'image' => 'gallery/buket-wisuda.jpg', 'sort' => 2, 'palette' => 'peach'],
            ['title' => 'Papan Ucapan Selamat', 'description' => 'Papan bunga ucapan selamat untuk pembukaan toko dan kantor.', 'image' => 'gallery/papan-ucapan-selamat.jpg', 'sort' => 3, 'palette' => 'rose'],
            ['title' => 'Dekorasi Meja Acara', 'description' => 'Rangkaian bunga meja untuk acara kantor dan pertemuan keluarga.', 'image' => 'gallery/dekorasi-meja-acara.jpg', 'sort' => 4, 'palette' => 'sage'],
            ['title' => 'Buket Mawar Pink', 'description' => 'Buket mawar pink segar dengan wrapping lembut dan romantis.', 'image' => 'gallery/buket-mawar-pink.jpg', 'sort' => 5, 'palette' => 'rose'],
            ['title' => 'Dekorasi Grand Opening', 'description' => 'Dekorasi bunga meriah untuk pembukaan usaha baru.', 'image' => 'gallery/dekorasi-grand-opening.jpg', 'sort' => 6, 'palette' => 'gold'],
        ];

        foreach ($defs as $def) {
            GalleryItem::withTrashed()->firstOrCreate(
                ['image_path' => $def['image']],
                [
                    'title' => $def['title'],
                    'description' => $def['description'],
                    'is_active' => true,
                    'sort_order' => $def['sort'],
                ],
            );

            $this->putPublic($def['image'], $this->renderFloral(1200, 900, $def['palette'], 'gallery-'.$def['sort'], 'gallery'));
        }
    }

    private function seedPartners(): void
    {
        $defs = [
            [
                'name' => 'Toko Bunga Nusantara',
                'initials' => 'TN',
                'description' => 'Mitra pengadaan bunga segar lokal untuk kebutuhan rangkaian kami.',
                'logo' => 'partners/toko-bunga-nusantara.png',
                'website' => 'https://mitra-nusantara.example',
                'sort' => 1,
                'palette' => 'sage',
            ],
            [
                'name' => 'Wedding Organizer Harmoni',
                'initials' => 'WH',
                'description' => 'Mitra dekorasi pernikahan dan koordinasi acara.',
                'logo' => 'partners/wedding-organizer-harmoni.png',
                'website' => 'https://harmoni-wedding.example',
                'sort' => 2,
                'palette' => 'rose',
            ],
            [
                'name' => 'Katering Rasa Kita',
                'initials' => 'RK',
                'description' => 'Mitra paket acara kantor dan konsumsi tamu.',
                'logo' => 'partners/katering-rasa-kita.png',
                'website' => null,
                'sort' => 3,
                'palette' => 'gold',
            ],
            [
                'name' => 'Butik Bunga Senja',
                'initials' => 'BS',
                'description' => 'Mitra florist untuk dekorasi acara dan hampers bunga.',
                'logo' => 'partners/butik-bunga-senja.png',
                'website' => 'https://butiksenja.example',
                'sort' => 4,
                'palette' => 'plum',
            ],
        ];

        foreach ($defs as $def) {
            Partner::query()->firstOrCreate(
                ['logo_path' => $def['logo']],
                [
                    'name' => $def['name'],
                    'description' => $def['description'],
                    'website_url' => $def['website'],
                    'is_active' => true,
                    'sort_order' => $def['sort'],
                ],
            );

            $this->putPublic(
                $def['logo'],
                $this->renderPartnerLogo(600, 300, $def['palette'], $def['name'], $def['initials']),
            );
        }
    }

    private function seedFaqs(): void
    {
        $defs = [
            [
                'question' => 'Berapa lama proses pemesanan?',
                'answer' => 'Pemesanan reguler dapat diproses pada hari yang sama untuk area Bandung. Untuk pesanan acara atau dekorasi, sebaiknya dilakukan minimal 2-3 hari sebelumnya agar jadwal dan bahan bunga dapat disiapkan dengan optimal.',
                'sort' => 1,
            ],
            [
                'question' => 'Apakah bisa request warna dan jenis bunga?',
                'answer' => 'Tentu. Kami dapat menyesuaikan warna, jenis bunga, dan ukuran rangkaian sesuai preferensi Anda. Silakan konsultasikan kebutuhan melalui WhatsApp agar tim florist kami dapat memberikan rekomendasi terbaik.',
                'sort' => 2,
            ],
            [
                'question' => 'Apakah tersedia pengiriman?',
                'answer' => 'Pengiriman tersedia untuk area Bandung dan sekitarnya. Biaya pengiriman diinformasikan saat konfirmasi pesanan, tergantung jarak dan waktu pengiriman yang dipilih.',
                'sort' => 3,
            ],
            [
                'question' => 'Bagaimana cara pembayaran?',
                'answer' => 'Detail metode pembayaran akan diinformasikan oleh tim kami melalui WhatsApp setelah pesanan dan total biaya dikonfirmasi. Kami tidak meminta pembayaran melalui link yang tidak resmi.',
                'sort' => 4,
            ],
            [
                'question' => 'Apakah bisa memesan untuk acara pernikahan?',
                'answer' => 'Bisa. Kami melayani dekorasi pelaminan, papan bunga pernikahan, dekorasi meja, hingga buket untuk acara pernikahan. Untuk paket acara, silakan hubungi kami lebih awal agar konsep dan jadwal dapat disesuaikan.',
                'sort' => 5,
            ],
            [
                'question' => 'Apakah bisa konsultasi dulu sebelum memesan?',
                'answer' => 'Tentu. Anda dapat menghubungi kami melalui WhatsApp atau halaman kontak untuk berkonsultasi mengenai jenis bunga, warna, budget, dan kebutuhan acara sebelum melakukan pemesanan.',
                'sort' => 6,
            ],
        ];

        foreach ($defs as $def) {
            Faq::withTrashed()->firstOrCreate(
                ['question' => $def['question']],
                [
                    'answer' => $def['answer'],
                    'is_active' => true,
                    'sort_order' => $def['sort'],
                ],
            );
        }
    }

    private function putPublic(string $path, string $bytes): void
    {
        if (! Storage::disk('public')->put($path, $bytes)) {
            throw new RuntimeException("Gagal menulis file publik: {$path}");
        }
    }

    private function putLocal(string $path, string $bytes): void
    {
        if (! Storage::disk('local')->put($path, $bytes)) {
            throw new RuntimeException("Gagal menulis file privat: {$path}");
        }
    }

    /**
     * @return array{top: array{0:int,1:int,2:int}, bottom: array{0:int,1:int,2:int}, flowers: array<int, array{0:int,1:int,2:int}>, center: array{0:int,1:int,2:int}, leaf: array{0:int,1:int,2:int}, ink: array{0:int,1:int,2:int}}
     */
    private function palette(string $name): array
    {
        return self::PALETTES[$name] ?? self::PALETTES['rose'];
    }

    private function renderFloral(int $width, int $height, string $paletteName, string $seed, string $kind, int $variant = 0): string
    {
        $palette = $this->palette($paletteName);
        $image = $this->background($width, $height, $palette, $seed);
        $min = min($width, $height);

        $positions = match ($kind) {
            'category' => [
                [0.66, 0.47, 0.280, 8],
                [0.34, 0.63, 0.170, 7],
                [0.85, 0.75, 0.100, 6],
            ],
            'gallery' => [
                [0.64, 0.46, 0.260, 8],
                [0.35, 0.68, 0.160, 7],
                [0.84, 0.76, 0.105, 6],
                [0.80, 0.22, 0.070, 5],
            ],
            'banner' => [
                [0.73, 0.49, 0.270, 8],
                [0.88, 0.27, 0.170, 7],
                [0.61, 0.74, 0.140, 6],
                [0.94, 0.72, 0.090, 5],
                [0.55, 0.26, 0.065, 5],
            ],
            'catalog' => [
                [0.80, 0.24, 0.230, 8],
                [0.58, 0.20, 0.140, 7],
                [0.93, 0.42, 0.100, 6],
                [0.12, 0.16, 0.075, 5],
            ],
            default => match (($variant % 3 + 3) % 3) {
                1 => [
                    [0.58, 0.44, 0.230, 7],
                    [0.80, 0.64, 0.150, 8],
                    [0.32, 0.72, 0.100, 6],
                    [0.78, 0.22, 0.075, 5],
                ],
                2 => [
                    [0.70, 0.52, 0.220, 9],
                    [0.36, 0.38, 0.150, 7],
                    [0.48, 0.76, 0.110, 6],
                    [0.88, 0.24, 0.070, 5],
                ],
                default => [
                    [0.66, 0.46, 0.235, 8],
                    [0.40, 0.66, 0.155, 7],
                    [0.82, 0.75, 0.105, 6],
                    [0.25, 0.26, 0.070, 5],
                ],
            },
        };

        foreach ($positions as $i => $position) {
            $this->drawFlower(
                $image,
                (int) round($width * $position[0]),
                (int) round($height * $position[1]),
                (int) round($min * $position[2]),
                $palette,
                $position[3],
                $i * 17.0,
                $i,
            );
        }

        return $this->jpegBytes($image);
    }

    private function renderCatalogCover(int $width, int $height, string $paletteName, string $seed, string $title, string $subtitle): string
    {
        $palette = $this->palette($paletteName);
        $image = $this->background($width, $height, $palette, $seed);

        foreach ([
            [0.80, 0.24, 0.230, 8],
            [0.58, 0.20, 0.140, 7],
            [0.93, 0.42, 0.100, 6],
            [0.12, 0.16, 0.075, 5],
        ] as $i => $position) {
            $this->drawFlower(
                $image,
                (int) round($width * $position[0]),
                (int) round($height * $position[1]),
                (int) round(min($width, $height) * $position[2]),
                $palette,
                $position[3],
                $i * 19.0,
                $i,
            );
        }

        $panel = imagecolorallocatealpha($image, 255, 255, 255, 28);
        imagefilledrectangle($image, 70, 560, 1130, 842, $panel);

        $accentRgb = $palette['flowers'][0];
        $accent = imagecolorallocatealpha($image, $accentRgb[0], $accentRgb[1], $accentRgb[2], 0);
        imagefilledrectangle($image, 108, 606, 116, 796, $accent);

        $this->drawText($image, 19, 146, 628, $palette['ink'], 'sansBold', 'KATALOG PRODUK');
        $this->drawText($image, 18, 820, 628, $palette['ink'], 'sansBold', $subtitle);

        $titleLines = $this->wrapText($title, 52, 'serifBold', 900);
        $baseline = 700;
        foreach (array_slice($titleLines, 0, 2) as $line) {
            $this->drawText($image, 52, 146, $baseline, $palette['ink'], 'serifBold', $line);
            $baseline += 62;
        }

        $this->drawText($image, 20, 146, 808, [104, 92, 92], 'sans', 'Rangkaian bunga segar untuk momen berharga Anda.');

        return $this->jpegBytes($image);
    }

    private function renderPartnerLogo(int $width, int $height, string $paletteName, string $name, string $initials): string
    {
        $palette = $this->palette($paletteName);
        $image = imagecreatetruecolor($width, $height);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        $transparent = imagecolorallocatealpha($image, 0, 0, 0, 127);
        imagefill($image, 0, 0, $transparent);
        imagealphablending($image, true);

        $accentRgb = $palette['flowers'][0];
        $accent = imagecolorallocatealpha($image, $accentRgb[0], $accentRgb[1], $accentRgb[2], 0);
        imagefilledellipse($image, 106, 150, 164, 164, $accent);

        $this->drawCenteredText($image, 'serifBold', 62, 106, 148, [255, 255, 255], $initials);

        $nameLines = array_slice($this->wrapText($name, 43, 'sansBold', 356), 0, 3);
        $lineHeight = 50;
        $textBlockHeight = count($nameLines) * $lineHeight;
        $baseline = (int) round(($height - $textBlockHeight) / 2 + 43);

        foreach ($nameLines as $line) {
            $this->drawText($image, 43, 222, $baseline, $palette['ink'], 'sansBold', $line);
            $baseline += $lineHeight;
        }

        $this->drawText($image, 17, 224, min($height - 22, $baseline + 18), $accentRgb, 'sansBold', 'MITRA dQUEEN FLORIST');

        return $this->pngBytes($image);
    }

    /**
     * @param  array{top: array{0:int,1:int,2:int}, bottom: array{0:int,1:int,2:int}, flowers: array<int, array{0:int,1:int,2:int}>, center: array{0:int,1:int,2:int}, leaf: array{0:int,1:int,2:int}, ink: array{0:int,1:int,2:int}}  $palette
     */
    private function background(int $width, int $height, array $palette, string $seed): GdImage
    {
        $image = imagecreatetruecolor($width, $height);
        imagealphablending($image, true);
        mt_srand(crc32($seed));

        for ($y = 0; $y < $height; $y++) {
            $t = $height > 1 ? $y / ($height - 1) : 0;
            $r = (int) round($palette['top'][0] + ($palette['bottom'][0] - $palette['top'][0]) * $t);
            $g = (int) round($palette['top'][1] + ($palette['bottom'][1] - $palette['top'][1]) * $t);
            $b = (int) round($palette['top'][2] + ($palette['bottom'][2] - $palette['top'][2]) * $t);
            $line = imagecolorallocate($image, $r, $g, $b);
            imageline($image, 0, $y, $width - 1, $y, $line);
        }

        for ($i = 0; $i < 14; $i++) {
            $radius = mt_rand((int) ($width * 0.06), (int) ($width * 0.22));
            $cx = mt_rand(-$radius, $width + $radius);
            $cy = mt_rand(-$radius, $height + $radius);
            $alpha = mt_rand(88, 112);
            $white = imagecolorallocatealpha($image, 255, 255, 255, $alpha);
            imagefilledellipse($image, $cx, $cy, $radius * 2, $radius * 2, $white);
        }

        return $image;
    }

    /**
     * @param  array{flowers: array<int, array{0:int,1:int,2:int}>, center: array{0:int,1:int,2:int}, leaf: array{0:int,1:int,2:int}}  $palette
     */
    private function drawFlower(GdImage $image, int $cx, int $cy, int $size, array $palette, int $petals, float $angleOffset, int $colorShift): void
    {
        if ($size < 12) {
            return;
        }

        $leaf = $palette['leaf'];
        foreach ([38.0, 142.0, 235.0] as $leafAngle) {
            $rad = deg2rad($leafAngle);
            $lx = (int) round($cx + cos($rad) * $size * 0.82);
            $ly = (int) round($cy + sin($rad) * $size * 0.82);
            $this->blitRotatedEllipse($image, $lx, $ly, (int) round($size * 0.42), (int) round($size * 1.15), 90 - $leafAngle, $leaf, 26);
        }

        $colorCount = count($palette['flowers']);
        for ($i = 0; $i < $petals; $i++) {
            $angle = $angleOffset + ($i * 360 / $petals);
            $rad = deg2rad($angle);
            $px = (int) round($cx + cos($rad) * $size * 0.56);
            $py = (int) round($cy + sin($rad) * $size * 0.56);
            $color = $palette['flowers'][($i + $colorShift) % $colorCount];
            $this->blitRotatedEllipse($image, $px, $py, (int) round($size * 0.72), (int) round($size * 1.36), 90 - $angle, $color, 8);
        }

        for ($i = 0; $i < $petals; $i++) {
            $angle = $angleOffset + (($i + 0.5) * 360 / $petals);
            $rad = deg2rad($angle);
            $px = (int) round($cx + cos($rad) * $size * 0.30);
            $py = (int) round($cy + sin($rad) * $size * 0.30);
            $color = $this->mixColor($palette['flowers'][0], [255, 255, 255], 0.58);
            $this->blitRotatedEllipse($image, $px, $py, (int) round($size * 0.48), (int) round($size * 0.94), 90 - $angle, $color, 18);
        }

        $center = $palette['center'];
        $centerColor = imagecolorallocatealpha($image, $center[0], $center[1], $center[2], 0);
        imagefilledellipse($image, $cx, $cy, (int) round($size * 0.58), (int) round($size * 0.58), $centerColor);

        $darkCenter = $this->mixColor($center, [110, 64, 35], 0.38);
        $darkColor = imagecolorallocatealpha($image, $darkCenter[0], $darkCenter[1], $darkCenter[2], 0);
        imagefilledellipse($image, $cx, $cy, (int) round($size * 0.34), (int) round($size * 0.34), $darkColor);

        $highlight = imagecolorallocatealpha($image, 255, 255, 255, 72);
        imagefilledellipse(
            $image,
            (int) round($cx - $size * 0.22),
            (int) round($cy - $size * 0.24),
            (int) round($size * 0.16),
            (int) round($size * 0.12),
            $highlight,
        );
    }

    /**
     * @param  array{0:int,1:int,2:int}  $rgb
     */
    private function blitRotatedEllipse(GdImage $image, int $cx, int $cy, int $width, int $height, float $angle, array $rgb, int $alpha = 0): void
    {
        $pad = (int) ceil(max($width, $height) * 1.25) + 6;
        if ($pad % 2 !== 0) {
            $pad++;
        }

        $temp = imagecreatetruecolor($pad, $pad);
        imagealphablending($temp, false);
        imagesavealpha($temp, true);
        $transparent = imagecolorallocatealpha($temp, 0, 0, 0, 127);
        imagefill($temp, 0, 0, $transparent);
        imagealphablending($temp, true);

        $color = imagecolorallocatealpha($temp, $rgb[0], $rgb[1], $rgb[2], $alpha);
        imagefilledellipse($temp, (int) ($pad / 2), (int) ($pad / 2), $width, $height, $color);

        $rotated = imagerotate($temp, $angle, $transparent);
        if ($rotated === false) {
            imagedestroy($temp);

            return;
        }

        imagesavealpha($rotated, true);
        imagealphablending($image, true);
        imagecopy(
            $image,
            $rotated,
            $cx - (int) floor(imagesx($rotated) / 2),
            $cy - (int) floor(imagesy($rotated) / 2),
            0,
            0,
            imagesx($rotated),
            imagesy($rotated),
        );

        imagedestroy($temp);
        imagedestroy($rotated);
    }

    /**
     * @param  array{0:int,1:int,2:int}  $a
     * @param  array{0:int,1:int,2:int}  $b
     * @return array{0:int,1:int,2:int}
     */
    private function mixColor(array $a, array $b, float $ratio): array
    {
        return [
            (int) round($a[0] + ($b[0] - $a[0]) * $ratio),
            (int) round($a[1] + ($b[1] - $a[1]) * $ratio),
            (int) round($a[2] + ($b[2] - $a[2]) * $ratio),
        ];
    }

    private function drawText(GdImage $image, float $size, int $x, int $baseline, array $rgb, string $fontKey, string $text, int $alpha = 0): void
    {
        $font = $this->fontPath($fontKey);
        $color = imagecolorallocatealpha($image, $rgb[0], $rgb[1], $rgb[2], $alpha);

        if ($font !== null) {
            imagettftext($image, $size, 0, $x, $baseline, $color, $font, $text);

            return;
        }

        imagestring($image, 5, $x, max(0, $baseline - 18), $text, $color);
    }

    private function drawCenteredText(GdImage $image, string $fontKey, float $size, int $cx, int $cy, array $rgb, string $text): void
    {
        $font = $this->fontPath($fontKey);
        if ($font === null) {
            $this->drawText($image, $size, $cx - 18, $cy + 6, $rgb, $fontKey, $text);

            return;
        }

        $box = imagettfbbox($size, 0, $font, $text);
        if ($box === false) {
            return;
        }

        $minX = min($box[0], $box[2], $box[4], $box[6]);
        $maxX = max($box[0], $box[2], $box[4], $box[6]);
        $minY = min($box[1], $box[3], $box[5], $box[7]);
        $maxY = max($box[1], $box[3], $box[5], $box[7]);

        $x = (int) round($cx - ($maxX - $minX) / 2 - $minX);
        $baseline = (int) round($cy - ($maxY - $minY) / 2 - $minY);

        $this->drawText($image, $size, $x, $baseline, $rgb, $fontKey, $text);
    }

    /**
     * @return array<int, string>
     */
    private function wrapText(string $text, float $size, string $fontKey, int $maxWidth): array
    {
        $font = $this->fontPath($fontKey);
        $words = preg_split('/\s+/', trim($text)) ?: [];
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            $candidate = $current === '' ? $word : $current.' '.$word;
            $tooWide = $font !== null && $this->textWidth($candidate, $size, $font) > $maxWidth;

            if ($tooWide && $current !== '') {
                $lines[] = $current;
                $current = $word;
            } else {
                $current = $candidate;
            }
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        return $lines === [] ? [''] : $lines;
    }

    private function textWidth(string $text, float $size, string $font): int
    {
        $box = imagettfbbox($size, 0, $font, $text);
        if ($box === false) {
            return strlen($text) * (int) round($size * 0.6);
        }

        return max($box[0], $box[2], $box[4], $box[6]) - min($box[0], $box[2], $box[4], $box[6]);
    }

    private function fontPath(string $key): ?string
    {
        $candidates = match ($key) {
            'serifBold' => [
                'C:/Windows/Fonts/georgiab.ttf',
                '/usr/share/fonts/truetype/dejavu/DejaVuSerif-Bold.ttf',
                '/usr/share/fonts/truetype/liberation/LiberationSerif-Bold.ttf',
            ],
            'sansBold' => [
                'C:/Windows/Fonts/segoeuib.ttf',
                'C:/Windows/Fonts/arialbd.ttf',
                '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
                '/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf',
            ],
            default => [
                'C:/Windows/Fonts/segoeui.ttf',
                'C:/Windows/Fonts/arial.ttf',
                '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
                '/usr/share/fonts/truetype/liberation/LiberationSans-Regular.ttf',
            ],
        };

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function jpegBytes(GdImage $image, int $quality = 86): string
    {
        ob_start();
        imagejpeg($image, null, $quality);
        $bytes = (string) ob_get_clean();
        imagedestroy($image);

        return $bytes;
    }

    private function pngBytes(GdImage $image): string
    {
        ob_start();
        imagepng($image, null, 6);
        $bytes = (string) ob_get_clean();
        imagedestroy($image);

        return $bytes;
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function renderPdf(string $title, array $lines): string
    {
        $escapedTitle = $this->pdfEscape($title);
        $content = "q\n0.98 0.93 0.95 rg\n0 752 595 90 re f\nQ\n";
        $content .= "BT\n/F2 24 Tf\n0.42 0.19 0.27 rg\n56 782 Td\n({$escapedTitle}) Tj\nET\n";
        $content .= "BT\n/F1 10 Tf\n0.47 0.42 0.42 rg\n56 764 Td\n(dQueen Florist - Katalog Produk) Tj\nET\n";
        $content .= "BT\n/F2 13 Tf\n0.36 0.16 0.23 rg\n56 700 Td\n(Daftar Pilihan) Tj\nET\n";
        $content .= "BT\n/F1 11 Tf\n16 TL\n0.23 0.19 0.19 rg\n56 674 Td\n";

        foreach ($lines as $line) {
            $content .= $line === ''
                ? "T*\n"
                : '('. $this->pdfEscape($line) .") Tj\nT*\n";
        }

        $content .= "ET\n";
        $content .= "BT\n/F1 9 Tf\n0.48 0.44 0.44 rg\n56 60 Td\n(Hubungi dQueen Florist melalui WhatsApp untuk informasi harga terbaru.) Tj\nET\n";

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R /F2 6 0 R >> >> >>',
            '<< /Length '.strlen($content)." >>\nstream\n{$content}endstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>',
        ];

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];

        foreach ($objects as $index => $body) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n{$body}\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= 'trailer'."\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";

        return $pdf;
    }

    private function pdfEscape(string $text): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }
}
