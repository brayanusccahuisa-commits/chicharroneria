<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Chicharronería | Punto de venta</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="{{ route('dashboard') }}" aria-label="Chicharronería, inicio">
            <span class="brand-mark">CH</span>
            <span class="brand-copy"><strong>Chicharronería</strong><small>Panel del local</small></span>
        </a>
        <p class="nav-label">OPERACIÓN</p>
        <nav class="main-nav" aria-label="Navegación principal">
            <a class="nav-link is-current" href="#venta"><span class="nav-icon">$</span> Punto de venta</a>
            <a class="nav-link" href="#inventario"><span class="nav-icon">+</span> Productos e inventario</a>
            <a class="nav-link" href="#historial"><span class="nav-icon">≡</span> Historial de ventas</a>
        </nav>
        <div class="sidebar-bottom">
            <span class="online-dot"></span>
            <span><strong>Local abierto</strong><small>Operación local</small></span>
        </div>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <div><p class="eyebrow">RESUMEN DEL LOCAL</p><h1>Punto de venta</h1></div>
            <div class="operator"><span class="operator-avatar">OP</span><span><strong>Operador</strong><small>{{ now()->format('d/m/Y') }}</small></span></div>
        </header>

        @if (session('status'))
            <div class="notice notice-success" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="notice notice-error" role="alert"><strong>No se pudo completar la operación.</strong><span>{{ $errors->first() }}</span></div>
        @endif

        <section class="metrics" aria-label="Resumen de hoy">
            <article class="metric metric-revenue"><span class="metric-label">Ventas de hoy</span><strong>{{ number_format((float) $todayRevenue, 2) }}</strong><span class="metric-foot">{{ $todayOrderCount }} {{ $todayOrderCount === 1 ? 'venta' : 'ventas' }} registradas</span></article>
            <article class="metric"><span class="metric-label">Productos activos</span><strong>{{ $activeProducts->count() }}</strong><span class="metric-foot">En el catálogo</span></article>
            <article class="metric"><span class="metric-label">Por reponer</span><strong>{{ $lowStockCount }}</strong><span class="metric-foot">Cinco unidades o menos</span></article>
        </section>

        <div class="work-area">
            <section class="panel sales-panel" id="venta">
                <div class="section-heading"><div><p class="eyebrow">CAJA</p><h2>Nueva venta</h2></div><span class="live-tag"><span></span> Lista para cobrar</span></div>
                <form action="{{ route('orders.store') }}" method="post" data-order-form>
                    @csrf
                    <div class="product-list">
                        @forelse ($activeProducts as $product)
                            <label class="sale-row {{ $product->stock < 1 ? 'is-out' : '' }}">
                                <span class="product-initial" aria-hidden="true">{{ mb_substr($product->name, 0, 1) }}</span>
                                <span class="sale-product-name"><strong>{{ $product->name }}</strong><small>{{ $product->category }} · {{ $product->stock }} disp.</small></span>
                                <span class="sale-price">{{ number_format((float) $product->price, 2) }}</span>
                                <span class="quantity-wrap"><span class="sr-only">Cantidad de {{ $product->name }}</span><input type="number" name="items[{{ $product->id }}]" min="0" max="{{ $product->stock }}" value="0" inputmode="numeric" data-order-quantity data-price="{{ $product->price }}" aria-label="Cantidad de {{ $product->name }}" {{ $product->stock < 1 ? 'disabled' : '' }}></span>
                            </label>
                        @empty
                            <div class="empty-state"><span class="empty-mark">+</span><strong>Aún no hay productos activos</strong><p>Agrega productos al catálogo para empezar a registrar ventas.</p><a href="#inventario">Ir a productos</a></div>
                        @endforelse
                    </div>
                    <div class="sale-controls">
                        <label class="field payment-field"><span>Forma de pago</span><select name="payment_method" required><option value="cash">Efectivo</option><option value="card">Tarjeta</option><option value="transfer">Transferencia</option></select></label>
                        <div class="total-block"><span>Total de la venta</span><strong data-order-total>0.00</strong></div>
                    </div>
                    <button class="button button-primary submit-sale" type="submit">Registrar venta <span aria-hidden="true">→</span></button>
                </form>
            </section>

            <section class="panel inventory-panel" id="inventario">
                <div class="section-heading"><div><p class="eyebrow">CATÁLOGO</p><h2>Productos e inventario</h2></div><span class="count-tag">{{ $products->count() }} productos</span></div>
                <form class="add-product-form" action="{{ route('products.store') }}" method="post">
                    @csrf
                    <div class="field-grid">
                        <label class="field field-wide"><span>Nombre del producto</span><input name="name" type="text" maxlength="120" placeholder="Ej. Chicharrón familiar" value="{{ old('name') }}" required></label>
                        <label class="field"><span>Categoría</span><input name="category" type="text" maxlength="80" placeholder="Chicharrones" value="{{ old('category', 'Chicharrones') }}" required></label>
                        <label class="field"><span>Precio · moneda local</span><input name="price" type="number" min="0.01" step="0.01" placeholder="0.00" value="{{ old('price') }}" required></label>
                        <label class="field"><span>Existencias iniciales</span><input name="stock" type="number" min="0" step="1" placeholder="0" value="{{ old('stock', 0) }}" required></label>
                    </div>
                    <button class="button button-secondary" type="submit"><span aria-hidden="true">+</span> Agregar producto</button>
                </form>
                <div class="inventory-list" role="table" aria-label="Inventario de productos">
                    <div class="inventory-header" role="row"><span>Producto</span><span>Precio</span><span>Existencias</span><span>Estado</span></div>
                    @forelse ($products as $product)
                        <div class="inventory-row" role="row">
                            <span class="inventory-name"><strong>{{ $product->name }}</strong><small>{{ $product->category }}</small></span>
                            <span>{{ number_format((float) $product->price, 2) }}</span>
                            <form class="stock-form" action="{{ route('products.stock', $product) }}" method="post">
                                @csrf @method('PATCH')
                                <label class="sr-only" for="stock-{{ $product->id }}">Existencias de {{ $product->name }}</label>
                                <input id="stock-{{ $product->id }}" type="number" name="stock" min="0" step="1" value="{{ $product->stock }}" required>
                                <button class="icon-button" type="submit" title="Guardar existencias" aria-label="Guardar existencias de {{ $product->name }}">↵</button>
                            </form>
                            <form action="{{ route('products.availability', $product) }}" method="post">@csrf @method('PATCH')<button class="status-button {{ $product->is_active ? 'status-active' : 'status-paused' }}" type="submit">{{ $product->is_active ? 'Activo' : 'Pausado' }}</button></form>
                        </div>
                    @empty
                        <p class="inventory-empty">El catálogo está vacío. Agrega el primer producto arriba.</p>
                    @endforelse
                </div>
            </section>
        </div>

        <section class="history-section" id="historial">
            <div class="section-heading history-heading"><div><p class="eyebrow">MOVIMIENTOS</p><h2>Ventas recientes</h2></div><span class="count-tag">Últimas 8</span></div>
            <div class="history-table">
                <div class="history-header"><span>Venta</span><span>Detalle</span><span>Pago</span><span>Total</span><span>Hora</span></div>
                @forelse ($orders as $order)
                    <div class="history-row"><strong>#{{ $order->id }}</strong><span class="history-items">{{ $order->items->map(fn ($item) => $item->quantity.' × '.$item->product_name)->join(', ') }}</span><span>{{ ['cash' => 'Efectivo', 'card' => 'Tarjeta', 'transfer' => 'Transferencia'][$order->payment_method] ?? $order->payment_method }}</span><strong>{{ number_format((float) $order->total, 2) }}</strong><time datetime="{{ $order->created_at->toIso8601String() }}">{{ $order->created_at->format('H:i') }}</time></div>
                @empty
                    <div class="history-empty">Las ventas que registres aparecerán aquí.</div>
                @endforelse
            </div>
        </section>
        <footer class="page-footer">Chicharronería <span>·</span> Operación diaria</footer>
    </main>
</div>
</body>
</html>