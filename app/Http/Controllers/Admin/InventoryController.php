<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $productos = Product::with('inventory')
            ->orderBy('nombre')
            ->get();
        $datosFiltro = $request->validate([
            'producto' => ['nullable', 'integer', Rule::exists('productos', 'id_producto')],
            'tipo' => ['nullable', Rule::in(['ENTRADA', 'SALIDA', 'AJUSTE'])],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
        ]);

        $movimientos = InventoryMovement::with(['product.category', 'user'])
            ->when($request->filled('producto'), fn ($query) => $query->where('id_producto', $request->integer('producto')))
            ->when($request->filled('tipo'), fn ($query) => $query->where('tipo_movimiento', $request->input('tipo')))
            ->when($request->filled('desde'), fn ($query) => $query->whereDate('fecha_movimiento', '>=', $request->input('desde')))
            ->when($request->filled('hasta'), fn ($query) => $query->whereDate('fecha_movimiento', '<=', $request->input('hasta')))
            ->latest('fecha_movimiento')
            ->get();

        return view('admin.inventory.index', compact('productos', 'movimientos', 'datosFiltro'));
    }

    public function storeMovement(Request $request, Product $product, InventoryService $inventoryService)
    {
        $datos = $request->validate([
            'tipo' => ['required', 'in:ENTRADA,SALIDA,AJUSTE'],
            'cantidad' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'descripcion' => ['nullable', 'string', 'max:500'],
        ]);

        if ($datos['tipo'] !== 'ENTRADA' && blank($datos['descripcion'])) {
            return back()->withErrors(['descripcion' => 'Indica el motivo de la salida o el ajuste.'])->withInput();
        }

        if ($datos['tipo'] !== 'AJUSTE' && (int) $datos['cantidad'] < 1) {
            return back()->withErrors(['cantidad' => 'La cantidad debe ser mayor a cero.'])->withInput();
        }

        try {
            match ($datos['tipo']) {
                'ENTRADA' => $inventoryService->registerEntry(
                    $product->getKey(), (int) $datos['cantidad'], Auth::id(), $datos['descripcion'] ?? null
                ),
                'SALIDA' => $inventoryService->registerExit(
                    $product->getKey(), (int) $datos['cantidad'], Auth::id(), $datos['descripcion'] ?? null
                ),
                'AJUSTE' => $inventoryService->adjustStock(
                    $product->getKey(), (int) $datos['cantidad'], Auth::id(), $datos['descripcion'] ?? null
                ),
            };
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage())->withInput();
        }

        return back()->with('success', 'Movimiento de inventario registrado.');
    }
}
