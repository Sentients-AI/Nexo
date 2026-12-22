<?php

declare(strict_types=1);

namespace App\Modules\Payments\Contracts;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DemoProvider
{
    public function refundGoods(string $order, int $vendor, int $amount, int $cap): void
    {
        $scope = ['order_id' => $order, 'vendor_id' => $vendor];
        $total = (int) DB::table('demo_refunds')->where($scope)->lockForUpdate()->value('amount') + $amount;
        abort_if($amount < 0 || $total > $cap, 409);
        DB::table('demo_refunds')->updateOrInsert($scope, ['amount' => $total]);
    }

    public function refundStore(string $order, int $vendor, int $amount): void
    {
        DB::table('demo_refunds')->insert(['order_id' => $order, 'vendor_id' => $vendor, 'amount' => $amount]);
    }

    public function simulate(string $order, string $attempt, int $amount, string $scenario): string
    {
        $event = ['order' => $order, 'attempt' => $attempt, 'amount' => $amount, 'currency' => 'MYR', 'event' => (string) Str::uuid(), 'result' => match ($scenario) {
            'approve' => 'paid',
            'decline' => 'declined',
            'offline' => 'unavailable',
            'wait' => 'processing',
            'fail' => 'failed',
            default => abort(422),
        }];

        return $this->verify($order, $attempt, $amount, encrypt($event));
    }

    private function verify(string $order, string $attempt, int $amount, string $signed): string
    {
        $event = decrypt($signed);
        abort_unless($event['order'] === $order && $event['attempt'] === $attempt && $event['amount'] === $amount && $event['currency'] === 'MYR', 409);
        DB::table('demo_attempts')->insert(['id' => $attempt, 'order_id' => $order, 'event_id' => $event['event'], 'amount' => $amount, 'outcome' => $event['result']]);

        return $event['result'];
    }

    public function seen(string $order, string $attempt): bool
    {
        return DB::table('demo_attempts')->where('order_id', $order)->where('id', $attempt)->exists();
    }
}
