<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application;

use App\Modules\Catalogue\Contracts\StockVariants;
use App\Modules\Inventory\Contracts\LowStock;
use App\Modules\Vendors\Contracts\VendorContext;
use App\Modules\Vendors\Contracts\VendorOrderAccess;
use App\Shared\Audit\Actor;
use App\Shared\Audit\AuditRecorder;
use App\Shared\DemoSimulator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class VendorStock
{
    public function __construct(private VendorOrderAccess $access, private StockVariants $variants, private AuditRecorder $audit) {}

    private function levels(int $vendor): Builder
    {
        return DB::table('stock_levels as s')->where('s.vendor_id', $vendor)
            ->joinSub($this->variants->forVendor($vendor), 'v', 'v.id', '=', 's.variant_id')
            ->select(['v.public_id as variant', 'v.sku', 's.on_hand', 's.reserved', 's.version', 's.low_stock_threshold as threshold'])->selectRaw('('.LowStock::PREDICATE.') as low');
    }

    /** @return array<string,mixed> */
    public function page(VendorContext $context, ?string $variant, int $page, string $sku, string $availability, string $movement): array
    {
        abort_unless(DemoSimulator::enabled(), 404);

        return DB::transaction(function () use ($context, $variant, $page, $sku, $availability, $movement): array {
            $access = $this->access->authorize($context);
            abort_unless($access['stock'], 403);
            $vendor = $context->vendorId;
            $props = ['sku' => $sku, 'availability' => $availability, 'shop' => $access['name'], 'products' => $access['products'], 'page' => $page, 'requestId' => (string) Str::uuid()];
            if ($variant === null) {
                $levels = $this->levels($vendor);
                if ($sku !== '') {
                    $levels->whereRaw('LOCATE(?, v.sku) > 0', [$sku]);
                }
                match ($availability) {
                    'low' => $levels->whereRaw(LowStock::PREDICATE),
                    'available' => $levels->whereColumn('s.on_hand', '>', 's.reserved'),
                    'reserved' => $levels->where('s.on_hand', '>', 0)->whereColumn('s.on_hand', 's.reserved'),
                    'empty' => $levels->where('s.on_hand', 0),
                    default => null,
                };
                $items = $levels->orderBy('v.sku')->orderBy('v.id')->simplePaginate(25, ['*'], 'page', $page);

                return $props + ['items' => $items->items(), 'more' => $items->hasMorePages()];
            }

            $item = $this->levels($vendor)->where('v.public_id', $variant)->addSelect('s.variant_id')->first();
            abort_if(! $item, 404);
            $manual = DB::table('demo_stock_adjustments')->where('vendor_id', $vendor)->where('variant_id', $item->variant_id)
                ->selectRaw('id, created_at, kind, delta, 0 as held, reason, 1 as manual');
            $orders = DB::table('demo_movements')->where('variant_id', $item->variant_id)
                ->selectRaw('id, created_at, action as kind, on_hand_delta as delta, reserved_delta as held, NULL as reason, 0 as manual');
            $journal = DB::query()->fromSub($manual->unionAll($orders), 'journal');
            $totals = (clone $journal)->selectRaw('SUM(delta) as goods, SUM(held) as held')->first();
            $opening = ['on_hand' => $item->on_hand - (int) $totals->goods, 'reserved' => $item->reserved - (int) $totals->held];
            // Opening balances always reconcile against the entire journal.
            if ($movement === 'returned') {
                $journal->where('kind', 'like', 'return-%');
            } elseif ($movement !== '') {
                $journal->where('kind', $movement);
            }
            $history = $journal->orderByDesc('created_at')->orderByDesc('manual')->orderByDesc('id')->simplePaginate(20, ['created_at', 'kind', 'delta', 'held', 'reason'], 'page', $page);
            unset($item->variant_id);

            return $props + ['movement' => $movement, 'item' => $item, 'opening' => $opening, 'history' => $history->items(), 'more' => $history->hasMorePages()];
        });
    }

    /** @return array{threshold:?int,conflict:bool} */
    public function threshold(VendorContext $context, string $variant, ?int $expected, ?int $threshold): array
    {
        abort_unless(DemoSimulator::enabled(), 404);
        abort_if($threshold !== null && ($threshold < 0 || $threshold > 4294967295), 422);

        return DB::transaction(function () use ($context, $variant, $expected, $threshold): array {
            abort_unless($this->access->authorize($context)['stock'], 403);
            $vendor = $context->vendorId;
            $row = $this->levels($vendor)->where('v.public_id', $variant)->addSelect('s.variant_id')->lockForUpdate()->first();
            abort_if(! $row, 404);
            if ($row->threshold !== $expected) {
                return ['threshold' => $row->threshold, 'conflict' => true];
            }
            if ($threshold !== $expected) {
                DB::table('stock_levels')->where('vendor_id', $vendor)->where('variant_id', $row->variant_id)
                    ->update(['low_stock_threshold' => $threshold]);
                $this->audit->record(Actor::user($context->userId), 'stock.threshold_changed', 'stock_level', $row->variant_id,
                    ['vendor_id' => $vendor, 'variant' => $variant, 'threshold' => $expected],
                    ['vendor_id' => $vendor, 'variant' => $variant, 'threshold' => $threshold]);
            }

            return ['threshold' => $threshold, 'conflict' => false];
        }, 3);
    }

    /** @return array<string,int|string> */
    public function adjust(VendorContext $context, string $variant, string $request, string $kind, int $quantity, string $reason, int $version): array
    {
        abort_unless(DemoSimulator::enabled(), 404);

        return DB::transaction(function () use ($context, $variant, $request, $kind, $quantity, $reason, $version): array {
            abort_unless($this->access->authorize($context)['stock'], 403);
            $vendor = $context->vendorId;
            $row = $this->levels($vendor)->where('v.public_id', $variant)->addSelect('s.variant_id')->lockForUpdate()->first();
            abort_if(! $row, 404);
            $prior = DB::table('demo_stock_adjustments')->where('vendor_id', $vendor)->where('request_id', $request)->lockForUpdate()->first();
            if ($prior) {
                $original = match ($prior->kind) {
                    'count' => $prior->result,
                    'damage' => -$prior->delta,
                    default => $prior->delta,
                };
                abort_unless($prior->variant_id === $row->variant_id && $prior->actor_id === $context->userId && $kind === $prior->kind && $reason === $prior->reason && $original === $quantity && $version === $prior->version, 409);

                return ['result' => $prior->result];
            }

            $current = ['on_hand' => $row->on_hand, 'reserved' => $row->reserved, 'version' => $row->version];
            if ($kind === 'count' && $version !== $row->version) {
                return ['error' => 'stale'] + $current;
            }
            $delta = match ($kind) {
                'receive' => $quantity > 0 ? $quantity : abort(422),
                'damage' => $quantity > 0 ? -$quantity : abort(422),
                'correction' => $quantity !== 0 ? $quantity : abort(422),
                'count' => $quantity - $row->on_hand,
                default => abort(422),
            };
            $result = $row->on_hand + $delta;
            if ($result < $row->reserved) {
                return ['error' => 'floor'] + $current;
            }
            abort_if($result > 4294967295 || trim($reason) === '', 422);
            $updated = DB::table('stock_levels')->where('vendor_id', $vendor)->where('variant_id', $row->variant_id)->where('version', $row->version)
                ->update(['on_hand' => $result, 'version' => $row->version + 1]);
            abort_if($updated !== 1, 409);
            $id = DB::table('demo_stock_adjustments')->insertGetId([
                'vendor_id' => $vendor, 'variant_id' => $row->variant_id, 'actor_id' => $context->userId, 'request_id' => $request,
                'kind' => $kind, 'reason' => $reason, 'delta' => $delta, 'previous' => $row->on_hand, 'result' => $result, 'version' => $version,
            ]);
            $this->audit->record(Actor::user($context->userId), 'stock.adjusted', 'demo_stock_adjustment', $id, $current,
                ['vendor_id' => $vendor, 'variant' => $variant, 'on_hand' => $result, 'reserved' => $row->reserved, 'version' => $row->version + 1, 'kind' => $kind, 'reason' => $reason]);

            return ['result' => $result];
        }, 3);
    }
}
