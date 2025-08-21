<?php

namespace App\Http\Controllers;

use App\Models\Orders;
use App\Models\OrderItems;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return inertia('Auth/Login', [
            ]);
        }
        $request->validate([
            'payment_method' => 'required|string',
            'requested_delivery_date' => 'required|date|after_or_equal:today',
            'custom_order' => 'nullable|string',
            'payment_proof' => 'required|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'cart_items' => 'required|array',
            'cart_items.*.product_id' => 'required|exists:products,id',
            'cart_items.*.quantity' => 'required|integer|min:1',
            'cart_items.*.price' => 'required|numeric|min:0',
        ]);


        $total_price = collect($request->cart_items)->sum(function ($item) {
            return $item['price'] * $item['quantity'];
        });

        // Buat order baru
        $order = Orders::create([
            'user_id' => $user->id,
            'payment_method' => $request->payment_method,
            'custom_order' => $request->custom_order,
            'status' => 'new',
            'total_price' => $total_price,
            'order_date' => now(),
            'requested_delivery_date' => $request->requested_delivery_date,
            'payment_proof' => $request->file('payment_proof')->store('payment_proofs', 'public'),
        ]);

        foreach ($request->cart_items as $item) {
            OrderItems::create([
                'order_id' => $order->id,
                'product_id' => $item['product_id'],
                'quantity' => $item['quantity'],
                'price' => $item['price'],
                'subtotal' => $item['price'] * $item['quantity'],
            ]);
        }

        session()->forget('cart');

        return response()->json([
            'message' => 'Order successfully created',
            'order_id' => $order->id,
        ], 201);
    }

    public function getOrderHistory()
    {
        $user = Auth::user();
        if (!$user) {
            return inertia('Auth/Login', [
            ]);
        }

        $orders = Orders::where('user_id', $user->id)
            ->orderBy('order_date', 'desc')
            ->with('orderItems.product')
            ->get();

        return response()->json($orders);
    }
}
