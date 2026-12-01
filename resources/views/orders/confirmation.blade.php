@extends('layouts.app')

@section('title', isset($checkout) && $checkout ? 'Finalizar compra - Deluxe Store' : 'Compra confirmada - Deluxe Store')

@push('head')
    @vite(['public/assets/css/checkout.css'])
@endpush

@section('content')
<main class="checkout-page">
    @if(isset($checkout) && $checkout)
        <header class="checkout-heading">
            <p class="checkout-eyebrow">DELUXE STORE · COMPRA SEGURA</p>
            <h1>Finalizar compra</h1>
            <p>Revisa tu pedido y completa los datos para coordinar la entrega.</p>
        </header>

        @foreach($issues as $issue)
            <p class="checkout-alert" role="status">{{ $issue }}</p>
        @endforeach

        <div class="checkout-layout">
            <section class="checkout-card checkout-customer" aria-labelledby="checkout-customer-title">
                <div class="checkout-section-heading">
                    <span class="checkout-step">01</span>
                    <div>
                        <h2 id="checkout-customer-title">Datos del comprador</h2>
                        <p>Confirma la información de entrega y pago.</p>
                    </div>
                </div>

                <form id="checkout-form" class="checkout-form" method="POST" action="{{ route('checkout.store') }}">
                    @csrf
                    <input type="hidden" name="checkout_token" value="{{ $checkoutToken }}">

                    <label class="checkout-field" for="nombre-destinatario">
                        <span>Nombre del destinatario</span>
                        <input id="nombre-destinatario" type="text" name="nombre_destinatario" autocomplete="name" maxlength="150" value="{{ old('nombre_destinatario', auth()->user()->nombre ?? '') }}" required @error('nombre_destinatario') aria-invalid="true" aria-describedby="error-nombre-destinatario" @enderror>
                        @error('nombre_destinatario')<small class="checkout-field-error" id="error-nombre-destinatario">{{ $message }}</small>@enderror
                    </label>
                    <label class="checkout-field" for="telefono-destinatario">
                        <span>Teléfono</span>
                        <input id="telefono-destinatario" type="tel" name="telefono_destinatario" autocomplete="tel" maxlength="25" value="{{ old('telefono_destinatario', auth()->user()->telefono ?? '') }}" required @error('telefono_destinatario') aria-invalid="true" aria-describedby="error-telefono-destinatario" @enderror>
                        @error('telefono_destinatario')<small class="checkout-field-error" id="error-telefono-destinatario">{{ $message }}</small>@enderror
                    </label>
                    <label class="checkout-field checkout-field-wide" for="direccion-envio">
                        <span>Dirección</span>
                        <input id="direccion-envio" type="text" name="direccion_envio" autocomplete="street-address" maxlength="255" value="{{ old('direccion_envio', auth()->user()->direccion ?? '') }}" required @error('direccion_envio') aria-invalid="true" aria-describedby="error-direccion-envio" @enderror>
                        @error('direccion_envio')<small class="checkout-field-error" id="error-direccion-envio">{{ $message }}</small>@enderror
                    </label>
                    <label class="checkout-field" for="ciudad-envio">
                        <span>Ciudad</span>
                        <input id="ciudad-envio" type="text" name="ciudad_envio" autocomplete="address-level2" maxlength="100" value="{{ old('ciudad_envio', auth()->user()->ciudad ?? '') }}" required @error('ciudad_envio') aria-invalid="true" aria-describedby="error-ciudad-envio" @enderror>
                        @error('ciudad_envio')<small class="checkout-field-error" id="error-ciudad-envio">{{ $message }}</small>@enderror
                    </label>
                    <label class="checkout-field" for="departamento-envio">
                        <span>Departamento</span>
                        <input id="departamento-envio" type="text" name="departamento_envio" autocomplete="address-level1" maxlength="100" value="{{ old('departamento_envio', auth()->user()->departamento ?? '') }}" required @error('departamento_envio') aria-invalid="true" aria-describedby="error-departamento-envio" @enderror>
                        @error('departamento_envio')<small class="checkout-field-error" id="error-departamento-envio">{{ $message }}</small>@enderror
                    </label>
                    <label class="checkout-field checkout-field-wide" for="metodo-pago">
                        <span>Método de pago</span>
                        <select id="metodo-pago" name="metodo_pago" required @error('metodo_pago') aria-invalid="true" aria-describedby="error-metodo-pago" @enderror>
                            <option value="">Selecciona un método</option>
                            <option value="CONTRAENTREGA" @selected(old('metodo_pago') === 'CONTRAENTREGA')>Contraentrega</option>
                            <option value="TRANSFERENCIA" @selected(old('metodo_pago') === 'TRANSFERENCIA')>Transferencia</option>
                        </select>
                        @error('metodo_pago')<small class="checkout-field-error" id="error-metodo-pago">{{ $message }}</small>@enderror
                    </label>
                    <label class="checkout-field checkout-field-wide" for="observaciones">
                        <span>Observaciones <small>(opcional)</small></span>
                        <textarea id="observaciones" name="observaciones" rows="3" maxlength="1000" placeholder="Indicaciones para la entrega">{{ old('observaciones') }}</textarea>
                        @error('observaciones')<small class="checkout-field-error">{{ $message }}</small>@enderror
                    </label>
                </form>
            </section>

            <aside class="checkout-card checkout-summary" aria-labelledby="checkout-summary-title">
                <div class="checkout-section-heading checkout-summary-heading">
                    <span class="checkout-step">02</span>
                    <div>
                        <h2 id="checkout-summary-title">Resumen de compra</h2>
                        <p>{{ $count }} {{ $count === 1 ? 'producto' : 'productos' }}</p>
                    </div>
                </div>

                <div class="checkout-products">
                    @foreach($items as $item)
                        @php($product = $item['product'])
                        <article class="checkout-product">
                            <img class="checkout-product-image" src="{{ $product->image_url }}" alt="{{ $product->name }}">
                            <div class="checkout-product-info">
                                <h3>{{ $product->name }}</h3>
                                <p class="checkout-product-meta">SKU: {{ $product->codigo_sku }}</p>
                                @if($product->category)
                                    <p class="checkout-product-meta">{{ $product->category->nombre }}</p>
                                @endif
                                <p class="checkout-product-quantity">Cantidad: {{ $item['quantity'] }}</p>
                                <div class="checkout-product-price">
                                    <span>${{ number_format($item['subtotal'], 2, ',', '.') }}</span>
                                    @if($product->has_offer)
                                        <del>${{ number_format((float) $product->precio * $item['quantity'], 2, ',', '.') }}</del>
                                    @endif
                                </div>
                                <p class="checkout-unit-price">
                                    ${{ number_format($product->price, 2, ',', '.') }} c/u
                                    @if($product->has_offer)
                                        <span>Precio de oferta</span>
                                        <del>Regular: ${{ number_format((float) $product->precio, 2, ',', '.') }}</del>
                                    @endif
                                </p>
                            </div>
                        </article>
                    @endforeach
                </div>

                <dl class="checkout-totals">
                    <div><dt>Subtotal</dt><dd>${{ number_format($totalOriginal, 2, ',', '.') }}</dd></div>
                    @if($discount > 0)
                        <div class="checkout-discount"><dt>Descuentos</dt><dd>− ${{ number_format($discount, 2, ',', '.') }}</dd></div>
                    @endif
                    <div><dt>Envío</dt><dd>Gratis</dd></div>
                    <div class="checkout-grand-total"><dt>Total final</dt><dd>${{ number_format($total, 2, ',', '.') }}</dd></div>
                </dl>

                <button class="checkout-submit" type="submit" form="checkout-form">
                    <i class="bi bi-lock-fill" aria-hidden="true"></i> Confirmar compra
                </button>
                <a class="checkout-back" href="{{ route('store.carrito') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Regresar al carrito</a>
                <p class="checkout-safe-note"><i class="bi bi-shield-check" aria-hidden="true"></i> Tu compra se confirma con los precios y existencias actuales.</p>
            </aside>
        </div>
    @else
        <section class="checkout-confirmation">
            <div class="checkout-confirmation-icon"><i class="bi bi-check2" aria-hidden="true"></i></div>
            <p class="checkout-eyebrow">GRACIAS POR ELEGIR DELUXE STORE</p>
            <h1>¡Tu pedido está confirmado!</h1>
            <p class="checkout-order-number">Pedido <strong>{{ $order->numero_pedido }}</strong></p>
            <span class="checkout-status">{{ $order->estado }}</span>

            <div class="checkout-confirmation-card">
                <h2>Resumen del pedido</h2>
                @foreach($order->details as $detail)
                    <article class="checkout-product">
                        <img class="checkout-product-image" src="{{ $detail->product?->image_url ?? asset('assets/images/store/imagen-referencia.svg') }}" alt="{{ $detail->nombre_producto }}">
                        <div class="checkout-product-info">
                            <h3>{{ $detail->nombre_producto }}</h3>
                            <p class="checkout-product-meta">SKU: {{ $detail->codigo_sku }}</p>
                            <p class="checkout-product-quantity">{{ $detail->cantidad }} × ${{ number_format((float) $detail->precio_unitario, 2, ',', '.') }}</p>
                            <div class="checkout-product-price"><span>${{ number_format((float) $detail->subtotal, 2, ',', '.') }}</span></div>
                        </div>
                    </article>
                @endforeach
                <dl class="checkout-totals">
                    <div><dt>Método de pago</dt><dd>{{ $order->metodo_pago }}</dd></div>
                    <div><dt>Fecha</dt><dd>{{ $order->fecha_pedido?->format('d/m/Y H:i') }}</dd></div>
                    <div class="checkout-grand-total"><dt>Total</dt><dd>${{ number_format((float) $order->total, 2, ',', '.') }}</dd></div>
                </dl>
            </div>
            <div class="checkout-confirmation-actions">
                <a class="checkout-submit" href="{{ route('orders.show', $order) }}">Consultar pedido</a>
                <a class="checkout-back" href="{{ route('store.catalogo') }}">Regresar a la tienda</a>
            </div>
        </section>
    @endif
</main>
@endsection
