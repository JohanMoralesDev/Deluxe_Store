<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        @page { margin: 24mm 12mm 20mm; }
        body { color: #26332c; font-family: DejaVu Sans, sans-serif; font-size: 9px; }
        .cabecera { border-bottom: 2px solid #006d46; margin-bottom: 18px; padding-bottom: 12px; }
        .marca { color: #004d31; font-size: 18px; font-weight: bold; }
        .logo { height: 36px; margin-right: 8px; vertical-align: middle; width: 36px; }
        h1 { color: #004d31; font-size: 17px; margin: 14px 0 5px; }
        .meta { color: #626d66; line-height: 1.6; }
        .resumen { background: #eef5f0; border-left: 3px solid #ecc440; margin: 12px 0; padding: 9px; }
        .resumen strong { color: #004d31; margin-right: 16px; }
        table { border-collapse: collapse; width: 100%; }
        thead { display: table-header-group; }
        th { background: #004d31; color: #fff; font-size: 8px; text-align: left; }
        th, td { border: 1px solid #dfe6e0; padding: 6px 5px; vertical-align: top; }
        tbody tr:nth-child(even) { background: #f7faf8; }
        tr { page-break-inside: avoid; }
        .moneda { white-space: nowrap; text-align: right; }
        .pie { bottom: -12mm; color: #69746d; font-size: 8px; position: fixed; right: 0; text-align: right; }
        .pie .pagina:after { content: counter(page); }
    </style>
</head>
<body>
    <header class="cabecera">
        @if ($logoBase64)<img src="{{ $logoBase64 }}" class="logo" alt="">@endif
        <span class="marca">DELUXE STORE</span>
        <h1>{{ $titulo }}</h1>
        <div class="meta">
            Generado: {{ $generadoEn->format('d/m/Y H:i') }}<br>
            Periodo: {{ $periodo['desde'] ? \Illuminate\Support\Carbon::parse($periodo['desde'])->format('d/m/Y') : 'Inicio de registros' }}
            — {{ $periodo['hasta'] ? \Illuminate\Support\Carbon::parse($periodo['hasta'])->format('d/m/Y') : 'Fecha actual' }}
            @if (in_array($tipo, ['inventario', 'productos'], true))<br>Datos de estado actual a la fecha de generación.@endif
        </div>
    </header>

    @if ($tipo === 'ventas')
        <div class="resumen"><strong>Pedidos: {{ $numeroPedidos }}</strong><strong>Unidades: {{ $unidadesVendidas }}</strong><strong>Total registrado: ${{ number_format($totalVentas, 0, ',', '.') }} COP</strong></div>
        <table>
            <thead><tr><th>Pedido</th><th>Producto</th><th>SKU</th><th>Cantidad</th><th>Precio unitario</th><th>Subtotal</th></tr></thead>
            <tbody>@forelse ($filas as $fila)
                <tr><td>{{ $fila['pedido'] }}</td><td>{{ $fila['producto'] }}</td><td>{{ $fila['sku'] }}</td><td>{{ $fila['cantidad'] }}</td><td class="moneda">${{ number_format($fila['precio_unitario'], 0, ',', '.') }}</td><td class="moneda">${{ number_format($fila['subtotal'], 0, ',', '.') }}</td></tr>
            @empty<tr><td colspan="6">No hay líneas de pedido en el periodo seleccionado.</td></tr>@endforelse</tbody>
        </table>
    @elseif ($tipo === 'inventario')
        <div class="resumen"><strong>Productos: {{ $totalProductos }}</strong><strong>Stock bajo: {{ $stockBajo }}</strong><strong>Agotados: {{ $agotados }}</strong></div>
        <table>
            <thead><tr><th>Producto</th><th>SKU</th><th>Categoría</th><th>Existencias</th><th>Stock mínimo</th><th>Estado</th></tr></thead>
            <tbody>@forelse ($filas as $product)
                @php($stock = (int) ($product->inventory?->cantidad ?? 0))
                @php($minimo = (int) ($product->inventory?->stock_minimo ?? 5))
                <tr><td>{{ $product->nombre }}</td><td>{{ $product->codigo_sku }}</td><td>{{ $product->category?->nombre ?? 'Sin categoría' }}</td><td>{{ $stock }}</td><td>{{ $minimo }}</td><td>{{ $stock === 0 ? 'Agotado' : ($stock <= $minimo ? 'Stock bajo' : 'Disponible') }}</td></tr>
            @empty<tr><td colspan="6">No hay productos registrados.</td></tr>@endforelse</tbody>
        </table>
    @elseif ($tipo === 'movimientos')
        <div class="resumen"><strong>Entradas: {{ $entradas }}</strong><strong>Salidas: {{ $salidas }}</strong><strong>Ajustes: {{ $ajustes }}</strong></div>
        <table>
            <thead><tr><th>Fecha</th><th>Producto</th><th>SKU</th><th>Tipo</th><th>Cantidad</th><th>Stock anterior</th><th>Stock nuevo</th><th>Responsable</th><th>Descripción</th></tr></thead>
            <tbody>@forelse ($filas as $movement)
                <tr><td>{{ $movement->fecha_movimiento?->format('d/m/Y H:i') }}</td><td>{{ $movement->product?->nombre ?? 'Producto no disponible' }}</td><td>{{ $movement->product?->codigo_sku ?? '—' }}</td><td>{{ $movement->tipo_movimiento }}</td><td>{{ $movement->cantidad }}</td><td>{{ $movement->stock_anterior }}</td><td>{{ $movement->stock_nuevo }}</td><td>{{ $movement->user?->nombre ?? 'Sistema' }}</td><td>{{ $movement->descripcion ?: '—' }}</td></tr>
            @empty<tr><td colspan="9">No hay movimientos en el periodo seleccionado.</td></tr>@endforelse</tbody>
        </table>
    @else
        <table>
            <thead><tr><th>Producto</th><th>SKU</th><th>Categoría</th><th>Precio</th><th>Precio de oferta</th><th>Estado</th><th>Existencias</th></tr></thead>
            <tbody>@forelse ($filas as $product)
                <tr><td>{{ $product->nombre }}</td><td>{{ $product->codigo_sku }}</td><td>{{ $product->category?->nombre ?? 'Sin categoría' }}</td><td class="moneda">${{ number_format((float) $product->precio, 0, ',', '.') }}</td><td class="moneda">{{ $product->has_offer ? '$'.number_format((float) $product->precio_oferta, 0, ',', '.') : '—' }}</td><td>{{ $product->esta_activo ? 'Activo' : 'Desactivado' }}</td><td>{{ $product->inventory?->cantidad ?? 0 }}</td></tr>
            @empty<tr><td colspan="7">No hay productos registrados.</td></tr>@endforelse</tbody>
        </table>
    @endif

    <footer class="pie">Deluxe Store · Página <span class="pagina"></span></footer>
</body>
</html>
