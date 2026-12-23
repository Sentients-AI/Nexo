<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Http;

use App\Modules\Ordering\Application\DemoCheckout;
use App\Modules\Ordering\Application\DemoDelivery;
use App\Modules\Ordering\Application\DemoFulfilment;
use App\Modules\Ordering\Application\DemoReturns;
use App\Modules\Ordering\Domain\Fulfilment;
use App\Modules\Ordering\Domain\ReturnState;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

final class DemoController
{
    private function customer(Request $request): int
    {
        abort_unless(DemoCheckout::enabled(), 404);
        $user = $request->user('web');
        abort_if($request->user('staff') || ! $user?->hasVerifiedEmail() || $user->getAttribute('platform_role') !== null, 403);

        return (int) $user->getAuthIdentifier();
    }

    public function place(Request $request, DemoCheckout $service): JsonResponse
    {
        $user = $this->customer($request);
        $data = $request->validate(['address' => 'required|integer|min:1', 'key' => 'required|uuid', 'token' => 'required|string|size:64']);
        $id = $service->place($user, (int) $data['address'], $data['key'], $data['token']);

        return response()->json(['id' => $id]);
    }

    public function pay(Request $request, string $order, DemoCheckout $service): JsonResponse
    {
        $user = $this->customer($request);
        $data = $request->validate(['attempt' => 'required|uuid', 'scenario' => 'required|in:approve,decline,offline,wait,fail,cancel']);
        $service->pay($user, $order, $data['attempt'], $data['scenario']);

        return response()->json(['id' => $order]);
    }

    public function cancelStore(Request $request, DemoFulfilment $fulfilment): JsonResponse
    {
        $buyer = $this->customer($request);
        $data = $request->validate(['token' => 'required|string|max:2048', 'reason' => 'required|string|max:500']);
        $id = $fulfilment->cancelByBuyer($buyer, $data['token'], $data['reason']);

        return response()->json(['id' => $id]);
    }

    public function delivery(Request $request, DemoDelivery $delivery): JsonResponse
    {
        $buyer = $this->customer($request);
        $data = $request->validate(['token' => 'required|string|max:2048']);
        $delivery->confirm($data['token'], $buyer);

        return response()->json(['updated' => true]);
    }

    public function requestReturn(Request $request, DemoReturns $returns): JsonResponse
    {
        $buyer = $this->customer($request);
        $returns->apply($buyer, $request->validate(['token' => 'required|string|max:2048', 'qty' => 'required|integer|min:1|max:20', 'reason' => 'required|string|max:500']));

        return response()->json(['updated' => true]);
    }

    public function orders(Request $request, DemoReturns $returns, DemoFulfilment $fulfilment, DemoDelivery $delivery): Response
    {
        $user = $this->customer($request);
        $filters = $request->validate([
            'returns' => 'nullable|string|in:open,resolved',
            'page' => 'nullable|integer|min:1|max:100000',
        ]);
        $filter = $filters['returns'] ?? null;
        $query = DB::table('demo_orders')->where('user_id', $user);
        if ($filter !== null) {
            $states = $filter === 'open'
                ? [ReturnState::Requested->value, ReturnState::Approved->value]
                : [ReturnState::Rejected->value, ReturnState::Closed->value];
            $query->whereExists(DB::table('demo_returns')->select('order_id')
                ->whereColumn('demo_returns.order_id', 'demo_orders.id')
                ->whereIn('status', $states));
        }
        $orders = $query->latest()->orderByDesc('id')
            ->paginate(10, ['id', 'status', 'total', 'address', 'expires_at', 'created_at'])
            ->appends(['returns' => $filter]);
        foreach ($orders as $order) {
            $order->created_at = Carbon::parse($order->created_at)->toIso8601String();
            $order->attempt = (string) Str::uuid();
            $order->expires_at = Carbon::parse($order->expires_at)->toIso8601String();
            $order->stores = DB::table('demo_vendor_orders')->where('order_id', $order->id)->get()->map(static fn ($store) => [
                ...($snapshot = json_decode($store->snapshot, true, 512, JSON_THROW_ON_ERROR)),
                ...$returns->present($order->id, $store->vendor_id, $store->status, $snapshot),
                'status' => $store->status,
                'cancelToken' => $order->status === 'paid' && $store->status === Fulfilment::Awaiting->value
                    ? $fulfilment->buyerToken($order->id, $store->vendor_id) : null,
                ...$delivery->presentation($order->id, $store->vendor_id, $store->status, 'buyer'),
                ...$fulfilment->details($order->id, $store->vendor_id, $store->status),
            ]);
        }

        return Inertia::render('Storefront/Orders', ['returnFilter' => $filter, 'orders' => $orders->items(), 'previous' => $orders->previousPageUrl(), 'next' => $orders->nextPageUrl()]);
    }
}
