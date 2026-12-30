<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Http;

use App\Modules\Inventory\Contracts\LowStock;
use App\Modules\Ordering\Application\DemoCheckout;
use App\Modules\Ordering\Application\DemoDelivery;
use App\Modules\Ordering\Application\DemoFulfilment;
use App\Modules\Ordering\Application\DemoReturns;
use App\Modules\Ordering\Domain\Fulfilment;
use App\Modules\Vendors\Contracts\VendorContext;
use App\Modules\Vendors\Contracts\VendorOrderAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class VendorOrdersController
{
    public function __construct(private readonly DemoFulfilment $fulfilment, private readonly DemoReturns $returns, private readonly DemoDelivery $delivery) {}

    public function handleReturn(Request $request, DemoReturns $returns): JsonResponse
    {
        abort_unless(DemoCheckout::enabled(), 404);
        $context = $request->attributes->get(VendorContext::class);
        abort_unless($context instanceof VendorContext, 403);
        $returns->apply($context, $request->validate(['token' => 'required|string|max:2048', 'status' => 'required|in:approved,rejected,closed', 'reason' => 'required_if:status,rejected|nullable|string|max:500', 'received' => 'required_if:status,closed|integer|min:1|max:20', 'resellable' => 'required_if:status,closed|integer|min:0|max:20']));

        return response()->json(['updated' => true]);
    }

    public function transition(Request $request): JsonResponse
    {
        abort_unless(DemoCheckout::enabled(), 404);
        $context = $request->attributes->get(VendorContext::class);
        abort_unless($context instanceof VendorContext, 403);
        $data = $request->validate([
            'token' => 'required|string|max:2048',
            'status' => 'required|in:processing,shipped,delivered,cancelled',
            'carrier' => 'required_if:status,shipped|nullable|string|max:80',
            'tracking' => 'required_if:status,shipped|nullable|string|max:100',
            'reason' => 'required_if:status,cancelled|nullable|string|max:500',
        ]);
        if ($data['status'] === 'delivered') {
            $this->delivery->confirm($data['token'], $context);

            return response()->json(['updated' => true]);
        }
        $this->fulfilment->apply($context, $data['token'], Fulfilment::from($data['status']), $data['carrier'] ?? null, $data['tracking'] ?? null, $data['reason'] ?? null);

        return response()->json(['updated' => true]);
    }

    public function __invoke(Request $request, VendorOrderAccess $access, LowStock $lowStock): Response
    {
        abort_unless(DemoCheckout::enabled(), 404);
        $context = $request->attributes->get(VendorContext::class);
        abort_unless($context instanceof VendorContext, 403);
        $dashboard = $request->routeIs('*.vendor.dashboard');
        $filters = $dashboard ? [] : $request->validate([
            'returns' => 'nullable|string|in:requested,approved',
            'status' => 'nullable|prohibits:returns|in:pending_payment,awaiting_fulfilment,processing,shipped,delivered,cancelled',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d'.($request->filled('from') ? '|after_or_equal:from' : ''),
            'page' => 'nullable|integer|min:1|max:100000',
        ]);
        unset($filters['page']);

        $props = DB::transaction(function () use ($context, $access, $dashboard, $filters, $lowStock): array {
            $store = $access->authorize($context);
            $query = DB::table('demo_vendor_orders as v')->where('v.vendor_id', $context->vendorId);
            $counts = (clone $query)->groupBy('v.status')->selectRaw('v.status, COUNT(*) AS quantity')->pluck('quantity', 'status');
            $queues = array_filter(['requested' => $store['decide'], 'approved' => $store['receive']]);
            $queue = $filters['returns'] ?? null;
            abort_if($queue !== null && ! isset($queues[$queue]), 403);

            $returns = DB::table('demo_returns')->where('vendor_id', $context->vendorId);
            $totals = (clone $returns)->whereIn('status', array_keys($queues))
                ->groupBy('status')->selectRaw('status, COUNT(DISTINCT order_id) AS quantity')
                ->pluck('quantity', 'status');
            $returnCounts = array_fill_keys(array_keys($queues), 0);
            foreach ($totals as $state => $quantity) {
                $returnCounts[$state] = (int) $quantity;
            }
            if ($queue !== null) {
                $waiting = $returns->where('status', $queue)->groupBy('order_id')
                    ->selectRaw('order_id, MIN(updated_at) AS waiting_since');
                $query->joinSub($waiting, 'waiting', 'waiting.order_id', '=', 'v.order_id')
                    ->orderBy('waiting.waiting_since');
            }
            $query->join('demo_orders as g', 'g.id', '=', 'v.order_id')
                ->orderByDesc('g.created_at')->orderByDesc('v.order_id');
            if (! empty($filters['status'])) {
                $query->where('v.status', $filters['status']);
            }
            foreach (['from', 'to'] as $bound) {
                if (! empty($filters[$bound])) {
                    $date = Carbon::parse($filters[$bound], 'Asia/Kuala_Lumpur')->startOfDay();
                    if ($bound === 'to') {
                        $date->addDay();
                    }
                    $query->where('g.created_at', $bound === 'from' ? '>=' : '<', $date->setTimezone(config('app.timezone')));
                }
            }
            $columns = ['v.order_id', 'v.status', 'v.snapshot', 'g.created_at'];
            if ($store['fulfil'] && ! $dashboard) {
                $columns[] = 'g.address';
            }
            $rows = $query->simplePaginate($dashboard ? 5 : 12, $columns, 'page', $dashboard ? 1 : null)->appends($filters);
            $orders = [];
            foreach ($rows->items() as $row) {
                $snapshot = json_decode($row->snapshot, true, 512, JSON_THROW_ON_ERROR);
                $orders[] = [
                    'reference' => strtoupper(substr(hash_hmac('sha256', $context->vendorId.':'.$row->order_id, config('app.key')), 0, 12)),
                    'placed' => Carbon::parse($row->created_at)->toIso8601String(),
                    'status' => $row->status,
                    ...($dashboard ? [] : $this->returns->present($row->order_id, $context->vendorId, $row->status, $snapshot, $store)),
                    ...$this->delivery->presentation($row->order_id, $context->vendorId, $row->status, 'vendor', ! $dashboard && $store['fulfil']),
                    ...$this->fulfilment->details($row->order_id, $context->vendorId, $row->status),
                    'token' => ! $dashboard && $store['fulfil'] && in_array($row->status, ['awaiting_fulfilment', 'processing'], true)
                        ? $this->fulfilment->token($context->vendorId, $row->order_id, $row->status) : null,
                    'canCancel' => $store['cancel'],
                    'address' => in_array($row->status, ['awaiting_fulfilment', 'processing'], true) ? ($row->address ?? null) : null,
                    'lines' => $snapshot['lines'],
                    'goods' => $snapshot['goods'],
                    'shipping' => $snapshot['fee'],
                    'total' => $snapshot['goods'] + $snapshot['fee'],
                ];
            }

            return [
                ...($dashboard && $store['stock'] ? ['lowStockCount' => $lowStock->count($context)] : []),
                'shop' => $store['name'], 'canAdjustStock' => $store['stock'], 'canViewProducts' => $store['products'],
                'dashboard' => $dashboard, 'counts' => $counts, 'returnCounts' => $returnCounts, 'orders' => $orders, 'filters' => $filters,
                'previous' => $rows->previousPageUrl(), 'next' => $rows->nextPageUrl(),
            ];
        }, 3);

        return Inertia::render('Vendor/Orders', $props);
    }
}
