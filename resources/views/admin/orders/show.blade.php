@extends('layouts.admin')

@section('title', 'Detalle de pedido | Deluxe Store')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4">
        <div><h1>Pedido {{ $order->numero_pedido }}</h1><p>{{ $order->fecha_pedido?->format('d/m/Y H:i') }}</p></div>
        <a class="btn btn-outline-secondary" href="{{ route('admin.orders.index') }}">Volver a pedidos</a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-lg-3"><div class="card h-100"><div class="card-body"><strong>Estado del pedido</strong><p class="mb-0"><span class="badge {{ in_array($order->estado, ['ENTREGADO', 'COMPLETADO'], true) ? 'text-bg-success' : (in_array($order->estado, ['CANCELADO', 'ANULADO'], true) ? 'text-bg-danger' : 'text-bg-warning') }}">{{ $order->estado }}</span></p></div></div></div>
        <div class="col-12 col-sm-6 col-lg-3"><div class="card h-100"><div class="card-body"><strong>Estado de pago</strong><p class="mb-0">{{ $order->estado_pago }}</p></div></div></div>
        <div class="col-12 col-sm-6 col-lg-3"><div class="card h-100"><div class="card-body"><strong>Método de pago</strong><p class="mb-0">{{ $order->metodo_pago ?: 'No registrado' }}</p></div></div></div>
        <div class="col-12 col-sm-6 col-lg-3"><div class="card h-100"><div class="card-body"><strong>Total</strong><p class="mb-0">${{ number_format((float) $order->total, 2, ',', '.') }}</p></div></div></div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-6">
            <section class="card h-100">
                <div class="card-header">Datos del cliente</div>
                <div class="card-body">
                    <p><strong>Nombre:</strong> {{ $order->user?->nombre ?? $order->nombre_destinatario }}</p>
                    <p><strong>Correo:</strong> {{ $order->user?->correo ?? 'No disponible' }}</p>
                    <p class="mb-0"><strong>Teléfono:</strong> {{ $order->telefono_destinatario }}</p>
                </div>
            </section>
        </div>
        <div class="col-12 col-lg-6">
            <section class="card h-100">
                <div class="card-header">Entrega y observaciones</div>
                <div class="card-body">
                    <p><strong>Destinatario:</strong> {{ $order->nombre_destinatario }}</p>
                    <p><strong>Dirección:</strong> {{ $order->direccion_envio }}, {{ $order->ciudad_envio }}, {{ $order->departamento_envio }}</p>
                    <p class="mb-0"><strong>Observaciones:</strong> {{ $order->observaciones ?: 'Sin observaciones' }}</p>
                </div>
            </section>
        </div>
    </div>

    <section class="card" aria-labelledby="titulo-lineas-pedido">
        <div class="card-header" id="titulo-lineas-pedido">Productos del pedido</div>
        <div class="table-responsive"><table class="table table-hover align-middle mb-0">
            <thead><tr><th>Producto</th><th>SKU</th><th>Cantidad</th><th>Precio unitario</th><th>Subtotal</th></tr></thead>
            <tbody>
            @forelse ($order->details as $detail)
                <tr><td>{{ $detail->nombre_producto }}</td><td>{{ $detail->codigo_sku }}</td><td>{{ $detail->cantidad }}</td><td>${{ number_format((float) $detail->precio_unitario, 2, ',', '.') }}</td><td>${{ number_format((float) $detail->subtotal, 2, ',', '.') }}</td></tr>
            @empty
                <tr><td colspan="5" class="text-center py-4">El pedido no tiene líneas registradas.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>
    <dl class="card card-body mt-3 ms-auto" style="max-width: 24rem">
        <div class="d-flex justify-content-between"><dt>Subtotal</dt><dd>${{ number_format((float) $order->subtotal, 2, ',', '.') }}</dd></div>
        @if((float) $order->descuento > 0)
            <div class="d-flex justify-content-between"><dt>Descuento</dt><dd>− ${{ number_format((float) $order->descuento, 2, ',', '.') }}</dd></div>
        @endif
        <div class="d-flex justify-content-between"><dt>Envío</dt><dd>${{ number_format((float) $order->costo_envio, 2, ',', '.') }}</dd></div>
        <div class="d-flex justify-content-between border-top pt-2"><dt>Total</dt><dd class="fw-bold">${{ number_format((float) $order->total, 2, ',', '.') }}</dd></div>
    </dl>
</div>
@endsection
