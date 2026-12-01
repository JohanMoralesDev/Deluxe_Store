@extends('layouts.app')

@section('title', 'Mis pedidos - Deluxe Store')

@section('content')
<main class="contenido-carrito">
    <h1 class="titulo-carrito">MIS PEDIDOS</h1>

    @if($orders->isEmpty())
        <div class="pedidos-vacios">
            <i class="bi bi-bag" aria-hidden="true"></i>
            <h2>Aún no hay pedidos</h2>
            <p>Cuando completes una compra, podrás consultar su estado y detalle desde esta sección.</p>
            <a href="{{ route('store.catalogo') }}" class="enlace-explorar">Explora la colección <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
    @else
        @foreach($orders as $order)
            <article class="carrito-item">
                <div class="carrito-item-info">
                    <h2>{{ $order->numero_pedido }}</h2>
                    <p>Estado: {{ $order->estado }}</p>
                    <p>Fecha: {{ $order->fecha_pedido?->format('d/m/Y H:i') }}</p>
                    <p>{{ $order->details_count }} producto(s)</p>
                </div>
                <p class="carrito-item-precios">
                    <span class="precio-actual">${{ number_format($order->total, 2, ',', '.') }}</span>
                </p>
                <a href="{{ route('orders.show', $order) }}" class="boton-continuar">Consultar pedido <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </article>
        @endforeach

    @endif
</main>
@endsection
