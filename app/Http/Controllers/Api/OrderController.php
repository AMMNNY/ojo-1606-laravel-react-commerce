<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\OrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class OrderController extends Controller
{
    private const RELATIONS = ['user', 'items.product'];

    public function index(Request $request): AnonymousResourceCollection
    {
        $records = Order::with(self::RELATIONS)->orderByDesc('id')->paginate($this->perPage($request))->withQueryString();

        return OrderResource::collection($records);
    }

    public function store(OrderRequest $request): OrderResource
    {
        $order = Order::create($request->validated());

        return new OrderResource($order->load(self::RELATIONS));
    }

    public function show(Order $order): OrderResource
    {
        return new OrderResource($order->load(self::RELATIONS));
    }

    public function update(OrderRequest $request, Order $order): OrderResource
    {
        $order->update($request->validated());

        return new OrderResource($order->load(self::RELATIONS));
    }

    public function destroy(Order $order): Response
    {
        $order->delete();

        return response()->noContent();
    }
}
