@extends('layouts.admin')

@section('title', 'Inventario | Deluxe Store')
@section('menu-inventario', 'activo')

@section('content')
<div class="container-fluid">
    <div class="mb-4">
        <h1>Inventario</h1>
        <p>Consulta existencias y registra movimientos.</p>
    </div>

    <div class="card mb-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Producto</th><th>SKU</th><th>Existencias</th><th>Mínimo</th><th>Registrar movimiento</th></tr></thead>
                <tbody>
                @forelse ($productos as $product)
                    @php($stock = $product->inventory?->cantidad ?? 0)
                    @php($minimo = $product->inventory?->stock_minimo ?? 5)
                    <tr>
                        <td><strong>{{ $product->nombre }}</strong><div class="text-muted small">{{ $product->category?->nombre ?? 'Sin categoría' }}</div></td>
                        <td>{{ $product->codigo_sku }}</td>
                        <td><span class="badge {{ $stock === 0 ? 'text-bg-danger' : ($stock <= $minimo ? 'text-bg-warning' : 'text-bg-success') }}">{{ $stock === 0 ? 'Agotado · ' : ($stock <= $minimo ? 'Stock bajo · ' : '') }}{{ $stock }}</span></td>
                        <td>{{ $minimo }}</td>
                        <td>
                            <form class="d-flex flex-wrap gap-2 align-items-end" id="movimiento-{{ $product->getKey() }}" method="POST" action="{{ route('admin.inventory.movements.store', $product) }}">
                                @csrf
                                <label class="small">Operación
                                    <select class="form-select form-select-sm" name="tipo" data-tipo-movimiento required aria-label="Operación para {{ $product->nombre }}">
                                        <option value="ENTRADA">Entrada</option>
                                        <option value="SALIDA">Salida</option>
                                        <option value="AJUSTE">Ajustar existencia</option>
                                    </select>
                                </label>
                                <label class="small"><span data-etiqueta-cantidad>Cantidad</span>
                                    <input class="form-control form-control-sm" type="number" name="cantidad" min="1" max="4294967295" inputmode="numeric" required aria-label="Cantidad para {{ $product->nombre }}">
                                </label>
                                <label class="small">Motivo u observación
                                    <input class="form-control form-control-sm" type="text" name="descripcion" maxlength="500" aria-label="Motivo u observación para {{ $product->nombre }}">
                                </label>
                                <button class="btn btn-sm btn-success" type="submit"><i class="bi bi-check2-circle" aria-hidden="true"></i> Registrar</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="estado-vacio-tabla"><i class="bi bi-box-seam" aria-hidden="true"></i><strong>No hay productos registrados</strong><span>Los productos con inventario aparecerán en esta tabla.</span></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <section id="movimientos" aria-labelledby="titulo-movimientos">
        <h2 id="titulo-movimientos">Historial de movimientos</h2>
        <p>Consulta los movimientos registrados y filtra por producto, tipo o periodo.</p>
        <form method="GET" action="{{ route('admin.inventory.index') }}#movimientos" class="card card-body mb-3 row g-3 align-items-end" aria-label="Filtrar historial de inventario">
            <div class="col-12 col-sm-6 col-xl-3">
                <label class="form-label" for="filtro-producto">Producto</label>
                <select class="form-select" name="producto" id="filtro-producto">
                    <option value="">Todos los productos</option>
                    @foreach ($productos as $product)
                        <option value="{{ $product->getKey() }}" @selected(request('producto') == $product->getKey())>{{ $product->nombre }} · {{ $product->codigo_sku }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-sm-6 col-xl-2">
                <label class="form-label" for="filtro-tipo">Tipo de movimiento</label>
                <select class="form-select" name="tipo" id="filtro-tipo">
                    <option value="">Todos</option>
                    @foreach (['ENTRADA', 'SALIDA', 'AJUSTE'] as $tipo)
                        <option value="{{ $tipo }}" @selected(request('tipo') === $tipo)>{{ ucfirst(strtolower($tipo)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-xl-2"><label class="form-label" for="mov-desde">Desde</label><input class="form-control" type="date" name="desde" id="mov-desde" value="{{ request('desde') }}"></div>
            <div class="col-6 col-xl-2"><label class="form-label" for="mov-hasta">Hasta</label><input class="form-control" type="date" name="hasta" id="mov-hasta" value="{{ request('hasta') }}"></div>
            <div class="col-12 col-xl-3 d-flex gap-2"><button class="btn btn-success" type="submit"><i class="bi bi-funnel" aria-hidden="true"></i> Aplicar filtros</button><a class="btn btn-outline-secondary" href="{{ route('admin.inventory.index') }}#movimientos">Limpiar</a></div>
        </form>
        <div class="card"><div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Fecha y hora</th><th>Producto / SKU</th><th>Tipo</th><th>Cantidad</th><th>Stock anterior</th><th>Stock nuevo</th><th>Responsable</th><th>Motivo / descripción</th></tr></thead>
                <tbody>
                @forelse ($movimientos as $movimiento)
                    <tr>
                        <td>{{ $movimiento->fecha_movimiento?->format('d/m/Y H:i') }}</td>
                        <td><strong>{{ $movimiento->product?->nombre ?? 'Producto no disponible' }}</strong><div class="text-muted small">{{ $movimiento->product?->codigo_sku ?? '—' }}</div></td>
                        <td><span class="badge {{ $movimiento->tipo_movimiento === 'ENTRADA' ? 'text-bg-success' : ($movimiento->tipo_movimiento === 'SALIDA' ? 'text-bg-danger' : 'text-bg-warning') }}">{{ $movimiento->tipo_movimiento }}</span></td>
                        <td>{{ $movimiento->cantidad }}</td>
                        <td>{{ $movimiento->stock_anterior }}</td>
                        <td>{{ $movimiento->stock_nuevo }}</td>
                        <td>{{ $movimiento->user?->nombre ?? 'Sistema' }}</td>
                        <td>{{ $movimiento->descripcion ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="estado-vacio-tabla"><i class="bi bi-arrow-left-right" aria-hidden="true"></i><strong>No hay movimientos para esos filtros</strong><span>Prueba otro producto o periodo; el historial no se elimina al aplicar filtros.</span></td></tr>
                @endforelse
                </tbody>
            </table>
        </div></div>
    </section>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('[data-tipo-movimiento]').forEach((selector) => {
    const form = selector.closest('form');
    const input = form?.querySelector('[name="cantidad"]');
    const label = form?.querySelector('[data-etiqueta-cantidad]');
    const sync = () => {
        if (!input || !label) return;
        const ajuste = selector.value === 'AJUSTE';
        label.textContent = ajuste ? 'Existencia final' : 'Cantidad';
        input.min = ajuste ? '0' : '1';
    };
    selector.addEventListener('change', sync);
    sync();
});
</script>
@endpush
