<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $lineTotal = DB::raw('quantity * unit_price_cents');

        $latestOrders = Order::query()
            ->with('user:id,name')
            ->withSum('items as total_cents', $lineTotal)
            ->latest()
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn (Order $order) => [
                'id' => $order->id,
                'customer_name' => $order->user->name,
                'status' => $order->status,
                'total' => Money::format((int) $order->total_cents),
                'created_at' => $order->created_at,
            ]);

        return response()->json(['data' => [
            'total_users' => User::count(),
            'total_categories' => Category::count(),
            'total_products' => Product::count(),
            'total_orders' => Order::count(),
            'total_revenue' => Money::format((int) OrderItem::sum($lineTotal)),
            'latest_orders' => $latestOrders,
        ]]);
    }
}
