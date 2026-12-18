<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application;

use App\Modules\Catalogue\Contracts\CartVariants;
use App\Modules\Inventory\Contracts\Availability;
use App\Modules\Ordering\Domain\CartState;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class ShoppingCart
{
    public function __construct(private CartVariants $variants, private Availability $stock) {}

    private function cart(?int $user, ?string $token, bool $create = false): ?int
    {
        if ($user === null && ! $token) {
            return null;
        }
        $owner = $user === null ? ['session_token_hash' => hash('sha256', (string) $token)] : ['user_id' => $user];
        if ($create) {
            DB::table('carts')->upsert([$owner], array_keys($owner), array_keys($owner));
        }
        $query = DB::table('carts')->where($owner)->where('status', 'active');
        if ($create) {
            $query->lockForUpdate();
        }

        return $query->value('id');
    }

    private function lines(int $cart): Builder
    {
        return DB::table('cart_lines')->where('cart_id', $cart);
    }

    public function count(?int $user, ?string $token): int
    {
        $cart = $this->cart($user, $token);

        return $cart ? (int) $this->lines($cart)->sum('qty') : 0;
    }

    /** @return list<array{id:string,sku:string,price:int,max:int}> */
    public function choices(string $product): array
    {
        return array_map(fn ($row) => ['id' => $row->public_id, 'sku' => $row->sku, 'price' => $row->price_minor, 'max' => $this->limit($row->id)], $this->variants->choices($product));
    }

    private function limit(int $id): int
    {
        return min(20, (int) config('cart.limit'), $this->stock->remaining($id));
    }

    public function change(?int $user, string $token, string $variant, int $qty, ?int $line, ?int $expected): void
    {
        DB::transaction(function () use ($user, $token, $variant, $qty, $line, $expected): void {
            $cart = $this->cart($user, $token, true);
            abort_if(! $cart, 409);
            $lines = $this->lines($cart);
            if ($line !== null) {
                $current = (clone $lines)->where('id', $line)->lockForUpdate()->first();
                abort_if(! $current, 404);
                if ($qty === 0) {
                    $lines->where('id', $line)->delete();

                    return;
                }
                $item = $this->variants->find($current->variant_id);
            } else {
                $item = $this->variants->find($variant);
                if ($item) {
                    $qty += (int) (clone $lines)->where('variant_id', $item->id)->lockForUpdate()->value('qty');
                }
            }
            if (! $item || $qty < 1 || $qty > $this->limit($item->id) || $expected !== $item->price) {
                throw ValidationException::withMessages(['cart' => 'unavailable']);
            }
            $this->lines($cart)->updateOrInsert(['cart_id' => $cart, 'variant_id' => $item->id], ['price_minor' => $item->price, 'qty' => $qty]);
        }, 3);
    }

    public function merge(int $user, string $token): void
    {
        DB::transaction(function () use ($user, $token): void {
            $guest = DB::table('carts')->where('session_token_hash', hash('sha256', $token))->where('status', 'active')->lockForUpdate()->first();
            if (! $guest) {
                return;
            }
            $cart = $this->cart($user, null, true);
            abort_if(! $cart, 409);
            foreach ($this->lines($guest->id)->get() as $line) {
                $item = $this->variants->find($line->variant_id);
                if (! $item) {
                    continue;
                }
                $existing = $this->lines($cart)->where('variant_id', $item->id)->lockForUpdate()->first();
                $qty = min($this->limit($item->id), $line->qty + ($existing->qty ?? 0));
                if ($qty > 0) {
                    $this->lines($cart)->updateOrInsert(['cart_id' => $cart, 'variant_id' => $item->id], ['qty' => $qty, 'price_minor' => $existing->price_minor ?? $line->price_minor]);
                }
            }
            DB::table('carts')->where('id', $guest->id)->update(['status' => CartState::from($guest->status)->merge()->value]);
        }, 3);
    }

    /** @return array{groups:array<string,list<array<string,mixed>>>,subtotal:int,ready:bool} */
    public function summary(?int $user, ?string $token): array
    {
        return DB::transaction(function () use ($user, $token): array {
            $cart = $this->cart($user, $token);
            $groups = [];
            $subtotal = 0;
            $ready = true;
            foreach ($cart ? $this->lines($cart)->orderBy('id')->get() : [] as $line) {
                $item = $this->variants->find($line->variant_id);
                $max = $item ? $this->limit($item->id) : 0;
                $changed = $item && $line->price_minor !== $item->price;
                if ($changed || $line->qty > $max) {
                    $ready = false;
                }
                $total = ($item->price ?? 0) * $line->qty;
                $subtotal += $total;
                $groups['store-'.($item->slug ?? '')][] = ['id' => $line->id, 'product' => $item->product ?? null, 'shop' => $item->shop ?? null, 'title' => $item->title ?? null, 'sku' => $item->sku ?? null, 'price' => $item->price ?? null, 'qty' => $line->qty, 'max' => $max, 'changed' => $changed, 'total' => $total];
            }

            return ['groups' => $groups, 'subtotal' => $subtotal, 'ready' => $ready && $groups !== []];
        });
    }
}
