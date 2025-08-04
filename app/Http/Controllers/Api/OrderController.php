<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\StoreOrderRequest;
use Illuminate\Support\Facades\DB;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Jobs\NotifyOrderCreated;
use Illuminate\Support\Facades\Cache;

class OrderController extends Controller
{
    /**
     * Store a newly created order in storage.
     * @param  \App\Http\Requests\StoreOrderRequest  $request
     * @return \Illuminate\Http\JsonResponse
     */ 
        /**
     * @OA\Post(
     *     path="/api/orders",
     *     summary="Create a new order",
     *     tags={"Orders"},
     *     security={{"sanctum":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"items"},
     *             @OA\Property(
     *                 property="items",
     *                 type="array",
     *                 @OA\Items(
     *                     type="object",
     *                     required={"product_id", "quantity"},
     *                     @OA\Property(property="product_id", type="integer", example=1),
     *                     @OA\Property(property="quantity", type="integer", example=2)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Order created successfully",
     *         @OA\JsonContent(ref="#/components/schemas/Order")
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Validation error"
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized"
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error"
     *     )
     * )
     */
    public function store(StoreOrderRequest $request)
    {
        $validated = $request->validated();

        DB::beginTransaction();
        try {
            //$shipping = Address::create([...]);
            //$billing = Address::create([...]);

            $order = Order::create([
                'user_id' => auth()->id(),
                //'shipping_address_id' => $shipping->id,
                'shipping_address_id' => 1,
                //'billing_address_id' => $billing->id,
                'billing_address_id' => 1,
                'total' => 0, // se calcula abajo
            ]);

            $total = 0;
            foreach ($validated['items'] as $item) {
                $product = Product::findOrFail($item['product_id']);
                $price = $product->price;
                $total += $price * $item['quantity'];

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'price' => $price,
                ]);
            }

            $order->update(['total' => $total]);

            // Clear cache if needed
            //Cache::forget("orders_user_{$user->id}");
            /*
            Clear cache for specific order
            This should go in the update method instead of in the store
            */
            //Cache::forget("order_{$order->id}");

            // Dispatch job
            NotifyOrderCreated::dispatch($order);

            DB::commit();

            return response()->json($order->load('items'), 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Display a listing of the orders.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    /**
     * @OA\Get(
     *     path="/api/orders",
     *     summary="List orders for the authenticated user",
     *     tags={"Orders"},
     *     security={{"sanctum":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="List of orders",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(ref="#/components/schemas/Order")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized"
     *     )
     * )
     */
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        // Cache key per user
        $cacheKey = "orders_user_{$userId}";

        $orders = Cache::remember($cacheKey, now()->addMinutes(5), function () use ($userId) {
            return Order::where('user_id', $userId)
                        //->with('items')
                        ->get();
        });

        return response()->json($orders);
    }

    /**
     * Display the specified order.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Order  $order
     * @return \Illuminate\Http\JsonResponse
     */
    /**
     * @OA\Get(
     *     path="/api/orders/{order}",
     *     summary="Get details of a specific order",
     *     tags={"Orders"},
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="order",
     *         in="path",
     *         required=true,
     *         description="ID of the order",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Order details",
     *         @OA\JsonContent(ref="#/components/schemas/Order")
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized"
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Forbidden"
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Order not found"
     *     )
     * )
     */
    public function show(Request $request, Order $order)
    {
        // Ensure the user owns the order
        $this->authorize('view', $order);

        $cacheKey = "order_{$order->id}";

        $order = Cache::remember($cacheKey, now()->addMinutes(10), function () use ($order) {
            return $order->load('items'); // eager load items if needed
        });

        return response()->json($order);
    }
}
