<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_root_is_available(): void
    {
        $this->withoutVite();

        $this->get('/')->assertOk();
    }

    public function test_checkout_creates_order_and_decreases_inventory(): void
    {
        $this->withoutVite();

        $user = User::create([
            'nombre' => 'Cliente Uno',
            'correo' => 'uno@example.com',
            'contrasena' => 'password',
            'esta_activo' => true,
        ]);

        $category = Category::create([
            'nombre' => 'Relojes',
            'esta_activa' => true,
        ]);
        $product = Product::create([
            'id_categoria' => $category->getKey(),
            'nombre' => 'Reloj pedido',
            'codigo_sku' => 'SKU-ORDER-1',
            'precio' => 85000,
            'esta_activo' => true,
        ]);
        Inventory::create([
            'id_producto' => $product->getKey(),
            'cantidad' => 3,
            'stock_minimo' => 1,
        ]);

        $this->actingAsCustomer($user);
        $this->post(route('cart.add', $product), ['quantity' => 2])
            ->assertRedirect();

        $response = $this->post(route('checkout.store'), [
            'checkout_token' => '11111111-1111-4111-8111-111111111111',
            'nombre_destinatario' => 'Cliente Uno',
            'telefono_destinatario' => '3001234567',
            'direccion_envio' => 'Calle 1',
            'ciudad_envio' => 'Bogotá',
            'departamento_envio' => 'Cundinamarca',
            'metodo_pago' => 'CONTRAENTREGA',
        ]);

        $order = \App\Models\Order::where('id_usuario', $user->getKey())->firstOrFail();
        $response->assertRedirect(route('orders.confirmation', $order));
        $this->assertDatabaseHas('pedidos', [
            'id_usuario' => $user->getKey(),
            'total' => 170000,
        ]);
        $this->assertDatabaseHas('detalle_pedido', [
            'id_producto' => $product->getKey(),
            'cantidad' => 2,
        ]);
        $this->assertDatabaseHas('inventarios', [
            'id_producto' => $product->getKey(),
            'cantidad' => 1,
        ]);
        $this->assertSame('PENDIENTE', $order->estado_pago);
        $this->assertDatabaseHas('movimientos_inventario', [
            'id_producto' => $product->getKey(),
            'id_pedido' => $order->getKey(),
            'tipo_movimiento' => 'SALIDA',
            'cantidad' => 2,
            'stock_anterior' => 3,
            'stock_nuevo' => 1,
        ]);
        $this->get(route('orders.confirmation', $order))
            ->assertOk()
            ->assertSee($order->numero_pedido)
            ->assertSee('Reloj pedido')
            ->assertSee('CONTRAENTREGA')
            ->assertSee('170.000,00');
    }

    public function test_customer_cannot_view_another_customers_order(): void
    {
        $this->withoutVite();

        $owner = User::create([
            'nombre' => 'Propietario',
            'correo' => 'owner@example.com',
            'contrasena' => 'password',
            'esta_activo' => true,
        ]);
        $other = User::create([
            'nombre' => 'Otro',
            'correo' => 'other@example.com',
            'contrasena' => 'password',
            'esta_activo' => true,
        ]);

        $order = \App\Models\Order::create([
            'id_usuario' => $owner->getKey(),
            'numero_pedido' => 'PED-TEST-1',
            'estado' => 'PENDIENTE',
            'estado_pago' => 'PENDIENTE',
            'metodo_pago' => 'CONTRAENTREGA',
            'subtotal' => 100,
            'costo_envio' => 0,
            'descuento' => 0,
            'total' => 100,
            'nombre_destinatario' => 'Propietario',
            'telefono_destinatario' => '3000000000',
            'direccion_envio' => 'Calle 1',
            'ciudad_envio' => 'Bogotá',
            'departamento_envio' => 'Cundinamarca',
            'fecha_pedido' => now(),
        ]);

        $this->actingAsCustomer($other)
            ->get(route('orders.show', $order))
            ->assertForbidden();
    }

    public function test_checkout_requires_authentication(): void
    {
        $this->withoutVite();

        $this->get(route('checkout'))
            ->assertRedirect(route('login'));

        $this->post(route('checkout.store'), [])
            ->assertRedirect(route('login'));
    }

    public function test_checkout_revalidates_current_price(): void
    {
        $this->withoutVite();

        $user = User::create([
            'nombre' => 'Cliente Precio',
            'correo' => 'precio@example.com',
            'contrasena' => 'password',
            'esta_activo' => true,
        ]);
        $category = Category::create(['nombre' => 'Precios', 'esta_activa' => true]);
        $product = Product::create([
            'id_categoria' => $category->getKey(),
            'nombre' => 'Reloj precio',
            'codigo_sku' => 'SKU-PRICE-1',
            'precio' => 100000,
            'esta_activo' => true,
        ]);
        Inventory::create([
            'id_producto' => $product->getKey(),
            'cantidad' => 5,
            'stock_minimo' => 1,
        ]);

        $this->actingAsCustomer($user);
        $this->post(route('cart.add', $product), ['quantity' => 2])->assertRedirect();

        $product->update(['precio' => 125000]);

        $this->post(route('checkout.store'), [
            'checkout_token' => '22222222-2222-4222-8222-222222222222',
            'nombre_destinatario' => 'Cliente Precio',
            'telefono_destinatario' => '3001112233',
            'direccion_envio' => 'Calle 2',
            'ciudad_envio' => 'Medellín',
            'departamento_envio' => 'Antioquia',
            'metodo_pago' => 'TRANSFERENCIA',
        ])->assertRedirect();

        $this->assertDatabaseHas('pedidos', [
            'id_usuario' => $user->getKey(),
            'subtotal' => 250000,
            'total' => 250000,
        ]);
    }

    public function test_checkout_rejects_invalid_shipping_data(): void
    {
        $this->withoutVite();

        $user = User::create([
            'nombre' => 'Cliente Validación',
            'correo' => 'validacion@example.com',
            'contrasena' => 'password',
            'esta_activo' => true,
        ]);

        $this->actingAsCustomer($user)
            ->withSession(['cart' => [1 => ['quantity' => 1]]])
            ->post(route('checkout.store'), [
                'checkout_token' => '33333333-3333-4333-8333-333333333333',
                'nombre_destinatario' => '',
                'telefono_destinatario' => '',
                'direccion_envio' => '',
                'ciudad_envio' => '',
                'departamento_envio' => '',
                'metodo_pago' => '',
            ])
            ->assertSessionHasErrors([
                'nombre_destinatario',
                'telefono_destinatario',
                'direccion_envio',
                'ciudad_envio',
                'departamento_envio',
                'metodo_pago',
            ]);
    }

    public function test_checkout_shows_product_details_and_current_offer(): void
    {
        $this->withoutVite();

        $user = User::create([
            'nombre' => 'Cliente Checkout',
            'correo' => 'checkout@example.com',
            'contrasena' => 'password',
            'esta_activo' => true,
        ]);
        $category = Category::create(['nombre' => 'Elegantes', 'esta_activa' => true]);
        $product = Product::create([
            'id_categoria' => $category->getKey(),
            'nombre' => 'Reloj de colección completo',
            'codigo_sku' => 'SKU-CHECKOUT-1',
            'precio' => 100000,
            'precio_oferta' => 80000,
            'url_imagen' => 'assets/images/store/reloj.jpg',
            'esta_activo' => true,
        ]);
        Inventory::create([
            'id_producto' => $product->getKey(),
            'cantidad' => 3,
            'stock_minimo' => 1,
        ]);

        $this->actingAsCustomer($user)
            ->post(route('cart.add', $product), ['quantity' => 2])
            ->assertRedirect();

        $this->get(route('checkout'))
            ->assertOk()
            ->assertSee('Reloj de colección completo')
            ->assertSee('SKU-CHECKOUT-1')
            ->assertSee('Elegantes')
            ->assertSee('Precio de oferta')
            ->assertSee('80.000,00')
            ->assertSee('100.000,00')
            ->assertSee('Confirmar compra');
    }

    public function test_checkout_rejects_missing_inventory_and_does_not_create_it(): void
    {
        $user = User::create([
            'nombre' => 'Cliente Sin Stock',
            'correo' => 'sin-stock@example.com',
            'contrasena' => 'password',
            'esta_activo' => true,
        ]);
        $category = Category::create(['nombre' => 'Sin inventario', 'esta_activa' => true]);
        $product = Product::create([
            'id_categoria' => $category->getKey(),
            'nombre' => 'Producto sin inventario',
            'codigo_sku' => 'SKU-MISSING-INVENTORY',
            'precio' => 40000,
            'esta_activo' => true,
        ]);

        $this->actingAsCustomer($user)
            ->withSession(['cart' => [$product->getKey() => ['quantity' => 1]]])
            ->post(route('checkout.store'), [
                'checkout_token' => '44444444-4444-4444-8444-444444444444',
                'nombre_destinatario' => 'Cliente Sin Stock',
                'telefono_destinatario' => '3001112233',
                'direccion_envio' => 'Calle 3',
                'ciudad_envio' => 'Cali',
                'departamento_envio' => 'Valle',
                'metodo_pago' => 'CONTRAENTREGA',
            ])
            ->assertRedirect()
            ->assertSessionHas('error', fn (string $message) => str_contains($message, 'Producto sin inventario'));

        $this->assertDatabaseCount('pedidos', 0);
        $this->assertDatabaseCount('inventarios', 0);
        $this->assertDatabaseCount('movimientos_inventario', 0);
    }

    public function test_checkout_replay_returns_the_existing_order_without_another_stock_exit(): void
    {
        $this->withoutVite();

        $user = User::create([
            'nombre' => 'Cliente Reintento',
            'correo' => 'reintento@example.com',
            'contrasena' => 'password',
            'esta_activo' => true,
        ]);
        $category = Category::create(['nombre' => 'Reintentos', 'esta_activa' => true]);
        $product = Product::create([
            'id_categoria' => $category->getKey(),
            'nombre' => 'Reloj reintento',
            'codigo_sku' => 'SKU-RETRY-1',
            'precio' => 50000,
            'esta_activo' => true,
        ]);
        Inventory::create([
            'id_producto' => $product->getKey(),
            'cantidad' => 5,
            'stock_minimo' => 1,
        ]);

        $this->actingAsCustomer($user)
            ->post(route('cart.add', $product), ['quantity' => 2])
            ->assertRedirect();

        $checkout = [
            'checkout_token' => '55555555-5555-4555-8555-555555555555',
            'nombre_destinatario' => 'Cliente Reintento',
            'telefono_destinatario' => '3002223344',
            'direccion_envio' => 'Calle 4',
            'ciudad_envio' => 'Pereira',
            'departamento_envio' => 'Risaralda',
            'metodo_pago' => 'CONTRAENTREGA',
        ];

        $this->post(route('checkout.store'), $checkout)->assertRedirect();
        $firstOrderId = \App\Models\Order::query()->value('id_pedido');
        $this->assertNotNull($firstOrderId);

        $this->post(route('checkout.store'), $checkout)
            ->assertRedirect(route('orders.confirmation', $firstOrderId));

        $this->assertDatabaseCount('pedidos', 1);
        $this->assertDatabaseCount('detalle_pedido', 1);
        $this->assertDatabaseCount('movimientos_inventario', 1);
        $this->assertDatabaseHas('inventarios', [
            'id_producto' => $product->getKey(),
            'cantidad' => 3,
        ]);
    }

    public function test_checkout_rejects_quantity_above_stock_without_partial_order(): void
    {
        $user = User::create([
            'nombre' => 'Cliente Stock',
            'correo' => 'stock-check@example.com',
            'contrasena' => 'password',
            'esta_activo' => true,
        ]);
        $category = Category::create(['nombre' => 'Límite', 'esta_activa' => true]);
        $product = Product::create([
            'id_categoria' => $category->getKey(),
            'nombre' => 'Reloj con pocas unidades',
            'codigo_sku' => 'SKU-LIMIT-1',
            'precio' => 50000,
            'esta_activo' => true,
        ]);
        Inventory::create([
            'id_producto' => $product->getKey(),
            'cantidad' => 1,
            'stock_minimo' => 1,
        ]);

        $this->actingAsCustomer($user)
            ->withSession(['cart' => [$product->getKey() => ['quantity' => 2]]])
            ->post(route('checkout.store'), [
                'checkout_token' => '66666666-6666-4666-8666-666666666666',
                'nombre_destinatario' => 'Cliente Stock',
                'telefono_destinatario' => '3003334455',
                'direccion_envio' => 'Calle 5',
                'ciudad_envio' => 'Manizales',
                'departamento_envio' => 'Caldas',
                'metodo_pago' => 'CONTRAENTREGA',
            ])
            ->assertRedirect()
            ->assertSessionHas('error', fn (string $message) => str_contains($message, 'Reloj con pocas unidades'));

        $this->assertDatabaseCount('pedidos', 0);
        $this->assertDatabaseCount('detalle_pedido', 0);
        $this->assertDatabaseCount('movimientos_inventario', 0);
        $this->assertDatabaseHas('inventarios', [
            'id_producto' => $product->getKey(),
            'cantidad' => 1,
        ]);
    }

    public function test_empty_cart_checkout_is_rejected(): void
    {
        $this->withoutVite();

        $user = User::create([
            'nombre' => 'Cliente Vacío',
            'correo' => 'vacio@example.com',
            'contrasena' => 'password',
            'esta_activo' => true,
        ]);

        $this->actingAsCustomer($user)
            ->get(route('checkout'))
            ->assertRedirect(route('store.carrito'))
            ->assertSessionHas('error');
    }

    public function test_customer_can_list_only_owned_orders(): void
    {
        $this->withoutVite();

        $owner = User::create([
            'nombre' => 'Propietario',
            'correo' => 'history-owner@example.com',
            'contrasena' => 'password',
            'esta_activo' => true,
        ]);
        $other = User::create([
            'nombre' => 'Otro',
            'correo' => 'history-other@example.com',
            'contrasena' => 'password',
            'esta_activo' => true,
        ]);

        foreach ([[$owner, 'PED-OWNER'], [$other, 'PED-OTHER']] as [$user, $number]) {
            \App\Models\Order::create([
                'id_usuario' => $user->getKey(),
                'numero_pedido' => $number,
                'estado' => 'PENDIENTE',
                'estado_pago' => 'PENDIENTE',
                'metodo_pago' => 'CONTRAENTREGA',
                'subtotal' => 100,
                'costo_envio' => 0,
                'descuento' => 0,
                'total' => 100,
                'nombre_destinatario' => $user->nombre,
                'telefono_destinatario' => '3000000000',
                'direccion_envio' => 'Calle 1',
                'ciudad_envio' => 'Bogotá',
                'departamento_envio' => 'Cundinamarca',
                'fecha_pedido' => now(),
            ]);
        }

        $this->actingAsCustomer($owner)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee('PED-OWNER')
            ->assertDontSee('PED-OTHER');
    }

    public function test_admin_can_review_order_and_reports_include_its_sale(): void
    {
        $this->withoutVite();
        $this->withoutMiddleware(\App\Http\Middleware\AdminMiddleware::class);
        $user = User::create([
            'nombre' => 'Cliente Reporte',
            'correo' => 'cliente-reporte@example.com',
            'contrasena' => 'password',
            'telefono' => '3004445566',
            'esta_activo' => true,
        ]);
        $category = Category::create(['nombre' => 'Reporte', 'esta_activa' => true]);
        $product = Product::create([
            'id_categoria' => $category->getKey(),
            'nombre' => 'Reloj reportado',
            'codigo_sku' => 'SKU-REPORT-1',
            'precio' => 125000,
            'esta_activo' => true,
        ]);
        $order = \App\Models\Order::create([
            'id_usuario' => $user->getKey(),
            'numero_pedido' => 'PED-REPORT-1',
            'estado' => 'PENDIENTE',
            'estado_pago' => 'PENDIENTE',
            'metodo_pago' => 'CONTRAENTREGA',
            'subtotal' => 250000,
            'costo_envio' => 0,
            'descuento' => 0,
            'total' => 250000,
            'nombre_destinatario' => 'Destinatario del pedido',
            'telefono_destinatario' => '3007778899',
            'direccion_envio' => 'Carrera 10 #20-30',
            'ciudad_envio' => 'Bogotá',
            'departamento_envio' => 'Cundinamarca',
            'observaciones' => 'Entregar en portería',
            'fecha_pedido' => now(),
        ]);
        \App\Models\OrderDetail::create([
            'id_pedido' => $order->getKey(),
            'id_producto' => $product->getKey(),
            'nombre_producto' => $product->nombre,
            'codigo_sku' => $product->codigo_sku,
            'cantidad' => 2,
            'precio_unitario' => 125000,
            'subtotal' => 250000,
        ]);

        $this->actingAsCustomer($user)
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('PED-REPORT-1')
            ->assertSee('Cliente Reporte')
            ->assertSee('CONTRAENTREGA')
            ->assertSee('PENDIENTE');

        $this->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Destinatario del pedido')
            ->assertSee('Carrera 10 #20-30')
            ->assertSee('Entregar en portería')
            ->assertSee('SKU-REPORT-1')
            ->assertSee('250.000,00');

        $report = app(\App\Services\AdminReportService::class)->build('ventas', null, null);
        $this->assertSame(1, $report['numeroPedidos']);
        $this->assertEquals(250000, $report['totalVentas']);
        $this->assertSame(2, $report['unidadesVendidas']);
    }

    private function actingAsCustomer(User $user): static
    {
        $user->setRelation('roles', collect());

        return $this->actingAs($user);
    }
}