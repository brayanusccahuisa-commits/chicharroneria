<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RestaurantController extends Controller
{
    public function index(): View
    {
        $products = Product::query()->orderBy('category')->orderBy('name')->get();
        $ordersToday = Order::query()->whereDate('created_at', today())->get(['total']);

        return view('dashboard', [
            'products' => $products,
            'activeProducts' => $products->where('is_active', true),
            'orders' => Order::query()->with('items')->latest()->take(8)->get(),
            'todayOrderCount' => $ordersToday->count(),
            'todayRevenue' => $ordersToday->sum('total'),
            'lowStockCount' => $products->where('is_active', true)->where('stock', '<=', 5)->count(),
        ]);
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'max:80'],
            'price' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
        ]);

        Product::query()->create($validated);

        return redirect()->route('dashboard')->with('status', 'Producto agregado al catálogo.');
    }

    public function updateStock(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
        ]);

        $product->update($validated);

        return redirect()->route('dashboard')->with('status', 'Existencias actualizadas.');
    }

    public function toggleAvailability(Product $product): RedirectResponse
    {
        $product->update(['is_active' => ! $product->is_active]);

        return redirect()->route('dashboard')->with('status', 'Disponibilidad del producto actualizada.');
    }

    public function storeOrder(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array'],
            'items.*' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'payment_method' => ['required', 'in:cash,card,transfer'],
        ]);

        $quantities = collect($validated['items'])
            ->map(fn ($quantity) => (int) $quantity)
            ->filter(fn ($quantity) => $quantity > 0);

        if ($quantities->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'Agrega al menos un producto a la venta.',
            ]);
        }

        DB::transaction(function () use ($quantities, $validated): void {
            $products = Product::query()
                ->whereIn('id', $quantities->keys())
                ->where('is_active', true)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($products->count() !== $quantities->count()) {
                throw ValidationException::withMessages([
                    'items' => 'Uno de los productos ya no está disponible.',
                ]);
            }

            $totalCents = 0;
            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId);

                if ($quantity > $product->stock) {
                    throw ValidationException::withMessages([
                        'items' => "No hay suficiente existencia de {$product->name}.",
                    ]);
                }

                $totalCents += (int) round((float) $product->price * 100) * $quantity;
            }

            $order = Order::query()->create([
                'total' => number_format($totalCents / 100, 2, '.', ''),
                'payment_method' => $validated['payment_method'],
            ]);

            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId);
                $unitPriceCents = (int) round((float) $product->price * 100);

                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => $product->price,
                    'quantity' => $quantity,
                    'subtotal' => number_format($unitPriceCents * $quantity / 100, 2, '.', ''),
                ]);

                $product->decrement('stock', $quantity);
            }
        });

        return redirect()->route('dashboard')->with('status', 'Venta registrada correctamente.');
    }
}