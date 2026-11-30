<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CoffeeOrigin;
use App\Models\Menu;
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

        // Jalankan ulang seeder untuk membuktikan sifat idempoten (firstOrCreate)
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

    public function test_public_catalog_loads_without_login_and_supports_filters_and_qr_table(): void
    {
        $response = $this->get('/?table=07');
        $response->assertOk();
        $response->assertSee('Waanal Brothers Food & Coffee');
        $response->assertSee('Meja #07');
        $response->assertSee('Tolikara V60');

        // Route shortcut QR meja (/meja/{table})
        $this->get('/meja/12')->assertRedirect('/?table=12');

        // Pencarian kata kunci
        $searchRes = $this->get('/?q=Wanagon');
        $searchRes->assertOk();
        $searchRes->assertSee('Wanagon');
        $searchRes->assertDontSee('Nasgor Terasi');

        // Filter kategori
        $catRes = $this->get('/?category=snacks');
        $catRes->assertOk();
        $catRes->assertSee('Gisei Pu Banana');
        $catRes->assertDontSee('Tolikara V60');

        // Filter asal biji kopi Papua
        $originRes = $this->get('/?origin=okbab');
        $originRes->assertOk();
        $originRes->assertSee('Okbab V60');
        $originRes->assertDontSee('Tolikara V60');

        // Filter tasting notes
        $noteRes = $this->get('/?tasting_note=Black+Currant');
        $noteRes->assertOk();
        $noteRes->assertSee('Tangma V60');
        $noteRes->assertDontSee('Oksibil V60');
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
    }

    public function test_admin_routes_require_authentication_and_login_works(): void
    {
        // Guest diarahkan ke /admin/login (dan URL intended tersimpan)
        $this->get('/admin/menus/create')->assertRedirect('/admin/login');
        $this->get('/admin/dashboard')->assertRedirect('/admin/login');

        // Password ter-hash dengan bcrypt
        $admin = User::where('email', 'admin@wbfcbandung.id')->firstOrFail();
        $this->assertTrue(Hash::check('wbfcadmin123', $admin->password));
        $this->assertNotEquals('wbfcadmin123', $admin->password);

        // Login gagal
        $this->post('/admin/login', [
            'email' => 'admin@wbfcbandung.id',
            'password' => 'salah-password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Login berhasil
        $this->post('/admin/login', [
            'email' => 'admin@wbfcbandung.id',
            'password' => 'wbfcadmin123',
        ])->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($admin);

        // Dashboard menampilkan ringkasan
        $dash = $this->get('/admin/dashboard');
        $dash->assertOk();
        $dash->assertSee('Dashboard Pengelola Menu WBFC');

        // Logout berhasil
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

        // 1. CREATE menu dengan unggah foto (fake file JPEG valid tanpa butuh GD)
        $fakePhoto = UploadedFile::fake()->create('papua-special.jpg', 120, 'image/jpeg');
        $createRes = $this->post('/admin/menus', [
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
            'image' => $fakePhoto,
            'is_available' => '1',
            'is_recommended' => '1',
        ]);
        $createRes->assertRedirect('/admin/dashboard');

        $menu = Menu::where('slug', 'tolikara-reserve-v60')->firstOrFail();
        $this->assertNotNull($menu->image_path);
        Storage::disk('public')->assertExists($menu->image_path);

        // 2. UPDATE menu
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

        // 3. TOGGLE STOK (Tersedia -> Habis) dan verifikasi di katalog publik
        $this->patch("/admin/menus/{$menu->slug}/toggle-availability")->assertRedirect();
        $menu->refresh();
        $this->assertFalse($menu->is_available);

        $publicRes = $this->get('/?q=Tolikara+Reserve');
        $publicRes->assertOk();
        $publicRes->assertSee('Tolikara Reserve V60');
        $publicRes->assertSee('Habis');

        // 4. DELETE menu
        $this->delete("/admin/menus/{$menu->slug}")->assertRedirect('/admin/dashboard');
        $this->assertDatabaseMissing('menus', ['id' => $menu->id]);
    }

    public function test_admin_can_manage_categories_and_coffee_origins(): void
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
        ])->assertRedirect('/admin/origins');

        $origin = CoffeeOrigin::where('slug', 'tiom')->firstOrFail();
        $this->delete("/admin/origins/{$origin->id}")->assertRedirect('/admin/origins');
        $this->assertDatabaseMissing('coffee_origins', ['id' => $origin->id]);
    }

    public function test_customer_self_order_flow_name_order_cart_checkout_and_qr_receipt(): void
    {
        $tolikara = Menu::where('slug', 'tolikara-v60')->firstOrFail();
        $nasgor = Menu::where('slug', 'nasgor-terasi')->firstOrFail();

        // 1. Halaman Name Order
        $this->get('/order/customer?table=43')
            ->assertOk()
            ->assertSee('Name Order')
            ->assertSee('New Customer')
            ->assertSee('Apply Customer');

        // 2. Simpan nama pelanggan
        $this->post('/order/customer', [
            'customer_type' => 'new',
            'name' => 'Rara',
            'phone' => '81234567890',
            'email' => 'rara@example.com',
            'table' => '43',
        ])->assertRedirect('/?table=43');

        // 3. Tambah 2 menu ke keranjang
        $this->post('/order/cart/add', [
            'menu_id' => $tolikara->id,
            'serving_option' => 'Iced (Japanese)',
            'quantity' => 1,
            'table' => '43',
        ])->assertRedirect();

        $this->post('/order/cart/add', [
            'menu_id' => $nasgor->id,
            'quantity' => 1,
            'table' => '43',
        ])->assertRedirect();

        // 4. Cek halaman My Cart
        $this->get('/order/cart')
            ->assertOk()
            ->assertSee('My Cart')
            ->assertSee('Tolikara V60')
            ->assertSee('Nasgor Terasi')
            ->assertSee('Pay at Cashier');

        // 5. Checkout (Pay at Cashier) -> menghasilkan Order Code & QR Receipt
        $checkoutRes = $this->post('/order/checkout');
        $order = \App\Models\Order::firstOrFail();
        $checkoutRes->assertRedirect("/order/{$order->order_code}");

        $this->assertSame('Rara', $order->customer_name);
        $this->assertSame('43', $order->table_number);
        $this->assertSame(62000, $order->total);

        // 6. Halaman Order Code & Modal Checkout Complete
        $this->get("/order/{$order->order_code}")
            ->assertOk()
            ->assertSee($order->order_code)
            ->assertSee('Please show this order code to the cashier for payment.')
            ->assertSee('Order Submitted')
            ->assertSee('Meja 43')
            ->assertSee('Rara');
    }
}
