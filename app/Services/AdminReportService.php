<?php

namespace App\Services;

use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Collection;

class AdminReportService
{
    public function build(string $type, ?string $from, ?string $to): array
    {
        $period = [
            'desde' => $from,
            'hasta' => $to,
        ];

        return match ($type) {
            'ventas' => $this->sales($period),
            'inventario' => $this->inventory($period),
            'movimientos' => $this->movements($period),
            'productos' => $this->products($period),
        };
    }

    private function sales(array $period): array
    {
        $orders = Order::query()
            ->when($period['desde'], fn ($query) => $query->whereDate('fecha_pedido', '>=', $period['desde']))
            ->when($period['hasta'], fn ($query) => $query->whereDate('fecha_pedido', '<=', $period['hasta']))
            ->with('details')
            ->orderBy('fecha_pedido')
            ->get();

        $lines = $orders->flatMap(fn (Order $order) => $order->details->map(fn ($line) => [
            'pedido' => $order->numero_pedido,
            'producto' => $line->nombre_producto,
            'sku' => $line->codigo_sku,
            'cantidad' => $line->cantidad,
            'precio_unitario' => (float) $line->precio_unitario,
            'subtotal' => (float) $line->subtotal,
        ]));

        return [
            'tipo' => 'ventas',
            'titulo' => 'Reporte de ventas',
            'periodo' => $period,
            'numeroPedidos' => $orders->count(),
            'totalVentas' => (float) $orders->sum(fn (Order $order) => (float) $order->total),
            'unidadesVendidas' => (int) $lines->sum('cantidad'),
            'filas' => $lines,
        ];
    }

    private function inventory(array $period): array
    {
        $products = Product::with(['category', 'inventory'])->orderBy('nombre')->get();

        return [
            'tipo' => 'inventario',
            'titulo' => 'Reporte de inventario',
            'periodo' => $period,
            'totalProductos' => $products->count(),
            'stockBajo' => $products->filter(fn (Product $product) => $product->inventory && $product->inventory->cantidad > 0 && $product->inventory->cantidad <= $product->inventory->stock_minimo)->count(),
            'agotados' => $products->filter(fn (Product $product) => (int) ($product->inventory?->cantidad ?? 0) === 0)->count(),
            'filas' => $products,
        ];
    }

    private function movements(array $period): array
    {
        $movements = InventoryMovement::with(['product.category', 'user'])
            ->when($period['desde'], fn ($query) => $query->whereDate('fecha_movimiento', '>=', $period['desde']))
            ->when($period['hasta'], fn ($query) => $query->whereDate('fecha_movimiento', '<=', $period['hasta']))
            ->orderBy('fecha_movimiento')
            ->get();

        return [
            'tipo' => 'movimientos',
            'titulo' => 'Reporte de movimientos de inventario',
            'periodo' => $period,
            'entradas' => $movements->where('tipo_movimiento', 'ENTRADA')->count(),
            'salidas' => $movements->where('tipo_movimiento', 'SALIDA')->count(),
            'ajustes' => $movements->where('tipo_movimiento', 'AJUSTE')->count(),
            'filas' => $movements,
        ];
    }

    private function products(array $period): array
    {
        return [
            'tipo' => 'productos',
            'titulo' => 'Reporte de productos',
            'periodo' => $period,
            'filas' => Product::with(['category', 'inventory'])->orderBy('nombre')->get(),
        ];
    }
}
