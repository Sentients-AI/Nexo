<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Http;

use App\Modules\Ordering\Application\DemoCheckout;
use App\Modules\Vendors\Contracts\VendorContext;
use App\Modules\Vendors\Contracts\VendorOrderAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class VendorOrdersController
{
    public function __invoke(Request $request, VendorOrderAccess $access): Response
    {
        abort_unless(DemoCheckout::enabled(), 404);
        $context = $request->attributes->get(VendorContext::class);
        abort_unless($context instanceof VendorContext, 403);
        $dashboard = $request->routeIs('*.vendor.dashboard');
        $filters = $dashboard ? [] : $request->validate([
            'status' => 'nullable|in:pending_payment,awaiting_fulfilment,cancelled',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d'.($request->filled('from') ? '|after_or_equal:from' : ''),
            'page' => 'nullable|integer|min:1|max:100000',
        ]);
        unset($filters['page']);

        $props = DB::transaction(function () use ($context, $access, $dashboard, $filters): array {
            $store = $access->authorize($context);
            $query = DB::table('demo_vendor_orders as v')->where('v.vendor_id', $context->vendorId);
            $counts = (clone $query)->groupBy('v.status')->selectRaw('v.status, COUNT(*) AS quantity')->pluck('quantity', 'status');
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
                    'address' => $row->status === 'awaiting_fulfilment' ? ($row->address ?? null) : null,
                    'lines' => $snapshot['lines'],
                    'goods' => $snapshot['goods'],
                    'shipping' => $snapshot['fee'],
                    'total' => $snapshot['goods'] + $snapshot['fee'],
                ];
            }

            return [
                'shop' => $store['name'], 'canViewProducts' => $store['products'],
                'dashboard' => $dashboard, 'counts' => $counts, 'orders' => $orders, 'filters' => $filters,
                'previous' => $rows->previousPageUrl(), 'next' => $rows->nextPageUrl(),
            ];
        }, 3);

        return Inertia::render('Vendor/Orders', $props);
    }
}
