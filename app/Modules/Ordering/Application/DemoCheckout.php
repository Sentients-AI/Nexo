<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application;

use App\Modules\Catalogue\Contracts\CartVariants;
use App\Modules\Identity\Contracts\CheckoutAddresses;
use App\Modules\Inventory\Contracts\DemoHolds;
use App\Modules\Ordering\Domain\CartState;
use App\Modules\Ordering\Domain\DemoState;
use App\Modules\Payments\Contracts\DemoProvider;
use App\Modules\Shipping\Contracts\DemoShipping;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

final readonly class DemoCheckout
{
    public function __construct(private CheckoutAddresses $addresses, private CartVariants $catalogue, private DemoShipping $shipping, private DemoHolds $holds, private DemoProvider $provider) {}

    public static function enabled(): bool
    {
        return config('cart.simulator') === true && ((app()->environment('demo') && DB::getDefaultConnection() === 'mariadb') || (app()->runningUnitTests() && DB::getDefaultConnection() === 'mysql'));
    }

    /** @return array<string,mixed> */
    public function quote(int $user, int $address, bool $lock = false): array
    {
        abort_unless(self::enabled(), 404);
        if ($lock) {
            $this->addresses->lockAddress($user, $address);
        }
        $q = DB::table('carts')->where('user_id', $user)->where('status', 'active');
        $cart = ($lock ? $q->lockForUpdate() : $q)->first();
        abort_unless($cart !== null, 409);
        $query = DB::table('cart_lines')->where('cart_id', $cart->id)->orderBy('variant_id');
        $lines = ($lock ? $query->lockForUpdate() : $query)->get();
        abort_if($lines->isEmpty(), 409);
        if ($lock) {
            foreach ($lines as $line) {
                $this->catalogue->lock($line->variant_id);
            }
        }
        $target = collect($this->addresses->forCustomer($user))->firstWhere('id', (string) $address);
        abort_unless($target !== null, 409);
        $vendors = [];
        foreach ($lines as $line) {
            $item = $this->catalogue->find($line->variant_id);
            abort_if(! $item || $item->price !== $line->price_minor || $line->qty > config('cart.limit'), 409);
            $id = $item->vendor;
            $vendors[$id] ??= ['shop' => $item->shop, 'goods' => 0, 'lines' => []];
            $vendors[$id]['goods'] += $line->qty * $item->price;
            $vendors[$id]['lines'][] = ['sku' => $item->sku, 'title' => $item->title, 'variant' => $item->variant, 'price' => $item->price, 'qty' => $line->qty];
        }
        $total = 0;
        $ready = true;
        foreach ($vendors as $id => $vendor) {
            $fee = $this->shipping->quote($id, $target['zone'], $vendor['goods'], $lock);
            $vendors[$id]['fee'] = $fee;
            if ($fee === null) {
                $ready = false;
            }
            $total += $vendor['goods'] + ($fee ?? 0);
        }
        $token = hash_hmac('sha256', json_encode([$cart->id, $target, $vendors], JSON_THROW_ON_ERROR), config('app.key'));

        return compact('vendors', 'total', 'ready', 'token') + ['address' => $target['label'], 'cart' => $cart->id];
    }

    public function place(int $user, int $address, string $key, string $token): string
    {
        abort_unless(self::enabled(), 404);

        return DB::transaction(function () use ($user, $address, $key, $token) {
            $this->addresses->lockCustomer($user);
            $existing = DB::table('demo_orders')->where('user_id', $user)->where('checkout_key', $key)->lockForUpdate()->first();
            if ($existing) {
                return $existing->id;
            }
            $quote = $this->quote($user, $address, true);
            abort_unless($quote['ready'] && hash_equals($quote['token'], $token), 409);
            $id = (string) Str::uuid();
            DB::table('demo_orders')->insert(['id' => $id, 'user_id' => $user, 'checkout_key' => $key, 'status' => DemoState::Pending->value, 'address' => $quote['address'], 'total' => $quote['total'], 'expires_at' => now()->addMinutes(15)]);
            foreach ($quote['vendors'] as $vendor => $data) {
                DB::table('demo_vendor_orders')->insert(['order_id' => $id, 'vendor_id' => $vendor, 'snapshot' => json_encode($data, JSON_THROW_ON_ERROR), 'status' => DemoState::Pending->vendorStatus()]);
            }
            foreach (DB::table('cart_lines')->where('cart_id', $quote['cart'])->orderBy('variant_id')->get() as $line) {
                $this->holds->reserve($id, $line->variant_id, $line->qty);
            }
            DB::table('carts')->where('id', $quote['cart'])->where('user_id', $user)->update(['status' => CartState::Active->convert()->value]);

            return $id;
        }, 3);
    }

    private function change(stdClass $order, DemoState $next): void
    {
        $state = DemoState::from($order->status)->transition($next);
        if (! $state->open()) {
            $this->holds->finish($order->id, $state === DemoState::Paid);
            DB::table('demo_vendor_orders')->where('order_id', $order->id)->update(['status' => $state->vendorStatus()]);
        }
        DB::table('demo_orders')->where('id', $order->id)->update(['status' => $state->value]);
    }

    private function expired(stdClass $order): bool
    {
        if (! DemoState::from($order->status)->open()) {
            return true;
        }
        $until = Carbon::parse($order->expires_at);
        if ($until->isFuture()) {
            return false;
        }
        if ($order->status === 'processing' && ! $order->extended && $until->addMinutes(15)->isFuture()) {
            DB::table('demo_orders')->where('id', $order->id)->update(['expires_at' => $until, 'extended' => true]);

            return false;
        }
        $this->change($order, DemoState::Expired);

        return true;
    }

    public function sweep(): void
    {
        abort_unless(self::enabled(), 404);
        foreach (DB::table('demo_orders')->whereIn('status', ['pending', 'processing', 'declined', 'unavailable'])->where('expires_at', '<=', now())->pluck('id') as $id) {
            DB::transaction(fn () => $this->expired(DB::table('demo_orders')->where('id', $id)->lockForUpdate()->first()), 3);
        }
    }

    public function pay(int $user, string $id, string $attempt, string $scenario): void
    {
        abort_unless(self::enabled(), 404);
        DB::transaction(function () use ($user, $id, $attempt, $scenario) {
            $this->addresses->lockCustomer($user);
            $order = DB::table('demo_orders')->where('id', $id)->where('user_id', $user)->lockForUpdate()->first();
            abort_unless($order !== null, 404);
            if ($this->expired($order) || $this->provider->seen($id, $attempt)) {
                return;
            }
            if ($scenario === 'cancel') {
                $this->change($order, DemoState::Cancelled);

                return;
            }
            abort_if($order->status === 'processing', 409);
            $result = $this->provider->simulate($id, $attempt, $order->total, $scenario);
            $this->change($order, DemoState::from($result));
        }, 3);
    }
}
