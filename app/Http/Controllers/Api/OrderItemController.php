<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\OrderItemRequest;
use App\Http\Resources\OrderItemResource;
use App\Models\OrderItem;
use App\Models\Product;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class OrderItemController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $items = OrderItem::with('product')->orderByDesc('id')->paginate($this->perPage($request))->withQueryString();

        return OrderItemResource::collection($items);
    }

    public function store(OrderItemRequest $request): OrderItemResource
    {
        $attributes = $this->attributes($request->validated());
        $item = OrderItem::create($attributes);

        return new OrderItemResource($item->load('product'));
    }

    public function show(OrderItem $orderItem): OrderItemResource
    {
        return new OrderItemResource($orderItem->load('product'));
    }

    public function update(OrderItemRequest $request, OrderItem $orderItem): OrderItemResource
    {
        $item = DB::transaction(function () use ($request, $orderItem) {
            $item = OrderItem::query()->lockForUpdate()->findOrFail($orderItem->id);
            $item->update($this->attributes($request->validated(), $item));

            return $item;
        });

        return new OrderItemResource($item->load('product'));
    }

    public function destroy(OrderItem $orderItem): Response
    {
        $orderItem->delete();

        return response()->noContent();
    }

    private function attributes(array $attributes, ?OrderItem $item = null): array
    {
        if (array_key_exists('unit_price', $attributes)) {
            $attributes['unit_price_cents'] = Money::toCents($attributes['unit_price']);
            unset($attributes['unit_price']);
        } elseif (isset($attributes['product_id']) && (int) $attributes['product_id'] !== $item?->product_id) {
            $attributes['unit_price_cents'] = Product::findOrFail($attributes['product_id'])->price_cents;
        }

        return $attributes;
    }
}
