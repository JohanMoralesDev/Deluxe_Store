@extends('layouts.admin')

@section('title', 'Informes | Deluxe Store')
@section('menu-reportes', 'activo')

@section('content')
<div class="container-fluid">
    <header class="mb-4">
        <h1>Informes</h1>
        <p>Resumen calculado a partir de los productos, inventario, pedidos y líneas registradas.</p>
    </header>

    <section class="card mb-4" aria-labelledby="titulo-descarga-reporte">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
                <div>
                    <h2 class="h4 mb-1" id="titulo-descarga-reporte">Descargar reporte</h2>
                    <p class="text-secondary mb-0">Elige el contenido y, si aplica, el periodo del informe.</p>
                </div>
                <i class="bi bi-file-earmark-pdf text-success fs-3" aria-hidden="true"></i>
            </div>
            <form method="GET" action="{{ route('admin.reports.download') }}" class="row g-3 align-items-end">
                <div class="col-12 col-md-6 col-xl-4">
                    <label for="tipo-reporte" class="form-label">Tipo de reporte</label>
                    <select class="form-select" id="tipo-reporte" name="tipo" required>
                        <option value="ventas">Ventas y pedidos</option>
                        <option value="inventario">Inventario</option>
                        <option value="movimientos">Movimientos de inventario</option>
                        <option value="productos">Productos</option>
                    </select>
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label for="reporte-desde" class="form-label">Desde</label>
                    <input class="form-control" type="date" id="reporte-desde" name="desde" value="{{ request('desde') }}">
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label for="reporte-hasta" class="form-label">Hasta</label>
                    <input class="form-control" type="date" id="reporte-hasta" name="hasta" value="{{ request('hasta') }}">
                </div>
                <div class="col-12 col-xl-4">
                    <button class="btn btn-success" type="submit"><i class="bi bi-download" aria-hidden="true"></i> Generar y descargar PDF</button>
                </div>
            </form>
            @error('tipo')<p class="text-danger small mt-2 mb-0">{{ $message }}</p>@enderror
            @error('desde')<p class="text-danger small mt-2 mb-0">{{ $message }}</p>@enderror
            @error('hasta')<p class="text-danger small mt-2 mb-0">{{ $message }}</p>@enderror
        </div>
    </section>

    <section class="row g-3 mb-4" aria-label="Indicadores generales">
        <div class="col-12 col-sm-6 col-xl-3"><article class="card h-100"><div class="card-body"><h2 class="h6">Productos registrados</h2><p class="display-6 mb-0">{{ $totalProductos }}</p><small>{{ $productosActivos }} activos</small></div></article></div>
        <div class="col-12 col-sm-6 col-xl-3"><article class="card h-100"><div class="card-body"><h2 class="h6">Stock bajo o mínimo</h2><p class="display-6 mb-0">{{ $productosStockBajo }}</p></div></article></div>
        <div class="col-12 col-sm-6 col-xl-3"><article class="card h-100"><div class="card-body"><h2 class="h6">Pedidos registrados</h2><p class="display-6 mb-0">{{ $totalPedidos }}</p></div></article></div>
        <div class="col-12 col-sm-6 col-xl-3"><article class="card h-100"><div class="card-body"><h2 class="h6">Suma de pedidos</h2><p class="h3 mb-0">${{ number_format($totalPedidosRegistrados, 0, ',', '.') }}</p><small>Incluye pedidos de cualquier estado de pago.</small></div></article></div>
    </section>

    <div class="row g-4">
        <section class="col-12 col-xl-5" aria-labelledby="titulo-estados-pago">
            <div class="card h-100"><div class="card-header" id="titulo-estados-pago">Pedidos por estado de pago</div>
                <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Estado</th><th>Pedidos</th><th>Total</th></tr></thead><tbody>
                    @forelse ($totalesPorEstadoPago as $row)
                        <tr><td>{{ $row->estado_pago }}</td><td>{{ $row->cantidad_pedidos }}</td><td>${{ number_format((float) $row->total_pedidos, 0, ',', '.') }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="text-center py-4">Aún no hay pedidos.</td></tr>
                    @endforelse
                </tbody></table></div>
            </div>
        </section>

        <section class="col-12 col-xl-7" aria-labelledby="titulo-top-pedidos">
            <div class="card h-100"><div class="card-header" id="titulo-top-pedidos">Unidades registradas en líneas de pedido</div>
                <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Producto</th><th>SKU</th><th>Unidades</th></tr></thead><tbody>
                    @forelse ($productosMasSolicitados as $product)
                        <tr><td>{{ $product->nombre }}</td><td>{{ $product->codigo_sku }}</td><td>{{ $product->unidades }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="text-center py-4">Aún no hay líneas de pedido.</td></tr>
                    @endforelse
                </tbody></table></div>
            </div>
        </section>
    </div>
</div>
@endsection
