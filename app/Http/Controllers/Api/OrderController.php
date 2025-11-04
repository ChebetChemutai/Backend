<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class OrderController extends Controller
{
    public function index()
    {
        // Only fetch orders belonging to the authenticated user
        return response()->json(
            Order::with('items.product')->where('user_id', Auth::id())->get()
        );
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'items' => 'required|array',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        $productIds = collect($validated['items'])->pluck('product_id')->unique();

        DB::beginTransaction();
        try {
            // Lock the products to prevent overselling
            $products = Product::whereIn('id', $productIds)->lockForUpdate()->get()->keyBy('id');

            // Check stock
            foreach ($validated['items'] as $item) {
                $product = $products->get($item['product_id']);
                if (!$product || $product->stock < $item['quantity']) {
                    DB::rollBack();
                    $productName = $product ? $product->name : 'Product not found';
                    return response()->json([
                        'error' => "Insufficient stock for product ID {$item['product_id']} ({$productName}). Available: " . ($product ? $product->stock : 0)
                    ], Response::HTTP_BAD_REQUEST);
                }
            }

            // Create order
            $order = Order::create([
                'user_id' => Auth::id(),
                'total_amount' => 0,
                'status' => 'pending',
            ]);

            $total = 0;

            foreach ($validated['items'] as $item) {
                $product = $products->get($item['product_id']);
                $quantity = $item['quantity'];

                // Deduct stock
                $product->decrement('stock', $quantity);

                // Create order item
                $order->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'price' => $product->price,
                ]);

                $total += $product->price * $quantity;
            }

            $order->update(['total_amount' => $total]);
            DB::commit();

            return response()->json($order->load('items.product'), Response::HTTP_CREATED);

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error("Order creation failed: " . $e->getMessage());
            return response()->json(['error' => 'Order processing failed.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    // ✅ Get single order by ID
    public function show($id)
    {
        $order = Order::with('items.product')
            ->where('user_id', Auth::id())
            ->find($id);

        if (!$order) {
            return response()->json(['error' => 'Order not found'], Response::HTTP_NOT_FOUND);
        }

        return response()->json($order, Response::HTTP_OK);
    }

    // ✅ Delete order and restore product stock
    public function destroy($id)
    {
        $order = Order::with('items')->where('user_id', Auth::id())->find($id);

        if (!$order) {
            return response()->json(['error' => 'Order not found'], Response::HTTP_NOT_FOUND);
        }

        DB::beginTransaction();
        try {
            // Restore stock for each product in the order
            foreach ($order->items as $item) {
                $product = Product::find($item->product_id);
                if ($product) {
                    $product->increment('stock', $item->quantity);
                }
            }

            $order->items()->delete();
            $order->delete();

            DB::commit();

            return response()->json(['message' => 'Order deleted successfully and stock restored'], Response::HTTP_OK);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error("Order deletion failed: " . $e->getMessage());
            return response()->json(['error' => 'Failed to delete order'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
