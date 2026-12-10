<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NaikOmzetFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(string $email = 'admin@naikomzet.com'): User
    {
        return User::create([
            'name' => 'Pemilik Toko',
            'email' => $email,
            'password' => 'password',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    private function createKasir(string $email = 'kasir@naikomzet.com'): User
    {
        return User::create([
            'name' => 'Petugas Kasir',
            'email' => $email,
            'password' => 'password',
            'role' => 'kasir',
            'is_active' => true,
        ]);
    }

    private function createProduct(
        int $stock = 10,
        int $minStock = 5,
        bool $isActive = true,
        int $costPrice = 65000,
        int $sellingPrice = 75000
    ): Product {
        $category = Category::create([
            'name' => 'Sembako '.uniqid(),
            'slug' => 'sembako-'.uniqid(),
        ]);

        return Product::create([
            'category_id' => $category->id,
            'sku' => 'SKU-'.uniqid(),
            'name' => 'Beras Pandan Wangi 5kg',
            'unit' => 'karung',
            'cost_price' => $costPrice,
            'selling_price' => $sellingPrice,
            'stock' => $stock,
            'min_stock' => $minStock,
            'is_active' => $isActive,
        ]);
    }

    public function test_01_admin_login_succeeds(): void
    {
        $admin = $this->createAdmin();

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($admin);
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.login', 'user_id' => $admin->id]);
    }

    public function test_02_kasir_login_succeeds(): void
    {
        $kasir = $this->createKasir();

        $this->post('/login', [
            'email' => $kasir->email,
            'password' => 'password',
        ])->assertRedirect(route('pos.index'));

        $this->assertAuthenticatedAs($kasir);
    }

    public function test_03_wrong_password_is_rejected(): void
    {
        $admin = $this->createAdmin();

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_04_and_05_kasir_cannot_access_admin_dashboard_or_manage_products(): void
    {
        $kasir = $this->createKasir();

        $this->actingAs($kasir)->get('/dashboard')->assertStatus(403);
        $this->actingAs($kasir)->get('/products')->assertStatus(403);
        $this->actingAs($kasir)->post('/products', [])->assertStatus(403);
        $this->actingAs($kasir)->get('/categories')->assertStatus(403);
        $this->actingAs($kasir)->get('/stocks')->assertStatus(403);
        $this->actingAs($kasir)->get('/suppliers')->assertStatus(403);
        $this->actingAs($kasir)->get('/purchases')->assertStatus(403);
        $this->actingAs($kasir)->get('/reports')->assertStatus(403);
        $this->actingAs($kasir)->get('/users')->assertStatus(403);
        $this->actingAs($kasir)->get('/activity-logs')->assertStatus(403);
        $this->actingAs($kasir)->get('/pos')->assertStatus(200);
    }

    public function test_06_07_08_admin_product_validation_unique_sku_and_non_negative_price(): void
    {
        $admin = $this->createAdmin();
        $category = Category::create(['name' => 'Bumbu Dapur', 'slug' => 'bumbu-dapur']);

        $this->actingAs($admin)->post('/products', [
            'category_id' => $category->id,
            'sku' => 'BMB-100',
            'name' => 'Garam Cap Kapal',
            'unit' => 'bks',
            'cost_price' => 2500,
            'selling_price' => 3500,
            'stock' => 20,
            'min_stock' => 5,
        ])->assertRedirect(route('products.index'));

        $this->assertDatabaseHas('products', ['sku' => 'BMB-100']);

        // Duplicate SKU rejected
        $this->actingAs($admin)->post('/products', [
            'category_id' => $category->id,
            'sku' => 'BMB-100',
            'name' => 'Garam Duplikat',
            'unit' => 'bks',
            'cost_price' => 2500,
            'selling_price' => 3500,
            'stock' => 10,
            'min_stock' => 2,
        ])->assertSessionHasErrors('sku');

        // Negative price rejected
        $this->actingAs($admin)->post('/products', [
            'category_id' => $category->id,
            'sku' => 'BMB-101',
            'name' => 'Garam Negatif',
            'unit' => 'bks',
            'cost_price' => -100,
            'selling_price' => -500,
            'stock' => 10,
            'min_stock' => 2,
        ])->assertSessionHasErrors(['cost_price', 'selling_price']);
    }

    public function test_09_and_10_inactive_product_cannot_be_purchased_and_active_can(): void
    {
        $kasir = $this->createKasir();
        $inactive = $this->createProduct(stock: 10, isActive: false);
        $active = $this->createProduct(stock: 10, isActive: true);

        $this->actingAs($kasir)->post('/pos', [
            'payment_method' => 'tunai',
            'paid_amount' => 100000,
            'items' => [['product_id' => $inactive->id, 'quantity' => 1]],
        ])->assertSessionHasErrors('items');

        $this->actingAs($kasir)->post('/pos', [
            'payment_method' => 'tunai',
            'paid_amount' => 100000,
            'items' => [['product_id' => $active->id, 'quantity' => 1]],
        ])->assertRedirect(route('pos.index'));

        $this->assertEquals(9, $active->fresh()->stock);
    }

    public function test_11_12_15_stock_insufficient_and_duplicate_cart_items_aggregated(): void
    {
        $kasir = $this->createKasir();
        $product = $this->createProduct(stock: 10);

        // Single line exceeding stock
        $this->actingAs($kasir)->post('/pos', [
            'payment_method' => 'tunai',
            'paid_amount' => 1000000,
            'items' => [['product_id' => $product->id, 'quantity' => 11]],
        ])->assertSessionHasErrors('items');

        // Duplicate product lines totaling 14 > 10
        $this->actingAs($kasir)->post('/pos', [
            'payment_method' => 'tunai',
            'paid_amount' => 2000000,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 7],
                ['product_id' => $product->id, 'quantity' => 7],
            ],
        ])->assertSessionHasErrors('items');

        $this->assertEquals(10, $product->fresh()->stock);
        $this->assertEquals(0, Transaction::count());
    }

    public function test_13_14_16_17_18_19_transaction_details_change_unique_invoice_and_stock_movement(): void
    {
        $kasir = $this->createKasir();
        $product = $this->createProduct(stock: 10, costPrice: 60000, sellingPrice: 75000);

        // Insufficient payment rejected
        $this->actingAs($kasir)->post('/pos', [
            'payment_method' => 'tunai',
            'paid_amount' => 100000,
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertSessionHasErrors('paid_amount');
        $this->assertEquals(10, $product->fresh()->stock);

        // First valid transaction
        $this->actingAs($kasir)->post('/pos', [
            'customer_name' => 'Ibu Siti',
            'payment_method' => 'tunai',
            'paid_amount' => 200000,
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertRedirect(route('pos.index'));

        // Second valid transaction -> invoice must be unique
        $this->actingAs($kasir)->post('/pos', [
            'payment_method' => 'tunai',
            'paid_amount' => 75000,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertRedirect(route('pos.index'));

        $this->assertEquals(7, $product->fresh()->stock);
        $this->assertEquals(2, Transaction::count());

        $firstTx = Transaction::first();
        $this->assertEquals(150000, $firstTx->total_amount);
        $this->assertEquals(200000, $firstTx->paid_amount);
        $this->assertEquals(50000, $firstTx->change_amount);

        $this->assertDatabaseHas('transaction_items', [
            'transaction_id' => $firstTx->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 75000,
            'cost_price' => 60000,
            'subtotal' => 150000,
        ]);

        $this->assertEquals(2, StockMovement::where('product_id', $product->id)->where('type', 'sale')->count());
    }

    public function test_20_supplier_and_purchase_management_updates_stock_and_movements(): void
    {
        $admin = $this->createAdmin();
        $product = $this->createProduct(stock: 5, costPrice: 50000, sellingPrice: 65000);

        $this->actingAs($admin)->post('/suppliers', [
            'name' => 'CV Sumber Makmur',
            'phone' => '08123456789',
            'address' => 'Bandar Lampung',
            'email' => 'cs@sumbermakmur.id',
        ])->assertRedirect(route('suppliers.index'));

        $supplier = Supplier::firstOrFail();

        $this->actingAs($admin)->post('/purchases', [
            'supplier_id' => $supplier->id,
            'purchase_date' => now()->toDateString(),
            'confirm_now' => true,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 15, 'cost_price' => 52000],
            ],
        ])->assertRedirect(route('purchases.index'));

        $this->assertEquals(20, $product->fresh()->stock);
        $this->assertEquals(52000, $product->fresh()->cost_price);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'purchase',
            'quantity' => 15,
            'stock_before' => 5,
            'stock_after' => 20,
        ]);
        $this->assertEquals(1, Purchase::count());
    }

    public function test_21_22_23_reports_profit_uses_cost_snapshot_and_exports_work(): void
    {
        $admin = $this->createAdmin();
        $product = $this->createProduct(stock: 10, costPrice: 50000, sellingPrice: 80000);

        $this->actingAs($admin)->post('/pos', [
            'payment_method' => 'tunai',
            'paid_amount' => 160000,
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ]);

        // Change current product cost_price AFTER sale; report must still use snapshot 50000!
        $product->update(['cost_price' => 70000]);

        $response = $this->actingAs($admin)->get('/reports?start_date='.now()->toDateString().'&end_date='.now()->toDateString());
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->where('summary.total_revenue', 160000)
            ->where('summary.total_cost', 100000)
            ->where('summary.gross_profit', 60000)
        );

        $this->actingAs($admin)
            ->get('/reports/export/pdf?start_date='.now()->toDateString().'&end_date='.now()->toDateString())
            ->assertStatus(200);

        $this->actingAs($admin)
            ->get('/reports/export/excel?start_date='.now()->toDateString().'&end_date='.now()->toDateString())
            ->assertStatus(200);
    }

    public function test_24_unauthorized_user_cannot_view_other_transaction_detail(): void
    {
        $admin = $this->createAdmin();
        $kasir = $this->createKasir();
        $product = $this->createProduct(stock: 10);

        $this->actingAs($admin)->post('/pos', [
            'payment_method' => 'tunai',
            'paid_amount' => 100000,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ]);

        $tx = Transaction::firstOrFail();

        $this->actingAs($kasir)->get(route('transactions.show', $tx))->assertStatus(403);
        $this->actingAs($admin)->get(route('transactions.show', $tx))->assertStatus(200);
    }

    public function test_25_product_photo_upload_validation_and_storage(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();
        $category = Category::create(['name' => 'Minuman', 'slug' => 'minuman']);

        // Reject non-image file
        $this->actingAs($admin)->post('/products', [
            'category_id' => $category->id,
            'sku' => 'MNM-01',
            'name' => 'Teh Botol',
            'unit' => 'btl',
            'cost_price' => 3000,
            'selling_price' => 5000,
            'stock' => 10,
            'min_stock' => 2,
            'image_file' => UploadedFile::fake()->create('malware.php', 10, 'application/x-php'),
        ])->assertSessionHasErrors('image_file');

        // Accept valid image
        $this->actingAs($admin)->post('/products', [
            'category_id' => $category->id,
            'sku' => 'MNM-02',
            'name' => 'Teh Kotak',
            'unit' => 'kotak',
            'cost_price' => 3000,
            'selling_price' => 5000,
            'stock' => 10,
            'min_stock' => 2,
            'image_file' => UploadedFile::fake()->image('teh.jpg', 300, 300),
        ])->assertRedirect(route('products.index'));

        $product = Product::where('sku', 'MNM-02')->firstOrFail();
        $this->assertNotNull($product->image);
        $this->assertStringContainsString('/storage/products/', $product->image);
    }

    public function test_user_management_prevents_disabling_last_admin_and_blocks_inactive_login(): void
    {
        $admin = $this->createAdmin();

        // Cannot deactivate last admin
        $this->actingAs($admin)->post(route('users.toggle-active', $admin))
            ->assertSessionHas('error');

        // Create kasir and deactivate
        $this->actingAs($admin)->post('/users', [
            'name' => 'Kasir Baru',
            'email' => 'kasir2@naikomzet.com',
            'password' => 'password123',
            'role' => 'kasir',
        ])->assertRedirect(route('users.index'));

        $kasir = User::where('email', 'kasir2@naikomzet.com')->firstOrFail();
        $this->actingAs($admin)->post(route('users.toggle-active', $kasir));
        $this->assertFalse($kasir->fresh()->is_active);

        // Inactive user cannot login
        $this->post('/logout');
        $this->post('/login', [
            'email' => 'kasir2@naikomzet.com',
            'password' => 'password123',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
