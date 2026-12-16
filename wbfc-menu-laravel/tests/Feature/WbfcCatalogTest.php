<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CoffeeOrigin;
use App\Models\Menu;
use App\Models\Order;
use App\Models\StoreSetting;
use App\Models\User;
use Database\Seeders\WbfcCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WbfcCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(WbfcCatalogSeeder::class);
    }

    public function test_seeder_is_idempotent_and_populates_six_papua_origins_and_categories(): void
    {
        $initialMenuCount = Menu::count();
        $initialCategoryCount = Category::count();
        $initialOriginCount = CoffeeOrigin::count();
        $initialUserCount = User::count();

        $this->seed(WbfcCatalogSeeder::class);

        $this->assertSame(4, $initialCategoryCount);
        $this->assertSame(6, $initialOriginCount);
        $this->assertSame($initialMenuCount, Menu::count());
        $this->assertSame($initialCategoryCount, Category::count());
        $this->assertSame($initialOriginCount, CoffeeOrigin::count());
        $this->assertSame($initialUserCount, User::count());

        $expectedOrigins = ['Tolikara', 'Oksibil', 'Okbab', 'Megapura', 'Tangma', 'Okhika'];
        foreach ($expectedOrigins as $originName) {
            $this->assertDatabaseHas('coffee_origins', ['name' => $originName]);
            $this->assertDatabaseHas('menus', [
                'name' => $originName . ' V60',
                'price' => 35000,
            ]);
        }
    }

    public function test_public_catalog_has_welcome_hero_google_maps_and_no_admin_links(): void
    {
        $response = $this->get('/?table=07');
        $response->assertOk();
        $response->assertSee('Waanal Brothers Food & Coffee');
        $response->assertSee('Meja #07');
        $response->assertSee('Lihat Menu');
        $response->assertSee('Menu Bestseller');
        $response->assertSee('Harga menu belum termasuk PPN');
        $response->assertSee('Buka di Google Maps');
        $response->assertSee('Tolikara V60');

        // Pastikan tidak ada link/tombol menuju panel admin di halaman publik
        $response->assertDontSee('/admin/login');
        $response->assertDontSee('/admin/dashboard');
        $response->assertDontSee('Masuk Pengelola (Admin WBFC)');

        // Pastikan kartu Bestseller bersih (tanpa harga/tombol pesan) dan punya kontrol slider
        $response->assertSee('bestseller-carousel');
        $response->assertDontSee('Mulai dari');
        $response->assertDontSee('+ Pesan');

        // Route shortcut QR meja (/meja/{table})
        $this->get('/meja/12')->assertRedirect('/?table=12');

        // Pencarian & filter pada grid menu
        $this->get('/?q=Wanagon')->assertOk()->assertSee('Wanagon')->assertDontSee('Nasi Ayam Rica');
        $this->get('/?category=snacks')->assertOk()->assertSee('Gisei Pu Banana')->assertDontSee('Nasi Ayam Rica');
        $this->get('/?origin=okbab')->assertOk()->assertSee('Okbab V60')->assertDontSee('Tolikara V60');
        $this->get('/?tasting_note=Black+Currant')->assertOk()->assertSee('Tangma V60')->assertDontSee('Oksibil V60');
    }

    public function test_menu_detail_displays_papua_education_panel_for_v60(): void
    {
        $response = $this->get('/menu/okhika-v60?table=05');
        $response->assertOk();
        $response->assertSee('Okhika V60');
        $response->assertSee('Edukasi Kopi Single Origin Papua');
        $response->assertSee('Distrik Okhika, Kabupaten Pegunungan Bintang');
        $response->assertSee('Brown Sugar &amp; Dark Chocolate', false);
        $response->assertSee('1.950 – 2.150 mdpl');
        $response->assertSee('Natural Double Fermentation');
        $response->assertSee('Meja #05');
        $response->assertDontSee('/admin/login');
    }

    public function test_admin_routes_require_authentication_and_login_works(): void
    {
        $this->get('/admin/menus/create')->assertRedirect('/admin/login');
        $this->get('/admin/dashboard')->assertRedirect('/admin/login');

        $admin = User::where('email', 'admin@wbfcbandung.id')->firstOrFail();
        $this->assertTrue(Hash::check('wbfcadmin123', $admin->password));
        $this->assertNotEquals('wbfcadmin123', $admin->password);

        $this->post('/admin/login', [
            'email' => 'admin@wbfcbandung.id',
            'password' => 'salah-password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/admin/login', [
            'email' => 'admin@wbfcbandung.id',
            'password' => 'wbfcadmin123',
        ])->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($admin);

        // Dashboard menampilkan ringkasan dan tidak lagi menaruh QR generator di bawah daftar menu
        $dash = $this->get('/admin/dashboard');
        $dash->assertOk();
        $dash->assertSee('Dashboard Pengelola Menu WBFC');
        $dash->assertDontSee('Generator Tautan QR Code Meja Pelanggan');

        // Halaman Pesanan Kasir menampilkan pengaturan PPN dan Generator QR 13 Meja
        $ordersPage = $this->get('/admin/orders');
        $ordersPage->assertOk();
        $ordersPage->assertSee('Pengaturan PPN Kasir');
        $ordersPage->assertSee('Meja 01');
        $ordersPage->assertSee('Meja 13');

        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_admin_can_crud_menu_with_image_upload_and_toggle_stock_reflected_publicly(): void
    {
        Storage::fake('public');
        $admin = User::where('email', 'admin@wbfcbandung.id')->firstOrFail();
        $category = Category::where('slug', 'kopi-manual-brew-v60')->firstOrFail();
        $origin = CoffeeOrigin::where('slug', 'tolikara')->firstOrFail();

        $this->actingAs($admin);

        $fakePhoto = UploadedFile::fake()->create('papua-special.jpg', 120, 'image/jpeg');
        $this->post('/admin/menus', [
            'name' => 'Tolikara Reserve V60',
            'category_id' => $category->id,
            'coffee_origin_id' => $origin->id,
            'sub_group' => 'Single Origin Papua',
            'badge' => 'Limited',
            'price' => 42000,
            'price_hot' => 42000,
            'price_iced' => 42000,
            'serving_options_text' => 'Hot, Iced (Japanese)',
            'description' => 'Edisi terbatas Arabika Tolikara Papua.',
            'composition' => 'Single Origin Arabika Tolikara V60.',
            'story' => 'Panen terbatas musim dingin pegunungan.',
            'tasting_notes' => 'Caramel, Floral',
            'serving_recommendation' => 'Nikmati hangat tanpa gula.',
            'image' => $fakePhoto,
            'is_available' => '1',
            'is_recommended' => '1',
        ])->assertRedirect('/admin/dashboard');

        $menu = Menu::where('slug', 'tolikara-reserve-v60')->firstOrFail();
        $this->assertNotNull($menu->image_path);
        Storage::disk('public')->assertExists($menu->image_path);

        $this->put("/admin/menus/{$menu->slug}", [
            'name' => 'Tolikara Reserve V60',
            'category_id' => $category->id,
            'coffee_origin_id' => $origin->id,
            'price' => 45000,
            'description' => 'Deskripsi diperbarui untuk edisi terbatas.',
            'is_available' => '1',
        ])->assertRedirect('/admin/dashboard');

        $this->assertDatabaseHas('menus', [
            'id' => $menu->id,
            'price' => 45000,
            'is_available' => true,
        ]);

        $this->patch("/admin/menus/{$menu->slug}/toggle-availability")->assertRedirect();
        $menu->refresh();
        $this->assertFalse($menu->is_available);

        $this->get('/?q=Tolikara+Reserve')
            ->assertOk()
            ->assertSee('Tolikara Reserve V60')
            ->assertSee('Habis');

        $this->delete("/admin/menus/{$menu->slug}")->assertRedirect('/admin/dashboard');
        $this->assertDatabaseMissing('menus', ['id' => $menu->id]);
    }

    public function test_admin_can_manage_categories_coffee_origins_and_all_menu_narratives(): void
    {
        $admin = User::where('email', 'admin@wbfcbandung.id')->firstOrFail();
        $this->actingAs($admin);

        // Tambah & hapus kategori
        $this->post('/admin/categories', [
            'name' => 'Merchandise Kopi',
            'description' => 'Biji kopi sangrai kemasan 200gr.',
            'sort_order' => 5,
        ])->assertRedirect('/admin/categories');

        $cat = Category::where('slug', 'merchandise-kopi')->firstOrFail();
        $this->delete("/admin/categories/{$cat->id}")->assertRedirect('/admin/categories');
        $this->assertDatabaseMissing('categories', ['id' => $cat->id]);

        // Tambah & hapus origin Papua
        $this->post('/admin/origins', [
            'name' => 'Tiom',
            'region' => 'Kabupaten Lanny Jaya, Papua Pegunungan',
            'tasting_notes' => 'Floral, Citrus',
            'altitude' => '2.000 – 2.250 mdpl',
            'process' => 'Full Washed',
            'story' => 'Kopi arabika dataran tinggi Tiom dengan aroma floral segar.',
        ])->assertRedirect('/admin/origins?tab=origins');

        $origin = CoffeeOrigin::where('slug', 'tiom')->firstOrFail();
        $this->delete("/admin/origins/{$origin->id}")->assertRedirect('/admin/origins?tab=origins');
        $this->assertDatabaseMissing('coffee_origins', ['id' => $origin->id]);

        // Edit narasi/cerita untuk menu non-V60 (kategori Makanan: Nasgor Terasi)
        $nasgor = Menu::where('slug', 'nasgor-terasi')->firstOrFail();
        $this->put("/admin/menus/{$nasgor->slug}/narrative", [
            'description' => 'Nasi goreng terasi andalan dapur WBFC Bandung.',
            'composition' => 'Nasi pulen, terasi sangrai pilihan, 2 telur, kerupuk.',
            'story' => 'Resep turun-temurun keluarga Waanal yang diolah dengan api besar.',
            'tasting_notes' => 'Gurih, Smoky, Aromatik Terasi',
            'serving_recommendation' => 'Cocok dipadukan dengan Es Lemon Tea atau V60 Tangma Japanese.',
        ])->assertRedirect();

        // Pastikan langsung tampil di detail publik menu tersebut
        $this->get('/menu/nasgor-terasi')
            ->assertOk()
            ->assertSee('Cerita &amp; Karakter Menu', false)
            ->assertSee('Resep turun-temurun keluarga Waanal')
            ->assertSee('Gurih, Smoky, Aromatik Terasi')
            ->assertSee('Cocok dipadukan dengan Es Lemon Tea');
    }

    public function test_ppn_setting_and_customer_self_order_flow_calculate_subtotal_ppn_and_grand_total(): void
    {
        $admin = User::where('email', 'admin@wbfcbandung.id')->firstOrFail();
        $tolikara = Menu::where('slug', 'tolikara-v60')->firstOrFail(); // 35.000
        $nasgor = Menu::where('slug', 'nasgor-terasi')->firstOrFail();   // 27.000 -> subtotal 62.000

        // Admin ubah PPN menjadi 10% aktif
        $this->actingAs($admin)
            ->patch('/admin/settings/ppn', [
                'ppn_enabled' => '1',
                'ppn_rate' => '10',
            ])
            ->assertRedirect();

        $ppn = StoreSetting::ppnConfig();
        $this->assertTrue($ppn['enabled']);
        $this->assertSame(10.0, $ppn['rate']);

        // Keluar agar mensimulasikan pelanggan publik
        $this->post('/admin/logout');

        // 1. Halaman Name Order (redesigned)
        $this->get('/order/customer?table=07')
            ->assertOk()
            ->assertSee('Name Order')
            ->assertSee('New Customer')
            ->assertSee('Loyal Customer')
            ->assertSee('Meja #07')
            ->assertSee('Apply Customer');

        // 2. Simpan nama pelanggan
        $this->post('/order/customer', [
            'customer_type' => 'loyal',
            'name' => 'Rara',
            'phone' => '81234567890',
            'email' => 'rara@example.com',
            'table' => '07',
        ])->assertRedirect('/?table=07');

        // 3. Tambah 2 menu ke keranjang
        $this->post('/order/cart/add', [
            'menu_id' => $tolikara->id,
            'serving_option' => 'Iced (Japanese)',
            'quantity' => 1,
            'table' => '07',
        ])->assertRedirect();

        $this->post('/order/cart/add', [
            'menu_id' => $nasgor->id,
            'quantity' => 1,
            'table' => '07',
        ])->assertRedirect();

        // 4. Cek halaman My Cart memuat Subtotal, PPN (10%), dan Grand Total
        $this->get('/order/cart')
            ->assertOk()
            ->assertSee('My Cart')
            ->assertSee('PPN (10%)')
            ->assertSee('Rp6.200')
            ->assertSee('Rp68.200')
            ->assertSee('Harga menu belum termasuk PPN')
            ->assertSee('Pay at Cashier');

        // 5. Checkout (Pay at Cashier)
        $checkoutRes = $this->post('/order/checkout');
        $order = Order::firstOrFail();
        $checkoutRes->assertRedirect("/order/{$order->order_code}");

        $this->assertSame('Rara', $order->customer_name);
        $this->assertSame('07', $order->table_number);
        $this->assertSame(62000, $order->subtotal);
        $this->assertSame(10.0, $order->tax_rate);
        $this->assertSame(6200, $order->tax);
        $this->assertSame(68200, $order->total);

        // 6. Halaman Order Code menampilkan rincian PPN & Grand Total
        $this->get("/order/{$order->order_code}")
            ->assertOk()
            ->assertSee($order->order_code)
            ->assertSee('PPN (10%)')
            ->assertSee('Rp68.200')
            ->assertSee('Order Submitted')
            ->assertSee('Meja 07')
            ->assertSee('Rara');
    }

    public function test_checkout_without_name_order_auto_redirects_to_name_order_then_back_to_cart(): void
    {
        $tolikara = Menu::where('slug', 'tolikara-v60')->firstOrFail();

        // Pelanggan langsung tambah menu ke keranjang tanpa mengisi Name Order dulu
        $this->post('/order/cart/add', [
            'menu_id' => $tolikara->id,
            'quantity' => 1,
            'table' => '03',
        ])->assertRedirect();

        // Saat klik Pay at Cashier -> otomatis diarahkan ke Name Order (?checkout=1&table=03)
        $this->post('/order/checkout', ['table' => '03'])
            ->assertRedirect('/order/customer?checkout=1&table=03');

        // Setelah isi Name Order -> langsung kembali ke ringkasan keranjang / pembayaran kasir
        $this->post('/order/customer', [
            'customer_type' => 'new',
            'name' => 'Budi',
            'table' => '03',
            'from_checkout' => '1',
        ])->assertRedirect('/order/cart?table=03');
    }

    public function test_cafe_gallery_renders_in_footer_and_admin_can_upload_and_delete_photos(): void
    {
        // Guest tidak boleh akses /admin/gallery
        $this->get('/admin/gallery')->assertRedirect('/admin/login');

        // Footer pelanggan menampilkan Galeri Suasana Kafe & Lightbox modal
        $this->get('/')
            ->assertOk()
            ->assertSee('Galeri Suasana Kafe')
            ->assertSee('cafe-gallery-lightbox');

        $admin = User::where('email', 'admin@wbfcbandung.id')->firstOrFail();
        $this->actingAs($admin);

        // Halaman admin galeri bisa diakses
        $this->get('/admin/gallery')
            ->assertOk()
            ->assertSee('Galeri Foto Suasana Kafe WBFC');

        $cafeDir = public_path('images/Cafe');
        $beforeFiles = array_map(fn (\SplFileInfo $f) => $f->getFilename(), \Illuminate\Support\Facades\File::files($cafeDir));

        // Upload foto kafe baru
        $fakeCafePhoto = UploadedFile::fake()->create('suasana-baru.jpg', 150, 'image/jpeg');
        $this->post('/admin/gallery', [
            'photos' => [$fakeCafePhoto],
        ])->assertRedirect('/admin/gallery');

        $afterFiles = array_map(fn (\SplFileInfo $f) => $f->getFilename(), \Illuminate\Support\Facades\File::files($cafeDir));
        $newFiles = array_values(array_diff($afterFiles, $beforeFiles));
        $this->assertCount(1, $newFiles);

        $uploadedName = $newFiles[0];

        // Foto baru langsung muncul di galeri halaman pelanggan
        $this->get('/')->assertOk()->assertSee($uploadedName);

        // Hapus foto yang baru diunggah agar direktori tetap bersih
        $this->delete("/admin/gallery/{$uploadedName}")->assertRedirect('/admin/gallery');
        $this->assertFalse(\Illuminate\Support\Facades\File::exists($cafeDir . DIRECTORY_SEPARATOR . $uploadedName));
    }
}
