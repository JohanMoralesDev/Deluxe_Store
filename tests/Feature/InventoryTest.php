<?php

namespace Tests\Feature;

use App\Http\Middleware\AdminMiddleware;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_sync_creates_only_missing_inventory_and_is_idempotent(): void
    {
        $category = Category::create(['nombre' => 'Inventario', 'esta_activa' => true]);
        $existingProduct = $this->createProduct($category, 'SKU-EXISTING');
        $missingProduct = $this->createProduct($category, 'SKU-MISSING');
        Inventory::create([
            'id_producto' => $existingProduct->getKey(),
            'cantidad' => 17,
            'stock_minimo' => 3,
        ]);
        $service = app(InventoryService::class);

        $this->assertSame(1, $service->syncMissingInventories(dryRun: true));
        $this->assertDatabaseCount('inventarios', 1);
        $this->assertSame(1, $service->syncMissingInventories());

        $this->assertDatabaseHas('inventarios', [
            'id_producto' => $existingProduct->getKey(),
            'cantidad' => 17,
            'stock_minimo' => 3,
        ]);
        $this->assertDatabaseHas('inventarios', [
            'id_producto' => $missingProduct->getKey(),
            'cantidad' => 0,
            'stock_minimo' => 5,
        ]);
        $this->assertSame(0, $service->syncMissingInventories());
        $this->assertDatabaseCount('inventarios', 2);
    }

    public function test_missing_inventory_is_not_created_silently_by_stock_operations(): void
    {
        $category = Category::create(['nombre' => 'Sin fila', 'esta_activa' => true]);
        $product = $this->createProduct($category, 'SKU-NO-INVENTORY');
        $service = app(InventoryService::class);

        try {
            $service->registerExit($product->getKey(), 1);
            $this->fail('An exit without an inventory row must fail.');
        } catch (RuntimeException $exception) {
            $this->assertSame('No existe inventario para este producto.', $exception->getMessage());
        }

        $this->assertDatabaseCount('inventarios', 0);
        $this->assertDatabaseCount('movimientos_inventario', 0);
    }

    public function test_entries_exits_and_adjustments_keep_stock_and_movement_history_consistent(): void
    {
        $category = Category::create(['nombre' => 'Movimientos', 'esta_activa' => true]);
        $product = $this->createProduct($category, 'SKU-MOVEMENTS');
        Inventory::create([
            'id_producto' => $product->getKey(),
            'cantidad' => 5,
            'stock_minimo' => 1,
        ]);
        $service = app(InventoryService::class);

        $service->registerEntry($product->getKey(), 4);
        $service->registerExit($product->getKey(), 2);
        $service->adjustStock($product->getKey(), 3);

        $this->assertSame(3, $service->getStock($product->getKey()));
        $this->assertTrue($service->hasStock($product->getKey(), 3));
        $this->assertFalse($service->hasStock($product->getKey(), 0));
        $this->assertDatabaseHas('movimientos_inventario', [
            'id_producto' => $product->getKey(),
            'tipo_movimiento' => 'ENTRADA',
            'stock_anterior' => 5,
            'stock_nuevo' => 9,
        ]);
        $this->assertDatabaseHas('movimientos_inventario', [
            'id_producto' => $product->getKey(),
            'tipo_movimiento' => 'SALIDA',
            'stock_anterior' => 9,
            'stock_nuevo' => 7,
        ]);
        $this->assertDatabaseHas('movimientos_inventario', [
            'id_producto' => $product->getKey(),
            'tipo_movimiento' => 'AJUSTE',
            'stock_anterior' => 7,
            'stock_nuevo' => 3,
        ]);

        try {
            $service->registerExit($product->getKey(), 4);
            $this->fail('An exit greater than available stock must fail.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Existencias insuficientes para realizar la salida.', $exception->getMessage());
        }

        $this->assertSame(3, $service->getStock($product->getKey()));
        $this->assertSame(3, InventoryMovement::count());
    }

    public function test_admin_product_creation_creates_its_inventory_in_the_same_request(): void
    {
        $this->withoutVite();
        $this->withoutMiddleware(AdminMiddleware::class);
        $user = User::create([
            'nombre' => 'Administrador',
            'correo' => 'admin-inventory@example.com',
            'contrasena' => 'password',
            'esta_activo' => true,
        ]);
        $category = Category::create(['nombre' => 'Alta productos', 'esta_activa' => true]);

        $this->actingAsCustomer($user)
            ->post(route('admin.products.store'), [
                'id_categoria' => $category->getKey(),
                'nombre' => 'Producto nuevo de prueba',
                'codigo_sku' => 'SKU-NEW-INVENTORY',
                'precio' => 65000,
                'cantidad_inicial' => 0,
                'publico' => 'unisex',
                'esta_activo' => 1,
            ])
            ->assertRedirect(route('admin.products.index'));

        $product = Product::where('codigo_sku', 'SKU-NEW-INVENTORY')->firstOrFail();
        $this->assertDatabaseHas('inventarios', [
            'id_producto' => $product->getKey(),
            'cantidad' => 0,
            'stock_minimo' => 5,
        ]);
    }

    public function test_admin_can_register_movement_and_view_stock_states(): void
    {
        $this->withoutVite();
        $this->withoutMiddleware(AdminMiddleware::class);
        $user = User::create([
            'nombre' => 'Administrador de stock',
            'correo' => 'admin-stock@example.com',
            'contrasena' => 'password',
            'esta_activo' => true,
        ]);
        $category = Category::create(['nombre' => 'Panel inventario', 'esta_activa' => true]);
        $lowStockProduct = $this->createProduct($category, 'SKU-LOW');
        $outOfStockProduct = $this->createProduct($category, 'SKU-OUT');
        Inventory::create([
            'id_producto' => $lowStockProduct->getKey(),
            'cantidad' => 2,
            'stock_minimo' => 3,
        ]);
        Inventory::create([
            'id_producto' => $outOfStockProduct->getKey(),
            'cantidad' => 0,
            'stock_minimo' => 3,
        ]);

        $this->actingAsCustomer($user)
            ->get(route('admin.inventory.index'))
            ->assertOk()
            ->assertSee('Stock bajo')
            ->assertSee('Agotado');

        $this->post(route('admin.inventory.movements.store', $lowStockProduct), [
            'tipo' => 'ENTRADA',
            'cantidad' => 3,
            'descripcion' => 'Reposición de prueba',
        ])->assertRedirect();

        $this->assertDatabaseHas('inventarios', [
            'id_producto' => $lowStockProduct->getKey(),
            'cantidad' => 5,
        ]);
        $this->assertDatabaseHas('movimientos_inventario', [
            'id_producto' => $lowStockProduct->getKey(),
            'id_usuario' => $user->getKey(),
            'tipo_movimiento' => 'ENTRADA',
            'stock_anterior' => 2,
            'stock_nuevo' => 5,
        ]);
    }

    public function test_inventory_sync_artisan_command_supports_dry_run(): void
    {
        $category = Category::create(['nombre' => 'Comando', 'esta_activa' => true]);
        $this->createProduct($category, 'SKU-COMMAND');

        $this->artisan('inventory:sync-missing --dry-run')
            ->expectsOutput('1 producto(s) no tienen registro de inventario.')
            ->assertExitCode(0);

        $this->assertDatabaseCount('inventarios', 0);
    }

    private function createProduct(Category $category, string $sku): Product
    {
        return Product::create([
            'id_categoria' => $category->getKey(),
            'nombre' => 'Producto '.$sku,
            'codigo_sku' => $sku,
            'precio' => 50000,
            'esta_activo' => true,
        ]);
    }

    private function actingAsCustomer(User $user): static
    {
        $user->setRelation('roles', collect());

        return $this->actingAs($user);
    }
}
